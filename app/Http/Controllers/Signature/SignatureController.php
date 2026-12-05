<?php

declare(strict_types=1);

namespace App\Http\Controllers\Signature;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Signature\SignatureService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SignatureController extends Controller
{
    /**
     * Preview berkas tanda tangan privat secara aman.
     */
    public function preview(Request $request, int|string $userId, SignatureService $service): BinaryFileResponse
    {
        $actor = $request->user();
        if (! $actor instanceof User) {
            abort(401, 'Unauthenticated.');
        }

        $target = User::findOrFail($userId);

        return $service->serveSignature($actor, $target);
    }
}
