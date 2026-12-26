<?php

namespace App\Http\Controllers\Api;

use App\Events\OrderCreated;
use App\Events\OrderUpdated;
use App\Events\TableUpdated;
use App\Http\Controllers\Controller;
use App\Models\CafeTable;
use App\Models\CashierShift;
use App\Models\Category;
use App\Models\Expense;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Order::class);

        $validated = $request->validate([
            'filter' => ['nullable', 'in:active,completed'],
            'payment_status' => ['nullable', 'in:paid,unpaid'],
            'is_continued' => ['nullable'],
            'search' => ['nullable', 'string', 'max:100'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $user = $request->user();
        $query = Order::with(['table', 'orderItems.product', 'cashier:id,fullname']);

        // Enforce server-side role scoping on order history
        if ($user->role === 'kitchen') {
            $query->where('is_continued', true);
        } elseif ($user->role === 'waiter') {
            $query->where('is_continued', false);
        } elseif ($user->role === 'cashier' && ! empty($validated['payment_status'])) {
            // Cashiers only view their own POS shift transaction history
            $query->where('cashier_id', $user->id);
        } elseif (array_key_exists('is_continued', $validated)) {
            $query->where('is_continued', filter_var($validated['is_continued'], FILTER_VALIDATE_BOOLEAN));
        }

        if (! empty($validated['filter'])) {
            if ($validated['filter'] === 'active') {
                $query->whereIn('order_status', ['new', 'preparing', 'ready'])
                    ->orderBy('created_at', 'asc');
            } else {
                $query->whereIn('order_status', ['completed', 'cancelled'])
                    ->orderBy('created_at', 'desc');
            }
        } else {
            $query->orderBy('created_at', 'desc');
        }

        if (! empty($validated['payment_status']) && in_array($user->role, ['owner', 'cashier'], true)) {
            $query->where('payment_status', $validated['payment_status']);
        }

        if (! empty($validated['search'])) {
            $search = trim($validated['search']);
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%");
            });
        }

        if (! empty($validated['date'])) {
            $query->whereDate('created_at', $validated['date']);
        }

        if (! empty($validated['limit'])) {
            $query->limit((int) $validated['limit']);
        }

        return response()->json($query->get());
    }

    public function dashboardData(): JsonResponse
    {
        Gate::authorize('view-owner-dashboard');

        $today = now()->toDateString();

        $todayShifts = CashierShift::with('user:id,fullname,email')
            ->where(function ($q) use ($today) {
                $q->whereDate('opened_at', $today)
                    ->orWhere('status', 'open');
            })
            ->orderBy('opened_at', 'desc')
            ->get();

        $todayOrders = Order::whereDate('created_at', $today)->get();
        $paidTodayOrders = $todayOrders->where('payment_status', 'paid')->where('order_status', '!=', 'cancelled');
        $cashTodayOrders = $paidTodayOrders->where('payment_method', 'cash');
        $rolledBackTodayOrders = $todayOrders->where('order_status', 'cancelled');

        $openingCashToday = (float) $todayShifts->sum('opening_cash');
        $cashInToday = (float) $cashTodayOrders->sum('total');
        $cashReceivedTotal = (float) $cashTodayOrders->sum(fn ($o) => $o->cash_received ?? $o->total);
        $cashChangeTotal = (float) $cashTodayOrders->sum(fn ($o) => $o->cash_change ?? 0);
        $nonCashInToday = (float) $paidTodayOrders->where('payment_method', '!=', 'cash')->sum('total');
        $expensesToday = (float) Expense::whereDate('expense_date', $today)->sum('amount');

        $shiftsFormatted = $todayShifts->map(function (CashierShift $shift) {
            $shiftOrders = Order::where('cashier_shift_id', $shift->id)
                ->where('payment_status', 'paid')
                ->where('order_status', '!=', 'cancelled')
                ->get();
            $cashIn = (float) $shiftOrders->where('payment_method', 'cash')->sum('total');
            $nonCashIn = (float) $shiftOrders->where('payment_method', '!=', 'cash')->sum('total');

            return [
                'id' => $shift->id,
                'user_name' => $shift->user?->fullname ?? 'Kasir',
                'status' => $shift->status,
                'opened_at' => $shift->opened_at,
                'closed_at' => $shift->closed_at,
                'opening_cash' => (float) $shift->opening_cash,
                'closing_cash' => $shift->closing_cash !== null ? (float) $shift->closing_cash : null,
                'cash_in' => $cashIn,
                'non_cash_in' => $nonCashIn,
                'expected_cash' => (float) $shift->opening_cash + $cashIn,
                'total_orders' => $shiftOrders->count(),
            ];
        })->values();

        return response()->json([
            'orders' => Order::with(['table', 'orderItems.product'])->orderBy('created_at', 'desc')->get(),
            'tables' => CafeTable::all()->sortBy('table_number', SORT_NATURAL | SORT_FLAG_CASE)->values(),
            'products' => Product::orderBy('name')->get(),
            'categories' => Category::orderBy('name')->get(),
            'shifts_today' => $shiftsFormatted,
            'cashflow_today' => [
                'date' => $today,
                'opening_cash' => $openingCashToday,
                'cash_in' => $cashInToday,
                'cash_received_total' => $cashReceivedTotal,
                'cash_change_total' => $cashChangeTotal,
                'non_cash_in' => $nonCashInToday,
                'expenses_today' => $expensesToday,
                'rolled_back_count' => $rolledBackTodayOrders->count(),
                'rolled_back_total' => (float) $rolledBackTodayOrders->sum('total'),
                'cash_in_drawer' => $openingCashToday + $cashInToday,
                'net_cashflow' => $openingCashToday + $cashInToday - $expensesToday,
            ],
        ]);
    }

    public function findByIdempotency(Request $request, string $key): JsonResponse
    {
        $user = $request->user();
        $query = Order::with(['table', 'orderItems.product', 'cashier:id,fullname'])
            ->where('idempotency_key', $key);

        if ($user->role === 'cashier') {
            $query->where('cashier_id', $user->id);
        }

        $order = $query->first();
        if (! $order) {
            return response()->json(['found' => false, 'order' => null], 404);
        }

        return response()->json(['found' => true, 'order' => $order]);
    }

    public function rollback(Request $request, Order $order): JsonResponse
    {
        $user = $request->user();
        if (! in_array($user->role, ['owner', 'cashier'], true)) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        if ($user->role === 'cashier' && $order->cashier_id && $order->cashier_id !== $user->id) {
            return response()->json(['error' => 'Kasir hanya dapat melakukan rollback transaksi miliknya sendiri.'], 403);
        }

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $rolledBackOrder = DB::transaction(function () use ($order) {
            $lockedOrder = Order::with('orderItems')->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->order_status === 'cancelled' || $lockedOrder->payment_status === 'refunded') {
                abort(422, 'Transaksi sudah di-rollback atau dibatalkan sebelumnya.');
            }

            foreach ($lockedOrder->orderItems as $item) {
                if ($item->product_id) {
                    $product = Product::lockForUpdate()->find($item->product_id);
                    $product?->increment('stock', $item->qty);
                }
            }

            $lockedOrder->update([
                'order_status' => 'cancelled',
                'payment_status' => 'refunded',
            ]);

            $lockedOrder->load(['table', 'orderItems.product', 'cashier:id,fullname']);

            return $lockedOrder;
        });

        Log::channel('audit')->warning('order.rolled_back', [
            'order_id' => $rolledBackOrder->id,
            'invoice' => $rolledBackOrder->invoice_number,
            'total' => $rolledBackOrder->total,
            'payment_method' => $rolledBackOrder->payment_method,
            'reason' => $validated['reason'] ?? 'System interruption / cashier rollback',
            'actor_id' => $user->id,
            'actor_role' => $user->role,
            'ip' => $request->ip(),
        ]);

        broadcast(new OrderUpdated($rolledBackOrder));

        return response()->json($rolledBackOrder);
    }

    /**
     * Authenticated POS order creation (Owner / Cashier only).
     */
    public function store(Request $request): JsonResponse
    {
        Gate::authorize('createPos', Order::class);

        $validated = $request->validate([
            'idempotency_key' => ['nullable', 'string', 'max:100'],
            'table_id' => ['nullable', 'uuid', 'exists:tables,id'],
            'order_type' => ['nullable', 'in:dine_in,take_away'],
            'customer_name' => ['required', 'string', 'min:1', 'max:255'],
            'payment_method' => ['required', 'in:cash,qris,transfer'],
            'cash_received' => ['nullable', 'numeric', 'min:0'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'uuid', 'exists:products,id'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:500'],
            'items.*.notes' => ['nullable', 'string', 'max:500'],
        ], [
            'customer_name.required' => 'Nama pelanggan wajib diisi sebelum checkout.',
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
            'idempotency_key' => ['nullable', 'string', 'max:100'],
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
        $idempotencyKey = $validated['idempotency_key'] ?? null;

        if ($idempotencyKey) {
            $existing = Order::with(['table', 'orderItems.product'])
                ->where('idempotency_key', $idempotencyKey)
                ->first();
            if ($existing) {
                return response()->json($existing, 200);
            }
        }

        $lock = $idempotencyKey ? Cache::lock('checkout:' . $idempotencyKey, 10) : null;
        if ($lock && ! $lock->get()) {
            return response()->json(['error' => 'Transaksi sedang diproses, harap tunggu.'], 409);
        }

        try {
            if ($idempotencyKey) {
                $existing = Order::with(['table', 'orderItems.product'])
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();
                if ($existing) {
                    return response()->json($existing, 200);
                }
            }

            $result = DB::transaction(function () use ($validated, $isPos, $discountPercent, $idempotencyKey, $request) {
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
                $taxableBase = $subtotal - $discountAmount;
                $tax = $taxableBase * 0.10;
                $service = $taxableBase * 0.05;
                $total = $taxableBase + $tax + $service;

                $paymentMethod = $validated['payment_method'] ?? 'cash';
                $cashReceived = null;
                $cashChange = null;
                if ($isPos && $paymentMethod === 'cash' && array_key_exists('cash_received', $validated) && $validated['cash_received'] !== null) {
                    $cashReceived = (float) $validated['cash_received'];
                    if ($cashReceived < $total) {
                        abort(422, 'Uang tunai yang dibayarkan kurang dari total tagihan.');
                    }
                    $cashChange = $cashReceived - $total;
                }

                $activeShift = ($isPos && $request->user())
                    ? CashierShift::where('user_id', $request->user()->id)
                        ->where('status', 'open')
                        ->latest('opened_at')
                        ->first()
                    : null;

                $orderType = $validated['order_type'] ?? (! empty($validated['table_id']) ? 'dine_in' : 'take_away');

                $invoiceNumber = 'INV-' . now()->format('ymd') . '-' . random_int(1000, 9999);

                $order = Order::create([
                    'invoice_number' => $invoiceNumber,
                    'idempotency_key' => $idempotencyKey,
                    'table_id' => $validated['table_id'] ?? null,
                    'order_type' => $orderType,
                    'cashier_id' => $isPos ? $request->user()?->id : null,
                    'cashier_shift_id' => $activeShift?->id,
                    'customer_name' => trim($validated['customer_name'] ?? '') ?: ($isPos ? 'Pelanggan Kasir' : 'Pelanggan QR'),
                    'subtotal' => $subtotal,
                    'tax' => $tax,
                    'service' => $service,
                    'total' => $total,
                    'payment_method' => $paymentMethod,
                    'cash_received' => $cashReceived,
                    'cash_change' => $cashChange,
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
        } catch (\Throwable $e) {
            Log::channel('audit')->error('order.transaction_rolled_back', [
                'idempotency_key' => $idempotencyKey,
                'actor_id' => $request->user()?->id,
                'error' => $e->getMessage(),
                'ip' => $request->ip(),
            ]);
            throw $e;
        } finally {
            $lock?->release();
        }
    }

    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $user = $request->user();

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

        $updatedOrder = DB::transaction(function () use ($order, $validated) {
            $lockedOrder = Order::with('orderItems')->lockForUpdate()->findOrFail($order->id);

            if (in_array($lockedOrder->order_status, ['completed', 'cancelled'], true)) {
                abort(422, 'Pesanan yang sudah selesai atau dibatalkan tidak dapat diubah.');
            }

            if (isset($validated['order_status']) && $validated['order_status'] !== $lockedOrder->order_status) {
                $allowedTransitions = [
                    'new' => ['preparing', 'completed', 'cancelled'],
                    'preparing' => ['ready', 'completed', 'cancelled'],
                    'ready' => ['completed', 'cancelled'],
                ];
                $allowed = $allowedTransitions[$lockedOrder->order_status] ?? [];
                if (! in_array($validated['order_status'], $allowed, true)) {
                    abort(422, 'Transisi status pesanan tidak valid.');
                }

                // Atomically restore product stock when cancelling an order
                if ($validated['order_status'] === 'cancelled') {
                    foreach ($lockedOrder->orderItems as $item) {
                        if ($item->product_id) {
                            $product = Product::lockForUpdate()->find($item->product_id);
                            $product?->increment('stock', $item->qty);
                        }
                    }
                    if ($lockedOrder->payment_status === 'paid') {
                        $validated['payment_status'] = 'refunded';
                    }
                }
            }

            $lockedOrder->update($validated);
            $lockedOrder->load(['table', 'orderItems.product']);

            return $lockedOrder;
        });

        Log::channel('audit')->info('order.updated', [
            'order_id' => $updatedOrder->id,
            'invoice' => $updatedOrder->invoice_number,
            'changes' => $validated,
            'actor_id' => $user->id,
            'actor_role' => $user->role,
            'ip' => $request->ip(),
        ]);

        broadcast(new OrderUpdated($updatedOrder));

        return response()->json($updatedOrder);
    }
}
