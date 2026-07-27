<?php

namespace App\Modules\Event\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventRegistration;
use App\Modules\Member\Models\Member;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RegistrationController extends Controller
{
    public function store(Request $request, Event $event): RedirectResponse
    {
        $data = $request->validate([
            'member_id' => ['nullable', Rule::exists('members', 'id')->where('tenant_id', app('tenant.context')->id())],
            'name'      => ['required_without:member_id', 'nullable', 'string', 'max:255'],
            'phone'     => ['nullable', 'string', 'max:40'],
        ]);

        if ($event->isFull()) {
            throw ValidationException::withMessages(['name' => 'This event is full.']);
        }

        // Resolve the attendee name from a linked member when provided.
        $name = $data['name'] ?? Member::find($data['member_id'] ?? null)?->name;

        $event->registrations()->create([
            'member_id' => $data['member_id'] ?? null,
            'name'      => $name,
            'phone'     => $data['phone'] ?? null,
        ]);

        return redirect()->route('events.show', $event)->with('status', 'Registration added.');
    }

    public function toggleAttendance(Event $event, EventRegistration $registration): RedirectResponse
    {
        abort_unless($registration->event_id === $event->id, 404);

        $registration->update(['attended' => ! $registration->attended]);

        return redirect()->route('events.show', $event);
    }

    public function destroy(Event $event, EventRegistration $registration): RedirectResponse
    {
        abort_unless($registration->event_id === $event->id, 404);

        $registration->delete();

        return redirect()->route('events.show', $event)->with('status', 'Registration removed.');
    }
}
