<?php

namespace App\Http\Controllers\Api;

use App\Events\TableUpdated;
use App\Http\Controllers\Controller;
use App\Models\CafeTable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TableController extends Controller
{
    public function index(): JsonResponse
    {
        $tables = CafeTable::all()->sortBy('table_number', SORT_NATURAL | SORT_FLAG_CASE)->values();

        return response()->json($tables);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'table_number' => ['required', 'string', 'max:100', 'unique:tables,table_number'],
            'qr_code' => ['required', 'string', 'max:100', 'unique:tables,qr_code'],
        ], [
            'table_number.unique' => 'Nomor meja sudah terdaftar.',
            'qr_code.unique' => 'Slug QR code sudah digunakan.',
        ]);

        $table = CafeTable::create([
            'table_number' => trim($validated['table_number']),
            'qr_code' => trim($validated['qr_code']),
            'status' => 'available',
            'calling_waiter' => false,
        ]);

        broadcast(new TableUpdated($table, 'created'));

        return response()->json($table, 201);
    }

    public function updateStatus(Request $request, CafeTable $table): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:available,occupied,reserved'],
        ]);

        $table->update(['status' => $validated['status']]);
        broadcast(new TableUpdated($table, 'updated'));

        return response()->json($table);
    }

    public function callWaiter(CafeTable $table): JsonResponse
    {
        $table->update(['calling_waiter' => true]);
        broadcast(new TableUpdated($table, 'updated'));

        return response()->json($table);
    }

    public function clearCall(CafeTable $table): JsonResponse
    {
        $table->update(['calling_waiter' => false]);
        broadcast(new TableUpdated($table, 'updated'));

        return response()->json($table);
    }

    public function destroy(CafeTable $table): JsonResponse
    {
        $tableClone = clone $table;
        $table->delete();
        broadcast(new TableUpdated($tableClone, 'deleted'));

        return response()->json(['success' => true]);
    }
}
