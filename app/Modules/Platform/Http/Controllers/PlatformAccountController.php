<?php

namespace App\Modules\Platform\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The platform admin's own account: profile and notification inbox.
 *
 * The tenant app has equivalent screens, but those routes live behind the
 * `tenant` middleware and 404 on the central domain — so the control plane
 * gets its own thin copies rendered in the platform layout.
 */
class PlatformAccountController extends Controller
{
    public function edit(Request $request): View
    {
        return view('platform.profile', ['user' => $request->user()]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->validated());

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return back()->with('status', 'Profile updated.');
    }

    public function notifications(Request $request): View
    {
        return view('platform.notifications', [
            'notifications' => $request->user()->notifications()->paginate(20),
        ]);
    }

    public function read(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        $url = $notification->data['url'] ?? null;

        return $url ? redirect($url) : back();
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('status', 'All notifications marked as read.');
    }

    public function updatePrefs(Request $request): RedirectResponse
    {
        $request->user()->update([
            'notification_prefs' => ['email' => $request->boolean('email')],
        ]);

        return back()->with('status', 'Notification preferences saved.');
    }
}
