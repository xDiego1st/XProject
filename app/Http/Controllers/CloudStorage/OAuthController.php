<?php

declare(strict_types=1);

namespace App\Http\Controllers\CloudStorage;

use App\Http\Controllers\Controller;
use App\Models\CloudStorageConnection;
use App\Platform\Storage\CloudStorageManager;
use App\Platform\Storage\Providers\GoogleDriveProvider;
use App\Policies\StoragePolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Throwable;

class OAuthController extends Controller
{
    public function callback(Request $request, CloudStorageManager $manager): RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! $user->hasRole('SUPER-ADMIN')) {
            abort(403, 'Hanya SUPER-ADMIN yang diizinkan menyelesaikan OAuth Cloud Storage.');
        }

        Gate::authorize('manage', StoragePolicy::class);

        $expectedState = $request->session()->pull('cloud_storage_oauth_state');
        $rawState = $request->query('state');

        if (
            ! is_string($expectedState)
            || ! is_string($rawState)
            || $expectedState === ''
            || $rawState === ''
            || ! hash_equals($expectedState, $rawState)
        ) {
            abort(403, 'OAuth CSRF state tidak valid atau kedaluwarsa.');
        }

        $rawCode = $request->query('code');
        $code = is_string($rawCode) ? $rawCode : '';
        $connectionId = $request->session()->pull('cloud_storage_oauth_connection_id');

        if ($code === '' || empty($connectionId)) {
            return redirect()->route('admin.system.storage.providers.index')
                ->with('error', 'Proses OAuth gagal atau sesi koneksi tidak ditemukan.');
        }

        $connection = CloudStorageConnection::find($connectionId);
        if (! $connection) {
            return redirect()->route('admin.system.storage.providers.index')
                ->with('error', 'Koneksi Cloud Storage tidak ditemukan.');
        }

        try {
            $provider = $manager->driver($connection);
            if (! $provider instanceof GoogleDriveProvider) {
                throw new \RuntimeException('Koneksi bukan bertipe Google Drive OAuth2.');
            }

            $credentials = is_array($connection->credentials_encrypted) ? $connection->credentials_encrypted : [];
            $provider->getClient()->setClientId((string) ($credentials['client_id'] ?? ''));
            $provider->getClient()->setClientSecret((string) ($credentials['client_secret'] ?? ''));
            $provider->getClient()->setRedirectUri(route('admin.system.storage.oauth.callback'));

            $tokenResponse = $provider->authenticate($code);

            if (isset($tokenResponse['error'])) {
                throw new \RuntimeException((string) ($tokenResponse['error_description'] ?? $tokenResponse['error']));
            }

            $updatedCredentials = array_merge($credentials, [
                'access_token' => $tokenResponse['access_token'] ?? ($credentials['access_token'] ?? null),
                'refresh_token' => $tokenResponse['refresh_token'] ?? ($credentials['refresh_token'] ?? null),
            ]);

            $connection->update([
                'credentials_encrypted' => $updatedCredentials,
                'token_expires_at' => isset($tokenResponse['expires_in'])
                    ? now()->addSeconds(max(60, (int) $tokenResponse['expires_in']))
                    : null,
                'health_status' => 'healthy',
                'is_active' => true,
                'last_checked_at' => now(),
                'updated_by' => $user->id,
            ]);

            return redirect()->route('admin.system.storage.providers.index')
                ->with('success', 'Berhasil menghubungkan koneksi Cloud Storage!');
        } catch (Throwable $e) {
            $connection->update([
                'health_status' => 'unhealthy',
                'last_checked_at' => now(),
            ]);

            return redirect()->route('admin.system.storage.providers.index')
                ->with('error', 'Gagal menghubungkan OAuth: '.$e->getMessage());
        }
    }
}
