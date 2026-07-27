<?php

namespace App\Modules\Asset\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Asset\Models\Asset;
use App\Modules\Asset\Models\AssetMaintenance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MaintenanceController extends Controller
{
    public function store(Request $request, Asset $asset): RedirectResponse
    {
        $data = $request->validate([
            'performed_on' => ['required', 'date'],
            'description'  => ['required', 'string', 'max:255'],
            'cost'         => ['nullable', 'numeric', 'min:0'],
            'performed_by' => ['nullable', 'string', 'max:255'],
        ]);

        $asset->maintenances()->create($data + ['cost' => $data['cost'] ?? 0]);

        return redirect()->route('assets.show', $asset)->with('status', 'Maintenance logged.');
    }

    public function destroy(Asset $asset, AssetMaintenance $maintenance): RedirectResponse
    {
        abort_unless($maintenance->asset_id === $asset->id, 404);

        $maintenance->delete();

        return redirect()->route('assets.show', $asset)->with('status', 'Maintenance record removed.');
    }
}
