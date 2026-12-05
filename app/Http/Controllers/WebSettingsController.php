<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class WebSettingsController extends Controller
{
    public function ack(Request $request)
    {
        $request->validate([
            'version' => 'required|string|max:100',
        ]);

        $version = $request->string('version')->toString();
        $key = "login_notice_ack_{$version}";

        // Simpan di session (untuk sesi berjalan)
        $request->session()->put($key, true);

        // Simpan juga di cookie (lintas logout)
        // Durasi: 180 hari (menit)
        $minutes = 60 * 24 * 180;
        $secure = config('session.secure'); // ikut setting prod
        $httpOnly = false;                    // biar tak perlu dibaca JS, bisa true juga (Blade pakai request()->cookie)
        $sameSite = 'Lax';

        return response()->json(['ok' => true])
            ->cookie(
                'login_notice_seen',     // nama cookie
                $version,                // value = versi notice
                $minutes,                // menit
                '/',                     // path
                null,                    // domain (null = current host)
                $secure,                 // secure
                $httpOnly,               // httpOnly
                false,                   // raw
                $sameSite                // sameSite
            );
    }
}
