<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class UserController extends Controller
{
    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', User::class);

        return response()->json(User::orderBy('fullname')->get());
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', User::class);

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
        Gate::authorize('update', $user);

        $validated = $request->validate([
            'fullname' => ['required', 'string', 'max:255'],
            'role' => ['required', 'in:owner,cashier,kitchen,waiter'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        if ($request->user()->id === $user->id && $validated['role'] !== $user->role) {
            return response()->json(['error' => 'Tidak dapat mengubah role akun yang sedang login'], 422);
        }

        $roleChanged = $validated['role'] !== $user->role;
        $passwordChanged = ! empty($validated['password']);

        $data = [
            'fullname' => trim($validated['fullname']),
            'role' => $validated['role'],
        ];

        if ($passwordChanged) {
            $data['password'] = Hash::make($validated['password']);
            $data['remember_token'] = Str::random(60);
        }

        $user->update($data);

        // Invalidate existing sessions for target user if credentials or role changed
        if (($passwordChanged || $roleChanged) && $request->user()->id !== $user->id) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        Log::channel('audit')->info('user.updated', [
            'target_user_id' => $user->id,
            'target_role' => $user->role,
            'role_changed' => $roleChanged,
            'password_changed' => $passwordChanged,
            'actor_id' => $request->user()->id,
            'ip' => $request->ip(),
        ]);

        return response()->json($user);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        Gate::authorize('delete', $user);

        $targetId = $user->id;
        DB::table('sessions')->where('user_id', $targetId)->delete();
        $user->delete();

        Log::channel('audit')->info('user.deleted', [
            'target_user_id' => $targetId,
            'actor_id' => $request->user()->id,
            'ip' => $request->ip(),
        ]);

        return response()->json(['success' => true]);
    }
}
