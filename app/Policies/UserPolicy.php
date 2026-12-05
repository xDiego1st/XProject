<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Role;
use App\Models\User;
use App\Platform\Iam\SudoModeService;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role as SpatieRole;

class UserPolicy
{
    public function viewAny(User $actor, ?string $roleSlug = null): Response
    {
        if (! $actor->can('user.view') && ! $actor->can('users.view')) {
            return Response::deny('Ditolak: Anda tidak memiliki permission user.view.');
        }

        if ($actor->hasRole('SUPER-ADMIN')) {
            return Response::allow();
        }

        if (! $roleSlug) {
            return Response::deny('Ditolak: Role target harus ditentukan.');
        }

        if (strtoupper($roleSlug) === 'ALL') {
            return Response::allow();
        }

        $normalized = str_replace(['-', '_'], ' ', strtolower($roleSlug));
        $targetRole = SpatieRole::whereRaw('LOWER(name) = ?', [strtolower($roleSlug)])
            ->orWhereRaw('LOWER(name) = ?', [$normalized])
            ->first();

        if (! $targetRole) {
            $rolesConfig = config('roles', []);
            foreach ($rolesConfig as $name => $meta) {
                if (strtolower($roleSlug) === strtolower(Str::slug($name))
                    || strtolower($roleSlug) === strtolower(Str::slug($meta['label'] ?? ''))
                    || strtolower($roleSlug) === strtolower($name)
                    || strtolower($roleSlug) === strtolower($meta['label'] ?? '')
                ) {
                    $targetRole = SpatieRole::where('name', $name)->first();
                    break;
                }
            }
        }

        if (! $targetRole) {
            return Response::deny("Ditolak: Role target '{$roleSlug}' tidak ditemukan.");
        }

        $targetRoleLevel = (int) $targetRole->level;
        $actorLevel = $actor->highestRoleLevel();

        if ($actorLevel <= $targetRoleLevel || $actor->hasRole($targetRole->name)) {
            return Response::deny('Ditolak: Anda tidak memiliki wewenang untuk melihat daftar pengguna pada role sendiri atau role dengan level setara/lebih tinggi.');
        }

        return Response::allow();
    }

    public function view(User $actor, User $target): Response
    {
        if ($actor->id === $target->id) {
            return Response::allow();
        }

        return $this->authorizeManage($actor, $target, 'user.view', 'melihat');
    }

    public function create(User $actor): Response
    {
        return ($actor->can('user.create') || $actor->can('users.create'))
            ? Response::allow()
            : Response::deny('Ditolak: Anda tidak memiliki permission user.create.');
    }

    public function createWithPayload(User $actor, array $payload): Response
    {
        if (! $actor->can('user.create') && ! $actor->can('users.create')) {
            return Response::deny('Ditolak: Anda tidak memiliki permission user.create.');
        }

        $roleName = (string) ($payload['role_name'] ?? ($payload['role_slug'] ?? 'USER'));
        $isSuperAdminTarget = strtoupper($roleName) === 'SUPER-ADMIN';

        if ($isSuperAdminTarget) {
            if (! $actor->hasRole('SUPER-ADMIN')) {
                return Response::deny('Ditolak: Anda tidak dapat membuat akun SUPER-ADMIN.');
            }

            if (! app(SudoModeService::class)->isActive()) {
                return Response::deny('Ditolak: Konfirmasi password (sudo mode 10 menit) diperlukan untuk menetapkan role SUPER-ADMIN.');
            }

            return Response::allow();
        }

        if ($actor->hasRole('SUPER-ADMIN')) {
            return Response::allow();
        }

        $dbRole = SpatieRole::where('name', $roleName)->first();
        $targetRoleLevel = (int) ($payload['role_level'] ?? $dbRole?->level ?? Role::getDefaultLevel($roleName));

        if ($actor->highestRoleLevel() <= $targetRoleLevel) {
            return Response::deny('Ditolak: Anda tidak dapat membuat akun dengan level setara atau lebih tinggi.');
        }

        return Response::allow();
    }

    public function update(User $actor, User $target): Response
    {
        return $this->authorizeManage($actor, $target, 'user.update', 'mengubah');
    }

    public function delete(User $actor, User $target): Response
    {
        if ($actor->id === $target->id) {
            return Response::deny('Ditolak: Anda tidak dapat menghapus akun sendiri.');
        }

        if ($target->hasRole('SUPER-ADMIN') && ! $actor->hasRole('SUPER-ADMIN')) {
            return Response::deny('Ditolak: Anda tidak dapat menghapus akun SUPER-ADMIN.');
        }

        return $this->authorizeManage($actor, $target, 'user.delete', 'menghapus');
    }

    public function restore(User $actor, User $target): Response
    {
        if ($target->hasRole('SUPER-ADMIN') && ! $actor->hasRole('SUPER-ADMIN')) {
            return Response::deny('Ditolak: Anda tidak dapat memulihkan akun SUPER-ADMIN.');
        }

        return $this->authorizeManage($actor, $target, 'user.delete', 'memulihkan');
    }

    public function forceDelete(User $actor, User $target): Response
    {
        if ($actor->id === $target->id) {
            return Response::deny('Ditolak: Anda tidak dapat menghapus akun sendiri secara permanen.');
        }

        if ($target->hasRole('SUPER-ADMIN') && ! $actor->hasRole('SUPER-ADMIN')) {
            return Response::deny('Ditolak: Anda tidak dapat menghapus akun SUPER-ADMIN secara permanen.');
        }

        return $this->authorizeManage($actor, $target, 'user.delete', 'menghapus permanen');
    }

    public function resetPassword(User $actor, User $target): Response
    {
        return $this->authorizeManage($actor, $target, 'user.reset_password', 'reset password');
    }

    public function reset2fa(User $actor, User $target): Response
    {
        return $this->authorizeManage($actor, $target, 'user.reset_2fa', 'reset 2FA');
    }

    public function forceLogout(User $actor, User $target): Response
    {
        return $this->authorizeManage($actor, $target, 'user.force_logout', 'force logout');
    }

    public function toggleStatus(User $actor, User $target): Response
    {
        if ($actor->id === $target->id) {
            return Response::deny('Ditolak: Anda tidak dapat mengubah status akun Anda sendiri.');
        }

        if ($target->hasRole('SUPER-ADMIN') && ! $actor->hasRole('SUPER-ADMIN')) {
            return Response::deny('Ditolak: Anda tidak dapat mengubah status akun SUPER-ADMIN.');
        }

        return $this->authorizeManage($actor, $target, 'user.update', 'mengubah status');
    }

    public function changePassword(User $actor, User $target): Response
    {
        if ($target->hasRole('SUPER-ADMIN')) {
            if (! $actor->hasRole('SUPER-ADMIN')) {
                return Response::deny('Ditolak: Anda tidak dapat mengubah password akun SUPER-ADMIN.');
            }

            if ($actor->id !== $target->id && ! app(SudoModeService::class)->isActive()) {
                return Response::deny('Ditolak: Konfirmasi password (sudo mode 10 menit) diperlukan untuk mengubah password SUPER-ADMIN lain.');
            }

            return Response::allow();
        }

        if (! $actor->can('user.update') && ! $actor->can('users.update') && ! $actor->can('user.reset_password') && ! $actor->can('users.reset_password')) {
            return Response::deny('Ditolak: Anda tidak memiliki permission untuk mengubah password pengguna.');
        }

        if ($actor->hasRole('SUPER-ADMIN')) {
            return Response::allow();
        }

        if (! $actor->canManage($target)) {
            return Response::deny('Ditolak: Anda tidak dapat mengubah password akun dengan level setara atau lebih tinggi.');
        }

        return Response::allow();
    }

    public function changeRole(User $actor, User $target, ?string $newRoleName = null): Response
    {
        if (! $actor->hasRole('SUPER-ADMIN')) {
            return Response::deny('Ditolak: Hanya SUPER-ADMIN yang berwenang untuk memberikan atau mengubah role pengguna.');
        }

        if ($actor->id === $target->id && $newRoleName !== null && strtoupper($newRoleName) !== 'SUPER-ADMIN') {
            return Response::deny('Ditolak: Anda tidak dapat mencabut role SUPER-ADMIN dari akun Anda sendiri.');
        }

        $touchesSuperAdmin = $target->hasRole('SUPER-ADMIN')
            || ($newRoleName !== null && strtoupper($newRoleName) === 'SUPER-ADMIN');

        if ($touchesSuperAdmin && ! app(SudoModeService::class)->isActive()) {
            return Response::deny('Ditolak: Konfirmasi password (sudo mode 10 menit) diperlukan untuk menetapkan atau mengubah role SUPER-ADMIN.');
        }

        return Response::allow();
    }

    private function authorizeManage(
        User $actor,
        User $target,
        string $permission,
        string $actionVerb
    ): Response {
        $pluralPerm = str_replace('user.', 'users.', $permission);
        if (! $actor->can($permission) && ! $actor->can($pluralPerm)) {
            return Response::deny("Ditolak: Anda tidak memiliki permission {$permission}.");
        }

        if ($actor->hasRole('SUPER-ADMIN')) {
            return Response::allow();
        }

        if ($target->hasRole('SUPER-ADMIN')) {
            return Response::deny("Ditolak: Anda tidak dapat {$actionVerb} akun SUPER-ADMIN.");
        }

        if (! $actor->canManage($target)) {
            return Response::deny("Ditolak: Anda tidak dapat {$actionVerb} akun dengan level setara atau lebih tinggi.");
        }

        return Response::allow();
    }
}
