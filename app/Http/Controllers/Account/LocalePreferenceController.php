<?php

declare(strict_types=1);

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Platform\Settings\UserPreferenceService;
use Carbon\Carbon;
use Devrabiul\ToastMagic\Facades\ToastMagic;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

class LocalePreferenceController extends Controller
{
    public function update(Request $request, UserPreferenceService $preferences): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', 'string', 'in:id,en'],
        ]);

        $user = $request->user();
        $normalized = $preferences->setLocale($user instanceof User ? $user : null, (string) $validated['locale']);

        App::setLocale($normalized);
        Carbon::setLocale($normalized);

        $languageName = $normalized === 'en' ? 'English (EN)' : 'Bahasa Indonesia (ID)';
        ToastMagic::success(
            __('common.locale.switched_title'),
            __('common.locale.switched_message', ['language' => $languageName])
        );

        return back();
    }
}
