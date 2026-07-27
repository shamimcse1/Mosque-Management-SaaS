<?php

namespace App\Modules\Settings\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * General workspace settings — timezone, base currency, language, date format.
 * These edit the tenant record directly and drive currency/date display
 * across the app.
 */
class SettingsController extends Controller
{
    public function __construct(protected TenantContext $context) {}

    public function edit(): View
    {
        return view('settings.general', [
            'tenant'     => $this->context->get(),
            'currencies' => array_keys(config('money.symbols')),
            'timezones'  => \DateTimeZone::listIdentifiers(),
            'locales'    => ['en' => 'English', 'bn' => 'বাংলা', 'ar' => 'العربية', 'ur' => 'اردو'],
            'formats'    => ['d M Y' => '01 Jan 2026', 'd/m/Y' => '01/01/2026', 'm/d/Y' => '01/01/2026', 'Y-m-d' => '2026-01-01'],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'timezone'    => ['required', 'timezone'],
            'currency'    => ['required', Rule::in(array_keys(config('money.symbols')))],
            'locale'      => ['required', 'string', 'max:8'],
            'date_format' => ['required', 'string', 'max:20'],
        ]);

        $this->context->get()->update($data);

        return redirect()->route('settings.general')->with('status', 'Settings saved.');
    }
}
