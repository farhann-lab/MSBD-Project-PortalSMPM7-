<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GuruRkmSsoController extends Controller
{
    /**
     * Redirect guru ke portal RKM dengan signed SSO token.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user || empty($user->m_admin_id)) {
            return redirect()
                ->back()
                ->with('error', 'Akun RKM belum ditautkan pada akun SIAKAD Anda.');
        }

        $secret = (string) config('services.rkm.sso_secret');
        $ssoUrl = (string) config('services.rkm.sso_url');

        if ($secret === '' || $ssoUrl === '') {
            return redirect()
                ->back()
                ->with('error', 'Konfigurasi SSO RKM belum lengkap.');
        }

        $payload = json_encode([
            'uid' => (int) $user->m_admin_id,
            'exp' => time() + 60,
            'nonce' => bin2hex(random_bytes(8)),
        ], JSON_THROW_ON_ERROR);

        $payloadB64 = rtrim(strtr(base64_encode($payload), '+/', '-_'), '=');
        $signature = hash_hmac('sha256', $payloadB64, $secret);
        $separator = str_contains($ssoUrl, '?') ? '&' : '?';

        return redirect()->away("{$ssoUrl}{$separator}token={$payloadB64}.{$signature}");
    }
}
