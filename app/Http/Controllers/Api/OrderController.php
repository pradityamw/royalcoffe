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

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Order::with(['table', 'orderItems.product']);

        if ($request->has('is_continued')) {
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

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->input('payment_status'));
        }

        if ($request->filled('limit')) {
            $query->limit((int) $request->input('limit'));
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

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'table_id' => ['nullable', 'uuid', 'exists:tables,id'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'payment_method' => ['nullable', 'in:cash,qris,transfer'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'source' => ['nullable', 'in:pos,qr'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'uuid', 'exists:products,id'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.notes' => ['nullable', 'string', 'max:500'],
        ]);

        $isPos = ($validated['source'] ?? 'pos') === 'pos';
        $discountPercent = (float) ($validated['discount_percent'] ?? 0);

        $result = DB::transaction(function () use ($validated, $isPos, $discountPercent) {
            $subtotal = 0;
            $preparedItems = [];

            foreach ($validated['items'] as $itemData) {
                $product = Product::lockForUpdate()->findOrFail($itemData['product_id']);
                $qty = (int) $itemData['qty'];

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

        broadcast(new OrderCreated($order));
        if ($updatedTable) {
            broadcast(new TableUpdated($updatedTable, 'updated'));
        }

        return response()->json($order, 201);
    }

    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'order_status' => ['sometimes', 'in:new,preparing,ready,completed,cancelled'],
            'payment_status' => ['sometimes', 'in:unpaid,paid'],
            'payment_method' => ['sometimes', 'nullable', 'in:cash,qris,transfer'],
            'is_continued' => ['sometimes', 'boolean'],
        ]);

        $order->update($validated);
        $order->load(['table', 'orderItems.product']);

        broadcast(new OrderUpdated($order));

        return response()->json($order);
    }
}
