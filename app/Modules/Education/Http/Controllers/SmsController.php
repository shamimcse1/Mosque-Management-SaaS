<?php

namespace App\Modules\Education\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Student Management System — renders the /api/v1 web portal *inside* the admin
 * shell (same sidebar) at /sms/{view}. The session-authenticated admin gets a
 * short-lived Sanctum token minted server-side, which the embedded SPA uses to
 * call the API. No separate portal login is needed.
 */
class SmsController extends Controller
{
    /** Portal view keys the sidebar can deep-link to (mirrors the SPA nav). */
    private const VIEWS = [
        'dashboard', 'students', 'add-student', 'admissions', 'academics',
        'collect-fees', 'announcements', 'messages',
        'mark-attendance', 'grade', 'fees-due', 'children',
        'me-attendance', 'me-results', 'me-timetable', 'me-assignments', 'me-fees',
    ];

    public function show(Request $request, string $view = 'dashboard'): View
    {
        $user = $request->user();

        // Staff (education.view) and portal actors (education.self) may enter;
        // the SPA itself is role-aware about what each of them can see.
        abort_unless($user->can('education.view') || $user->can('education.self'), 403);

        if (! in_array($view, self::VIEWS, true)) {
            $view = 'dashboard';
        }

        // Keep at most one reusable web token per user.
        $user->tokens()->where('name', 'sms-web')->delete();
        $token = $user->createToken('sms-web')->plainTextToken;

        return view('sms', ['token' => $token, 'view' => $view]);
    }
}
