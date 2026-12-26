<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CashierShift;
use App\Models\Expense;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ]);

        $startDate = $validated['start_date'] ?? now()->subDays(30)->toDateString();
        $endDate = $validated['end_date'] ?? now()->toDateString();

        $orders = Order::with(['table', 'cashier:id,fullname'])
            ->where('payment_status', 'paid')
            ->where('order_status', '!=', 'cancelled')
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->orderBy('created_at', 'desc')
            ->get();

        $cancelledOrders = Order::where('order_status', 'cancelled')
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->orderBy('created_at', 'desc')
            ->get();

        $expenses = Expense::whereDate('expense_date', '>=', $startDate)
            ->whereDate('expense_date', '<=', $endDate)
            ->orderBy('expense_date', 'desc')
            ->get();

        $shifts = CashierShift::with('user:id,fullname')
            ->whereDate('opened_at', '>=', $startDate)
            ->whereDate('opened_at', '<=', $endDate)
            ->orderBy('opened_at', 'desc')
            ->get()
            ->map(function (CashierShift $shift) {
                $shiftOrders = Order::where('cashier_shift_id', $shift->id)
                    ->where('payment_status', 'paid')
                    ->where('order_status', '!=', 'cancelled')
                    ->get();

                $cashOrders = $shiftOrders->where('payment_method', 'cash');
                $cashIn = (float) $cashOrders->sum('total');
                $qrisIn = (float) $shiftOrders->where('payment_method', 'qris')->sum('total');
                $transferIn = (float) $shiftOrders->where('payment_method', 'transfer')->sum('total');
                $expectedCash = (float) $shift->opening_cash + $cashIn;

                return [
                    'id' => $shift->id,
                    'user_name' => $shift->user?->fullname ?? 'Kasir',
                    'status' => $shift->status,
                    'opened_at' => $shift->opened_at,
                    'closed_at' => $shift->closed_at,
                    'opening_cash' => (float) $shift->opening_cash,
                    'closing_cash' => $shift->closing_cash !== null ? (float) $shift->closing_cash : null,
                    'cash_in' => $cashIn,
                    'cash_received_total' => (float) $cashOrders->sum(fn ($o) => $o->cash_received ?? $o->total),
                    'cash_change_total' => (float) $cashOrders->sum(fn ($o) => $o->cash_change ?? 0),
                    'qris_in' => $qrisIn,
                    'transfer_in' => $transferIn,
                    'expected_cash' => $expectedCash,
                    'variance' => $shift->closing_cash !== null ? (float) $shift->closing_cash - $expectedCash : null,
                ];
            })->values();

        $cashOrders = $orders->where('payment_method', 'cash');
        $qrisOrders = $orders->where('payment_method', 'qris');
        $transferOrders = $orders->where('payment_method', 'transfer');

        $openingCashTotal = (float) $shifts->sum('opening_cash');
        $cashInTotal = (float) $cashOrders->sum('total');
        $expensesTotal = (float) $expenses->sum('amount');

        return response()->json([
            'orders' => $orders,
            'cancelled_orders' => $cancelledOrders,
            'expenses' => $expenses,
            'shifts' => $shifts,
            'payment_breakdown' => [
                'cash' => [
                    'count' => $cashOrders->count(),
                    'total' => $cashInTotal,
                    'received' => (float) $cashOrders->sum(fn ($o) => $o->cash_received ?? $o->total),
                    'change' => (float) $cashOrders->sum(fn ($o) => $o->cash_change ?? 0),
                ],
                'qris' => [
                    'count' => $qrisOrders->count(),
                    'total' => (float) $qrisOrders->sum('total'),
                ],
                'transfer' => [
                    'count' => $transferOrders->count(),
                    'total' => (float) $transferOrders->sum('total'),
                ],
            ],
            'cashflow_summary' => [
                'opening_cash' => $openingCashTotal,
                'cash_in' => $cashInTotal,
                'expenses_total' => $expensesTotal,
                'rolled_back_count' => $cancelledOrders->count(),
                'rolled_back_total' => (float) $cancelledOrders->sum('total'),
                'cash_in_drawer' => $openingCashTotal + $cashInTotal,
                'net_cashflow' => $openingCashTotal + $cashInTotal - $expensesTotal,
            ],
        ]);
    }

    public function storeExpense(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:1'],
            'category' => ['required', 'in:operational,ingredients,salary'],
            'expense_date' => ['required', 'date'],
        ]);

        $expense = Expense::create($validated);

        return response()->json($expense, 201);
    }

    public function destroyExpense(Expense $expense): JsonResponse
    {
        $expense->delete();

        return response()->json(['success' => true]);
    }
}
