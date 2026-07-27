<?php

namespace App\Modules\Asset\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Asset\Http\Requests\AssetRequest;
use App\Modules\Asset\Models\Asset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssetController extends Controller
{
    public function index(Request $request): View
    {
        $assets = Asset::query()
            ->withCount('maintenances')
            ->when($request->string('category')->toString(), fn ($q, $c) => $q->where('category', $c))
            ->when($request->string('status')->toString(), fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('assets.index', ['assets' => $assets]);
    }

    public function create(): View
    {
        return view('assets.create', ['asset' => new Asset(['status' => 'in_use', 'category' => 'furniture'])]);
    }

    public function store(AssetRequest $request): RedirectResponse
    {
        $asset = Asset::create($request->validated());

        return redirect()->route('assets.show', $asset)->with('status', 'Asset registered.');
    }

    public function show(Asset $asset): View
    {
        $asset->load(['maintenances' => fn ($q) => $q->latest('performed_on')]);

        return view('assets.show', ['asset' => $asset]);
    }

    public function edit(Asset $asset): View
    {
        return view('assets.edit', ['asset' => $asset]);
    }

    public function update(AssetRequest $request, Asset $asset): RedirectResponse
    {
        $asset->update($request->validated());

        return redirect()->route('assets.show', $asset)->with('status', 'Asset updated.');
    }

    public function destroy(Asset $asset): RedirectResponse
    {
        $asset->delete();

        return redirect()->route('assets.index')->with('status', 'Asset removed.');
    }
}
