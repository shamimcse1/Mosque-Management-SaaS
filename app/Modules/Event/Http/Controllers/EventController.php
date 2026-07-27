<?php

namespace App\Modules\Event\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Event\Http\Requests\EventRequest;
use App\Modules\Event\Models\Event;
use App\Modules\Member\Models\Member;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(Request $request): View
    {
        $events = Event::query()
            ->withCount('registrations')
            ->when($request->string('type')->toString(), fn ($q, $t) => $q->where('type', $t))
            ->orderByDesc('starts_at')
            ->paginate(15)
            ->withQueryString();

        return view('events.index', ['events' => $events]);
    }

    public function create(): View
    {
        return view('events.create', [
            'event' => new Event(['status' => 'published', 'starts_at' => now()->addWeek()]),
        ]);
    }

    public function store(EventRequest $request): RedirectResponse
    {
        $event = Event::create($request->validated());

        return redirect()->route('events.show', $event)->with('status', 'Event created.');
    }

    public function show(Event $event): View
    {
        $event->load(['registrations' => fn ($q) => $q->latest()]);

        return view('events.show', [
            'event'   => $event,
            'members' => Member::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function edit(Event $event): View
    {
        return view('events.edit', ['event' => $event]);
    }

    public function update(EventRequest $request, Event $event): RedirectResponse
    {
        $event->update($request->validated());

        return redirect()->route('events.show', $event)->with('status', 'Event updated.');
    }

    public function destroy(Event $event): RedirectResponse
    {
        $event->delete();

        return redirect()->route('events.index')->with('status', 'Event removed.');
    }
}
