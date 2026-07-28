<?php

namespace App\Modules\Education\Http\Api;

use App\Http\Controllers\Api\ApiController;
use App\Modules\Education\Http\Api\Requests\TimetableRequest;
use App\Modules\Education\Http\Api\Resources\TimetableResource;
use App\Modules\Education\Models\EducationClass;
use App\Modules\Education\Models\Teacher;
use App\Modules\Education\Models\Timetable;
use Illuminate\Http\JsonResponse;

class TimetableApiController extends ApiController
{
    public function store(TimetableRequest $request): JsonResponse
    {
        $entry = Timetable::create($request->validated());

        return $this->respondCreated(
            new TimetableResource($entry->load(['subject', 'teacher'])),
            'Timetable entry created.'
        );
    }

    public function update(TimetableRequest $request, Timetable $timetable): JsonResponse
    {
        $timetable->update($request->validated());

        return $this->respondOk(
            new TimetableResource($timetable->load(['subject', 'teacher'])),
            'Timetable entry updated.'
        );
    }

    public function destroy(Timetable $timetable): JsonResponse
    {
        $timetable->delete();

        return $this->respondNoContent('Timetable entry deleted.');
    }

    /** GET /classes/{class}/timetable — ordered by weekday then start time. */
    public function forClass(EducationClass $class): JsonResponse
    {
        $entries = $this->ordered(
            Timetable::where('education_class_id', $class->id)->with(['subject', 'teacher'])
        );

        return $this->respondOk(TimetableResource::collection($entries), 'Class timetable retrieved.');
    }

    /** GET /teachers/{teacher}/timetable */
    public function forTeacher(Teacher $teacher): JsonResponse
    {
        $entries = $this->ordered(
            Timetable::where('teacher_id', $teacher->id)->with(['subject', 'educationClass'])
        );

        return $this->respondOk(TimetableResource::collection($entries), 'Teacher timetable retrieved.');
    }

    /** Order rows by the canonical weekday sequence, then start time. */
    protected function ordered($query)
    {
        $cases = collect(Timetable::DAYS)
            ->map(fn ($d, $i) => "WHEN '{$d}' THEN {$i}")
            ->implode(' ');

        return $query
            ->orderByRaw("CASE day {$cases} ELSE 99 END")
            ->orderBy('start_time')
            ->get();
    }
}
