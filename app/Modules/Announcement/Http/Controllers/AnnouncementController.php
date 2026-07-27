<?php

namespace App\Modules\Announcement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Announcement\Events\AnnouncementPublished;
use App\Modules\Announcement\Http\Requests\AnnouncementRequest;
use App\Modules\Announcement\Models\Announcement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(): View
    {
        return view('announcements.index', [
            'announcements' => Announcement::latest()->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('announcements.create', ['announcement' => new Announcement(['type' => 'general'])]);
    }

    public function store(AnnouncementRequest $request): RedirectResponse
    {
        $publish = $request->boolean('is_published');

        $announcement = Announcement::create($request->validated() + [
            'is_published' => $publish,
            'published_at' => $publish ? now() : null,
        ]);

        // Blast a notification if published with the notify option.
        if ($publish && $request->boolean('notify')) {
            AnnouncementPublished::dispatch($announcement);
        }

        return redirect()->route('announcements.index')->with('status', 'Announcement saved.');
    }

    public function edit(Announcement $announcement): View
    {
        return view('announcements.edit', ['announcement' => $announcement]);
    }

    public function update(AnnouncementRequest $request, Announcement $announcement): RedirectResponse
    {
        $announcement->update($request->validated());

        return redirect()->route('announcements.index')->with('status', 'Announcement updated.');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();

        return redirect()->route('announcements.index')->with('status', 'Announcement removed.');
    }

    /** Publish a draft and (optionally) notify the mosque's users. */
    public function publish(Request $request, Announcement $announcement): RedirectResponse
    {
        if (! $announcement->is_published) {
            $announcement->update(['is_published' => true, 'published_at' => now()]);

            if ($request->boolean('notify', true)) {
                AnnouncementPublished::dispatch($announcement);
            }
        }

        return redirect()->route('announcements.index')->with('status', 'Announcement published.');
    }

    public function unpublish(Announcement $announcement): RedirectResponse
    {
        $announcement->update(['is_published' => false]);

        return redirect()->route('announcements.index')->with('status', 'Announcement unpublished.');
    }
}
