<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        private readonly ActivityLogger $logger
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $role = (string) $request->query('role', '');

        $query = User::query()->withCount('orders')->latest();

        if ($search !== '') {
            $escaped = addcslashes($search, '%_\\');
            $query->where(function ($q) use ($escaped): void {
                $q->where('name', 'like', "%{$escaped}%")
                    ->orWhere('email', 'like', "%{$escaped}%");
            });
        }

        if ($role !== '' && UserRole::tryFrom($role)) {
            $query->where('role', $role);
        }

        $users = $query->paginate(12)->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'search' => $search,
            'selectedRole' => $role,
        ]);
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $result = DB::transaction(function () use ($user): array {
            $locked = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($locked->is_active && $locked->isAdmin()) {
                $otherActiveAdmins = User::query()
                    ->where('role', UserRole::Admin->value)
                    ->where('is_active', true)
                    ->where('id', '!=', $locked->id)
                    ->lockForUpdate()
                    ->count();

                if ($otherActiveAdmins < 1) {
                    return ['blocked' => true, 'user' => $locked];
                }
            }

            $locked->is_active = ! $locked->is_active;
            if (! $locked->is_active) {
                $locked->remember_token = Str::random(60);
            }
            $locked->save();

            if (! $locked->is_active) {
                $this->revokeUserSessions($locked->id);
            }

            return ['blocked' => false, 'user' => $locked];
        });

        if ($result['blocked']) {
            return back()->with('error', 'Tidak dapat menonaktifkan admin terakhir yang aktif.');
        }

        $updated = $result['user'];
        $state = $updated->is_active ? 'diaktifkan' : 'dinonaktifkan';

        $this->logger->log(
            action: 'user.toggled',
            description: "Akun {$updated->email} {$state} oleh {$request->user()->name}.",
            subject: $updated,
            properties: ['is_active' => $updated->is_active],
            request: $request
        );

        return back()->with('success', "Akun {$updated->name} berhasil {$state}.");
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'string', Rule::enum(UserRole::class)],
        ]);

        if ($user->id === $request->user()->id && $validated['role'] !== UserRole::Admin->value) {
            return back()->with('error', 'Anda tidak dapat menurunkan role akun Anda sendiri.');
        }

        $newRole = UserRole::from($validated['role']);

        $result = DB::transaction(function () use ($user, $newRole): array {
            $locked = User::query()->lockForUpdate()->findOrFail($user->id);
            $oldRole = $locked->role->value;

            if ($locked->isAdmin() && $newRole !== UserRole::Admin) {
                $otherActiveAdmins = User::query()
                    ->where('role', UserRole::Admin->value)
                    ->where('is_active', true)
                    ->where('id', '!=', $locked->id)
                    ->lockForUpdate()
                    ->count();

                if ($otherActiveAdmins < 1) {
                    return ['blocked' => true, 'user' => $locked, 'old_role' => $oldRole];
                }
            }

            $locked->assignRole($newRole);
            if ($oldRole === UserRole::Admin->value && $newRole !== UserRole::Admin) {
                $locked->remember_token = Str::random(60);
            }
            $locked->save();

            if ($oldRole === UserRole::Admin->value && $newRole !== UserRole::Admin) {
                $this->revokeUserSessions($locked->id);
            }

            return ['blocked' => false, 'user' => $locked, 'old_role' => $oldRole];
        });

        if ($result['blocked']) {
            return back()->with('error', 'Tidak dapat menurunkan role admin terakhir yang aktif.');
        }

        $updated = $result['user'];

        $this->logger->log(
            action: 'user.role_updated',
            description: "Role akun {$updated->email} diubah dari {$result['old_role']} ke {$newRole->value}.",
            subject: $updated,
            properties: ['from' => $result['old_role'], 'to' => $newRole->value],
            request: $request
        );

        return back()->with('success', "Role {$updated->name} berhasil diperbarui menjadi {$newRole->label()}.");
    }

    private function revokeUserSessions(int $userId): void
    {
        if (config('session.driver') === 'database' && Schema::hasTable((string) config('session.table', 'sessions'))) {
            DB::table((string) config('session.table', 'sessions'))
                ->where('user_id', $userId)
                ->delete();
        }
    }
}
