<?php

namespace App\Http\Controllers\Api;

use App\Events\OrderCreated;
use App\Events\OrderUpdated;
use App\Events\TableUpdated;
use App\Http\Controllers\Controller;
use App\Models\CafeTable;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Order::with(['table', 'orderItems.product']);

        // Enforce server-side role scoping on order history
        if ($user->role === 'kitchen') {
            $query->where('is_continued', true);
        } elseif ($user->role === 'waiter') {
            $query->where('is_continued', false);
        } elseif ($request->has('is_continued')) {
            $query->where('is_continued', filter_var($request->input('is_continued'), FILTER_VALIDATE_BOOLEAN));
        }

        if ($request->filled('filter')) {
            if ($request->input('filter') === 'active') {
                $query->whereIn('order_status', ['new', 'preparing', 'ready'])
                    ->orderBy('created_at', 'asc');
            } else {
                $query->whereIn('order_status', ['completed', 'cancelled'])
                    ->orderBy('created_at', 'desc');
            }
        } else {
            $query->orderBy('created_at', 'desc');
        }

        if ($request->filled('payment_status') && in_array($user->role, ['owner', 'cashier'], true)) {
            $query->where('payment_status', $request->input('payment_status'));
        }

        if ($request->filled('limit')) {
            $limit = min(100, max(1, (int) $request->input('limit')));
            $query->limit($limit);
        }

        return response()->json($query->get());
    }

    public function dashboardData(): JsonResponse
    {
        return response()->json([
            'orders' => Order::with(['table', 'orderItems.product'])->orderBy('created_at', 'desc')->get(),
            'tables' => CafeTable::orderByRaw('LENGTH(table_number), table_number')->get(),
            'products' => Product::orderBy('name')->get(),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    /**
     * Authenticated POS order creation (Owner / Cashier only).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'table_id' => ['nullable', 'uuid', 'exists:tables,id'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'payment_method' => ['required', 'in:cash,qris,transfer'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'uuid', 'exists:products,id'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:500'],
            'items.*.notes' => ['nullable', 'string', 'max:500'],
        ]);

        return $this->createOrderTransaction(
            validated: $validated,
            isPos: true,
            discountPercent: (float) ($validated['discount_percent'] ?? 0),
            request: $request
        );
    }

    /**
     * Public QR order creation (Unauthenticated customer).
     * Strictly enforces unpaid status, uncontinued to KDS, and 0% discount.
     */
    public function storePublic(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'table_id' => ['required', 'uuid', 'exists:tables,id'],
            'customer_name' => ['required', 'string', 'max:255'],
            'payment_method' => ['required', 'in:cash,qris,transfer'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['required', 'uuid', 'exists:products,id'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:50'],
            'items.*.notes' => ['nullable', 'string', 'max:500'],
        ]);

        return $this->createOrderTransaction(
            validated: $validated,
            isPos: false,
            discountPercent: 0.0,
            request: $request
        );
    }

    private function createOrderTransaction(array $validated, bool $isPos, float $discountPercent, Request $request): JsonResponse
    {
        $result = DB::transaction(function () use ($validated, $isPos, $discountPercent) {
            $subtotal = 0;
            $preparedItems = [];

            foreach ($validated['items'] as $itemData) {
                $product = Product::lockForUpdate()->findOrFail($itemData['product_id']);
                $qty = (int) $itemData['qty'];

                if (! $product->is_active) {
                    abort(422, "Produk {$product->name} sedang tidak tersedia.");
                }

                if ($product->stock < $qty) {
                    abort(422, "Stok {$product->name} tidak mencukupi (tersisa {$product->stock}).");
                }

                $lineSubtotal = $product->price * $qty;
                $subtotal += $lineSubtotal;

                $preparedItems[] = [
                    'product' => $product,
                    'qty' => $qty,
                    'price' => $product->price,
                    'subtotal' => $lineSubtotal,
                    'notes' => $itemData['notes'] ?? null,
                ];
            }

            $discountAmount = $subtotal * ($discountPercent / 100);
            $tax = ($subtotal - $discountAmount) * 0.1;
            $total = ($subtotal - $discountAmount) + $tax;

            $invoiceNumber = 'INV-' . now()->format('ymd') . '-' . random_int(1000, 9999);

            $order = Order::create([
                'invoice_number' => $invoiceNumber,
                'table_id' => $validated['table_id'] ?? null,
                'customer_name' => $validated['customer_name'] ?: ($isPos ? 'Pelanggan Kasir' : 'Pelanggan QR'),
                'subtotal' => $subtotal,
                'tax' => $tax,
                'total' => $total,
                'payment_method' => $validated['payment_method'] ?? 'cash',
                'payment_status' => $isPos ? 'paid' : 'unpaid',
                'order_status' => 'new',
                'is_continued' => $isPos,
            ]);

            foreach ($preparedItems as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item['product']->id,
                    'qty' => $item['qty'],
                    'price' => $item['price'],
                    'subtotal' => $item['subtotal'],
                    'notes' => $item['notes'],
                ]);

                $item['product']->decrement('stock', $item['qty']);
            }

            $updatedTable = null;
            if (! empty($validated['table_id'])) {
                $updatedTable = CafeTable::find($validated['table_id']);
                if ($updatedTable) {
                    $updatedTable->update(['status' => 'occupied']);
                }
            }

            $order->load(['table', 'orderItems.product']);

            return [$order, $updatedTable];
        });

        [$order, $updatedTable] = $result;

        Log::channel('audit')->info('order.created', [
            'order_id' => $order->id,
            'invoice' => $order->invoice_number,
            'source' => $isPos ? 'pos' : 'qr',
            'discount_percent' => $discountPercent,
            'total' => $order->total,
            'actor_id' => $request->user()?->id,
            'actor_role' => $request->user()?->role ?? 'public',
            'ip' => $request->ip(),
        ]);

        broadcast(new OrderCreated($order));
        if ($updatedTable) {
            broadcast(new TableUpdated($updatedTable, 'updated'));
        }

        return response()->json($order, 201);
    }

    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $user = $request->user();

        if (in_array($order->order_status, ['completed', 'cancelled'], true)) {
            return response()->json(['error' => 'Pesanan yang sudah selesai atau dibatalkan tidak dapat diubah.'], 422);
        }

        $validated = $request->validate([
            'order_status' => ['sometimes', 'in:new,preparing,ready,completed,cancelled'],
            'payment_status' => ['sometimes', 'in:unpaid,paid'],
            'payment_method' => ['sometimes', 'nullable', 'in:cash,qris,transfer'],
            'is_continued' => ['sometimes', 'boolean'],
        ]);

        // Role-based authorization on order mutations
        if ($user->role === 'kitchen') {
            if (isset($validated['payment_status']) || isset($validated['payment_method']) || isset($validated['is_continued'])) {
                return response()->json(['error' => 'Dapur tidak diizinkan mengubah status pembayaran.'], 403);
            }
            if (! $order->is_continued) {
                return response()->json(['error' => 'Pesanan belum dikonfirmasi pembayarannya.'], 403);
            }
        } elseif ($user->role === 'waiter') {
            if (isset($validated['order_status']) && $validated['order_status'] !== 'new') {
                return response()->json(['error' => 'Pelayan tidak diizinkan mengubah status produksi dapur.'], 403);
            }
            if ($order->is_continued) {
                return response()->json(['error' => 'Pesanan sudah dikonfirmasi sebelumnya.'], 422);
            }
        } elseif (! in_array($user->role, ['owner', 'cashier'], true)) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        // Validate KDS order_status transition sequence
        if (isset($validated['order_status']) && $validated['order_status'] !== $order->order_status) {
            $allowedTransitions = [
                'new' => ['preparing', 'cancelled'],
                'preparing' => ['ready', 'cancelled'],
                'ready' => ['completed', 'cancelled'],
            ];
            $allowed = $allowedTransitions[$order->order_status] ?? [];
            if (! in_array($validated['order_status'], $allowed, true)) {
                return response()->json(['error' => 'Transisi status pesanan tidak valid.'], 422);
            }
        }

        $order->update($validated);
        $order->load(['table', 'orderItems.product']);

        Log::channel('audit')->info('order.updated', [
            'order_id' => $order->id,
            'invoice' => $order->invoice_number,
            'changes' => $validated,
            'actor_id' => $user->id,
            'actor_role' => $user->role,
            'ip' => $request->ip(),
        ]);

        broadcast(new OrderUpdated($order));

        return response()->json($order);
    }
}
