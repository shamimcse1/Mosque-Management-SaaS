<?php

namespace App\Modules\Nikah\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Nikah\Models\NikahRecord;
use App\Modules\Nikah\Models\NikahWitness;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WitnessController extends Controller
{
    public function store(Request $request, NikahRecord $nikah): RedirectResponse
    {
        $data = $request->validate([
            'name'    => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'side'    => ['required', Rule::in(NikahWitness::SIDES)],
        ]);

        $nikah->witnesses()->create($data);

        return redirect()->route('nikah.show', $nikah)->with('status', 'Witness added.');
    }

    public function destroy(NikahRecord $nikah, NikahWitness $witness): RedirectResponse
    {
        abort_unless($witness->nikah_record_id === $nikah->id, 404);

        $witness->delete();

        return redirect()->route('nikah.show', $nikah)->with('status', 'Witness removed.');
    }
}
