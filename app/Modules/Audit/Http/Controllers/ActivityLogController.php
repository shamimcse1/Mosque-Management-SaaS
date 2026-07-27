<?php

namespace App\Modules\Audit\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Audit\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $logs = AuditLog::query()
            ->when($request->string('action')->toString(), fn ($q, $a) => $q->where('action', $a))
            ->when($request->string('type')->toString(), fn ($q, $t) => $q->where('subject_type', $t))
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return view('activity.index', [
            'logs'  => $logs,
            'types' => AuditLog::query()->distinct()->orderBy('subject_type')->pluck('subject_type')->filter(),
        ]);
    }
}
