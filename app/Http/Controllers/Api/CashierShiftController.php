<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CashierShift;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CashierShiftController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $shifts = CashierShift::with('user:id,fullname,email,role')
            ->orderBy('opened_at', 'desc')
            ->limit(50)
            ->get()
            ->map(fn (CashierShift $shift) => $this->formatShiftWithSummary($shift));

        return response()->json($shifts);
    }

    public function current(Request $request): JsonResponse
    {
        $shift = CashierShift::where('user_id', $request->user()->id)
            ->where('status', 'open')
            ->latest('opened_at')
            ->first();

        if (! $shift) {
            return response()->json(['shift' => null]);
        }

        return response()->json([
            'shift' => $this->formatShiftWithSummary($shift),
        ]);
    }

    public function open(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'opening_cash' => ['required', 'numeric', 'min:0', 'max:1000000000'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'opening_cash.required' => 'Nominal kas awal mesin kasir wajib diisi.',
            'opening_cash.numeric' => 'Nominal kas awal harus berupa angka.',
            'opening_cash.min' => 'Nominal kas awal tidak boleh negatif.',
        ]);

        $user = $request->user();

        $existing = CashierShift::where('user_id', $user->id)
            ->where('status', 'open')
            ->latest('opened_at')
            ->first();

        if ($existing) {
            return response()->json([
                'error' => 'Shift kasir masih terbuka.',
                'shift' => $this->formatShiftWithSummary($existing),
            ], 422);
        }

        $shift = CashierShift::create([
            'user_id' => $user->id,
            'opening_cash' => (float) $validated['opening_cash'],
            'status' => 'open',
            'opened_at' => now(),
            'notes' => $validated['notes'] ?? null,
        ]);

        Log::channel('audit')->info('shift.opened', [
            'shift_id' => $shift->id,
            'user_id' => $user->id,
            'role' => $user->role,
            'opening_cash' => $shift->opening_cash,
            'ip' => $request->ip(),
        ]);

        return response()->json([
            'shift' => $this->formatShiftWithSummary($shift),
        ], 201);
    }

    public function close(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'closing_cash' => ['required', 'numeric', 'min:0', 'max:1000000000'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'closing_cash.required' => 'Nominal kas akhir wajib diisi.',
            'closing_cash.numeric' => 'Nominal kas akhir harus berupa angka.',
            'closing_cash.min' => 'Nominal kas akhir tidak boleh negatif.',
        ]);

        $user = $request->user();

        $shift = CashierShift::where('user_id', $user->id)
            ->where('status', 'open')
            ->latest('opened_at')
            ->first();

        if (! $shift) {
            return response()->json(['error' => 'Tidak ada shift kasir yang sedang terbuka.'], 422);
        }

        $shift->update([
            'closing_cash' => (float) $validated['closing_cash'],
            'status' => 'closed',
            'closed_at' => now(),
            'notes' => $validated['notes'] ?? $shift->notes,
        ]);

        Log::channel('audit')->info('shift.closed', [
            'shift_id' => $shift->id,
            'user_id' => $user->id,
            'role' => $user->role,
            'closing_cash' => $shift->closing_cash,
            'ip' => $request->ip(),
        ]);

        return response()->json([
            'shift' => $this->formatShiftWithSummary($shift->fresh()),
        ]);
    }

    private function formatShiftWithSummary(CashierShift $shift): array
    {
        $allShiftOrders = Order::where('cashier_shift_id', $shift->id)->get();
        $orders = $allShiftOrders->where('payment_status', 'paid')->where('order_status', '!=', 'cancelled');
        $rolledBackOrders = $allShiftOrders->where('order_status', 'cancelled');

        $cashOrders = $orders->where('payment_method', 'cash');
        $cashSales = (float) $cashOrders->sum('total');
        $cashReceivedTotal = (float) $cashOrders->sum(fn ($o) => $o->cash_received ?? $o->total);
        $cashChangeTotal = (float) $cashOrders->sum(fn ($o) => $o->cash_change ?? 0);
        $nonCashSales = (float) $orders->where('payment_method', '!=', 'cash')->sum('total');
        $totalSales = $cashSales + $nonCashSales;
        $expectedCash = (float) $shift->opening_cash + $cashSales;

        return array_merge($shift->toArray(), [
            'cash_sales' => $cashSales,
            'cash_received_total' => $cashReceivedTotal,
            'cash_change_total' => $cashChangeTotal,
            'non_cash_sales' => $nonCashSales,
            'total_sales' => $totalSales,
            'expected_cash' => $expectedCash,
            'rolled_back_total' => (float) $rolledBackOrders->sum('total'),
            'total_orders' => $orders->count(),
        ]);
    }
}
