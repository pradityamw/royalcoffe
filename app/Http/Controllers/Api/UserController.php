<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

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
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'in:owner,cashier,kitchen,waiter'],
        ]);

        $user = User::create([
            'fullname' => trim($validated['fullname']),
            'email' => strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
        ]);

        Log::channel('audit')->info('user.created', [
            'target_user_id' => $user->id,
            'target_role' => $user->role,
            'actor_id' => $request->user()->id,
            'ip' => $request->ip(),
        ]);

        return response()->json($user, 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'fullname' => ['required', 'string', 'max:255'],
            'role' => ['required', 'in:owner,cashier,kitchen,waiter'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        $data = [
            'fullname' => trim($validated['fullname']),
            'role' => $validated['role'],
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        Log::channel('audit')->info('user.updated', [
            'target_user_id' => $user->id,
            'target_role' => $user->role,
            'password_changed' => ! empty($validated['password']),
            'actor_id' => $request->user()->id,
            'ip' => $request->ip(),
        ]);

        return response()->json($user);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($request->user()->id === $user->id) {
            return response()->json(['error' => 'Tidak dapat menghapus akun yang sedang login'], 422);
        }

        $targetId = $user->id;
        $user->delete();

        Log::channel('audit')->info('user.deleted', [
            'target_user_id' => $targetId,
            'actor_id' => $request->user()->id,
            'ip' => $request->ip(),
        ]);

        return response()->json(['success' => true]);
    }
}
