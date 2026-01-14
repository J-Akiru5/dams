<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Inertia\Inertia;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * Display a listing of users (Admin only).
     */
    public function index(Request $request)
    {
        $query = User::with('roles')
            ->withTrashed()
            ->when($request->search, function ($q, $search) {
                $q->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                          ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($request->status !== null && $request->status !== '', function ($q) use ($request) {
                if ($request->status === 'active') {
                    $q->where('is_active', true)->whereNull('deleted_at');
                } elseif ($request->status === 'inactive') {
                    $q->where('is_active', false)->whereNull('deleted_at');
                } elseif ($request->status === 'deleted') {
                    $q->whereNotNull('deleted_at');
                }
            })
            ->when($request->role, function ($q, $role) {
                $q->whereHas('roles', fn($r) => $r->where('name', $role));
            })
            ->orderBy('name');

        return Inertia::render('Users/Index', [
            'users' => $query->paginate(20)->through(fn($user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'department' => $user->department,
                'role' => $user->roles->first()?->name ?? 'staff',
                'is_active' => $user->is_active,
                'is_deleted' => $user->trashed(),
                'email_verified_at' => $user->email_verified_at?->format('M d, Y'),
                'last_login_at' => $user->last_login_at?->format('M d, Y h:i A'),
                'created_at' => $user->created_at->format('M d, Y'),
            ]),
            'roles' => Role::pluck('name'),
            'filters' => $request->only(['search', 'status', 'role']),
        ]);
    }

    /**
     * Update the specified user.
     */
    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'department' => 'nullable|string|max:255',
            'role' => 'required|string|exists:roles,name',
        ]);

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'department' => $validated['department'],
        ]);

        // Sync role
        $user->syncRoles([$validated['role']]);

        return back()->with('success', 'User updated successfully.');
    }

    /**
     * Toggle user active status.
     */
    public function toggleActive(User $user)
    {
        $user->update(['is_active' => !$user->is_active]);

        $status = $user->is_active ? 'activated' : 'deactivated';
        return back()->with('success', "User {$status} successfully.");
    }

    /**
     * Reset user password (Admin sets password directly).
     */
    public function resetPassword(Request $request, User $user)
    {
        $validated = $request->validate([
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', 'Password reset successfully.');
    }

    /**
     * Soft delete the specified user.
     */
    public function destroy(User $user)
    {
        $user->delete();

        return back()->with('success', 'User deleted successfully.');
    }

    /**
     * Restore a soft-deleted user.
     */
    public function restore($id)
    {
        $user = User::withTrashed()->findOrFail($id);
        $user->restore();

        return back()->with('success', 'User restored successfully.');
    }
}
