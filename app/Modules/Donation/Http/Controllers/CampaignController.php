<?php

namespace App\Modules\Donation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Donation\Models\Campaign;
use App\Modules\Donation\Models\DonationCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CampaignController extends Controller
{
    public function index(): View
    {
        return view('campaigns.index', [
            'campaigns' => Campaign::with('category')->orderBy('sort_order')->orderByDesc('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('campaigns.create', [
            'campaign'   => new Campaign(['is_active' => true]),
            'categories' => DonationCategory::where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Campaign::create($this->validated($request));

        return redirect()->route('campaigns.index')->with('status', 'Campaign created.');
    }

    public function edit(Campaign $campaign): View
    {
        return view('campaigns.edit', [
            'campaign'   => $campaign,
            'categories' => DonationCategory::where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function update(Request $request, Campaign $campaign): RedirectResponse
    {
        $campaign->update($this->validated($request));

        return redirect()->route('campaigns.index')->with('status', 'Campaign updated.');
    }

    public function destroy(Campaign $campaign): RedirectResponse
    {
        $campaign->delete();

        return redirect()->route('campaigns.index')->with('status', 'Campaign deleted.');
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'title'                => ['required', 'string', 'max:160'],
            'description'          => ['nullable', 'string', 'max:2000'],
            'goal_amount'          => ['required', 'numeric', 'min:0'],
            'donation_category_id' => ['nullable', Rule::exists('donation_categories', 'id')],
            'sort_order'           => ['nullable', 'integer'],
            'is_active'            => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = $data['sort_order'] ?? 0;

        return $data;
    }
}
