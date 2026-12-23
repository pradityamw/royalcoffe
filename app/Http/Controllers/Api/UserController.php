<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(User::orderBy('fullname')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'fullname' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', 'in:owner,cashier,kitchen,waiter'],
        ]);

        $user = User::create([
            'fullname' => trim($validated['fullname']),
            'email' => trim($validated['email']),
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
        ]);

        return response()->json($user, 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'fullname' => ['required', 'string', 'max:255'],
            'role' => ['required', 'in:owner,cashier,kitchen,waiter'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $data = [
            'fullname' => trim($validated['fullname']),
            'role' => $validated['role'],
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        return response()->json($user);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($request->user()->id === $user->id) {
            return response()->json(['error' => 'Tidak dapat menghapus akun yang sedang login'], 422);
        }

        $user->delete();

        return response()->json(['success' => true]);
    }
}
