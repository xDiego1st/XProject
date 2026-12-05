<?php

declare(strict_types=1);

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Platform\Settings\UserPreferenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocalePreferenceController extends Controller
{
    public function update(Request $request, UserPreferenceService $preferences): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', 'string', 'in:id,en'],
        ]);

        $user = $request->user();
        $preferences->setLocale($user instanceof User ? $user : null, (string) $validated['locale']);

        return back();
    }
}
