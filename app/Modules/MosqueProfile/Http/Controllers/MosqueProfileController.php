<?php

namespace App\Modules\MosqueProfile\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\MosqueProfile\Models\MosqueProfile;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MosqueProfileController extends Controller
{
    public function __construct(protected TenantContext $context) {}

    public function edit(): View
    {
        return view('mosque-profile.edit', [
            'profile' => $this->profile(),
            'tenant'  => $this->context->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'about'     => ['nullable', 'string', 'max:2000'],
            'address'   => ['nullable', 'string', 'max:255'],
            'phone'     => ['nullable', 'string', 'max:40'],
            'email'     => ['nullable', 'email', 'max:255'],
            'website'   => ['nullable', 'url', 'max:255'],
            'bank_info'      => ['nullable', 'string', 'max:1000'],
            'livestream_url' => ['nullable', 'url', 'max:255'],
            'socials'        => ['array'],
            'socials.*' => ['nullable', 'string', 'max:255'],
        ]);

        $this->profile()->update($data + ['socials' => array_filter($data['socials'] ?? [])]);

        // Public website section visibility (also togglable by the Super Admin).
        // Only touch it when the section manager was actually on the submitted form.
        if ($request->has('sections_present')) {
            // Donate keeps its dedicated column for backward-compat.
            $this->context->get()->update([
                'donate_public_visible' => $request->boolean('donate_public_visible'),
            ]);

            $overrides = [];
            foreach (array_keys(config('website.sections')) as $key) {
                if ($key === 'donate') {
                    continue;
                }
                $overrides[$key] = $request->boolean("sections.{$key}");
            }
            $this->context->get()->update(['website_sections' => $overrides]);
        }

        return redirect()->route('mosque-profile.edit')->with('status', 'Mosque profile saved.');
    }

    protected function profile(): MosqueProfile
    {
        return MosqueProfile::firstOrCreate([]);
    }
}
