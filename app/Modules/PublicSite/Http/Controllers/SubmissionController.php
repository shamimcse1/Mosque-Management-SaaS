<?php

namespace App\Modules\PublicSite\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\PublicSite\Models\PublicSubmission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Tenant-side inbox for messages submitted from the public website.
 */
class SubmissionController extends Controller
{
    public function index(Request $request): View
    {
        $type = $request->string('type')->toString();

        $submissions = PublicSubmission::query()
            ->when($type, fn ($q, $t) => $q->where('type', $t))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('website.messages.index', [
            'submissions' => $submissions,
            'type'        => $type,
            'types'       => PublicSubmission::TYPES,
            'unread'      => PublicSubmission::where('is_read', false)->count(),
        ]);
    }

    public function markRead(PublicSubmission $submission): RedirectResponse
    {
        $submission->update(['is_read' => ! $submission->is_read]);

        return back();
    }

    public function destroy(PublicSubmission $submission): RedirectResponse
    {
        $submission->delete();

        return back()->with('status', 'Message deleted.');
    }
}
