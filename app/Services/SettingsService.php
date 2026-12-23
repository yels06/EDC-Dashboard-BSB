<?php

namespace App\Services;

use App\Http\Middleware\EnsureGlobalAdministrator;
use App\Models\Branch;
use App\Models\User;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class SettingsService
{
    private function change(User $actor, Closure $operation): void
    {
        DB::transaction(function () use ($actor, $operation) {
            // Kunci yang sama mencegah dua admin saling menonaktifkan secara bersamaan.
            Role::where('name', 'Administrator')->where('guard_name', 'web')->lockForUpdate()->firstOrFail();
            $current = User::lockForUpdate()->findOrFail($actor->id);
            abort_unless(EnsureGlobalAdministrator::allows($current)
                && $current->session_version === $actor->session_version, 403);

            $operation();
        }, 3);
    }

    private function guardLastAdministrator(User $account): void
    {
        if (! $account->is_active || ! $account->all_branches || ! $account->hasRole('Administrator')) {
            return;
        }

        if (! User::role('Administrator')->where('is_active', true)
            ->where('all_branches', true)->whereKeyNot($account->id)->exists()) {
            throw ValidationException::withMessages([
                'role' => 'Pertahankan minimal satu Administrator aktif dengan akses seluruh cabang.',
            ]);
        }
    }

    public function saveUser(User $actor, #[\SensitiveParameter] array $data, ?User $existing = null): void
    {
        $this->change($actor, function () use ($actor, $data, $existing) {
            $account = $existing ? User::lockForUpdate()->findOrFail($existing->id) : new User();
            $roleChanged = ! $existing || ! $account->hasExactRoles([$data['role']]);
            if ($existing && ($data['role'] !== 'Administrator' || ! $data['all_branches'])) {
                $this->guardLastAdministrator($account);
            }
            if (isset($data['branch_id']) && ! Branch::whereKey($data['branch_id'])->lockForUpdate()->first()) {
                throw ValidationException::withMessages(['branch_id' => 'Cabang sudah tidak tersedia.']);
            }

            $account->name = $data['name'];
            $account->email = $data['email'];
            $account->all_branches = (bool) $data['all_branches'];
            $account->branch_id = $data['branch_id'];
            $scopeChanged = $account->isDirty(['branch_id', 'all_branches']);
            if (! $existing) {
                // Selalu hash input pengguna, meskipun teksnya sendiri tampak seperti hash.
                $account->password = Hash::make($data['password']);
            } elseif ($roleChanged || $scopeChanged || $account->isDirty('email')) {
                $account->session_version++;
            }
            try {
                $account->save();
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['email' => 'Email sudah dipakai oleh akun lain.']);
            }
            if ($roleChanged) {
                $account->syncRoles([$data['role']]);
            }

            AuditLog::record($existing ? 'user.updated' : 'user.created', $actor->id, 'user', $account->id);
            if ($roleChanged) {
                AuditLog::record('user.role_changed', $actor->id, 'user', $account->id);
            }
            if ($scopeChanged) {
                AuditLog::record('user.scope_changed', $actor->id, 'user', $account->id);
            }
        });
    }

    public function setActive(User $actor, User $target, bool $active): void
    {
        $this->change($actor, function () use ($actor, $target, $active) {
            $account = User::lockForUpdate()->findOrFail($target->id);
            if ($account->is_active === $active) {
                return;
            }
            if (! $active) {
                $this->guardLastAdministrator($account);
            }
            $account->is_active = $active;
            $account->session_version++;
            $account->save();
            AuditLog::record($active ? 'user.activated' : 'user.deactivated', $actor->id, 'user', $account->id);
        });
    }

    public function resetPassword(User $actor, User $target, #[\SensitiveParameter] string $password): void
    {
        $this->change($actor, function () use ($actor, $target, $password) {
            $account = User::lockForUpdate()->findOrFail($target->id);
            $account->password = Hash::make($password);
            $account->remember_token = null;
            $account->session_version++;
            $account->save();
            AuditLog::record('user.password_reset', $actor->id, 'user', $account->id);
        });
    }

    public function saveBranch(User $actor, array $data, ?Branch $existing = null): void
    {
        $this->change($actor, function () use ($actor, $data, $existing) {
            $branch = $existing ? Branch::lockForUpdate()->findOrFail($existing->id) : new Branch();
            try {
                $branch->fill($data)->save();
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['code' => 'Kode cabang sudah dipakai.']);
            }
            AuditLog::record($existing ? 'branch.updated' : 'branch.created', $actor->id, 'branch', $branch->id);
        });
    }

    public function deleteBranch(User $actor, Branch $target, ?string $confirmedCode): void
    {
        $this->change($actor, function () use ($actor, $target, $confirmedCode) {
            // Periksa kembali bersama kunci cabang karena relasi bisa berubah sesudah dialog dibuka.
            $branch = Branch::lockForUpdate()->findOrFail($target->id)->loadUsageForUpdate();
            if ($branch->hasUsage()) {
                throw ValidationException::withMessages([
                    'branch' => "Cabang {$branch->code} tidak dapat dihapus. Masih terkait dengan {$branch->usageSummary()}.",
                ]);
            }
            if ($confirmedCode !== $branch->code) {
                throw ValidationException::withMessages([
                    'branch' => 'Muat ulang halaman dan konfirmasikan kode cabang yang akan dihapus.',
                ]);
            }
            $branch->delete();
            AuditLog::record('branch.deleted', $actor->id, 'branch', $branch->id);
        });
    }
}
