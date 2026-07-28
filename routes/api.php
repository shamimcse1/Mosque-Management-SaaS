<?php

use App\Http\Controllers\Api\AuthController;
use App\Modules\Education\Http\Api\AdmissionApiController;
use App\Modules\Education\Http\Api\AssignmentApiController;
use App\Modules\Education\Http\Api\AttendanceApiController;
use App\Modules\Education\Http\Api\ClassApiController;
use App\Modules\Education\Http\Api\CommunicationController;
use App\Modules\Education\Http\Api\DashboardApiController;
use App\Modules\Education\Http\Api\ExamApiController;
use App\Modules\Education\Http\Api\FeeCategoryApiController;
use App\Modules\Education\Http\Api\FeeReportApiController;
use App\Modules\Education\Http\Api\GuardianApiController;
use App\Modules\Education\Http\Api\StudentFeeApiController;
use App\Modules\Education\Http\Api\SectionApiController;
use App\Modules\Education\Http\Api\StudentApiController;
use App\Modules\Education\Http\Api\ParentPortalController;
use App\Modules\Education\Http\Api\StudentPortalController;
use App\Modules\Education\Http\Api\SubjectApiController;
use App\Modules\Education\Http\Api\TeacherApiController;
use App\Modules\Education\Http\Api\TimetableApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Mobile / JSON API (v1)
|--------------------------------------------------------------------------
|
| Token-authenticated (Laravel Sanctum) endpoints for the mobile app. All
| responses use the standard envelope (App\Support\Api\ApiResponse).
|
| Tenant resolution:
|   - Protected routes: `tenant.api` derives the workspace from the token user.
|   - Public routes needing a workspace: send an `X-Tenant` header (slug).
|
*/

Route::prefix('v1')->group(function () {

    // ---- Public (no token) ------------------------------------------------
    Route::post('auth/login', [AuthController::class, 'login'])->name('api.auth.login');

    // Prospective applicants submit admissions with an X-Tenant header.
    Route::middleware('tenant.api')->group(function () {
        Route::post('admissions/apply', [AdmissionApiController::class, 'submit'])->name('api.admissions.apply');
    });

    // ---- Protected (Sanctum token + tenant scope) -------------------------
    Route::middleware(['auth:sanctum', 'tenant.api'])->group(function () {
        Route::get('auth/me', [AuthController::class, 'me'])->name('api.auth.me');
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('api.auth.logout');

        // Role-aware dashboard (admin / teacher / student / parent).
        Route::get('dashboard', [DashboardApiController::class, 'index'])->name('api.dashboard');

        // Communication available to every authenticated workspace member.
        Route::get('announcements', [CommunicationController::class, 'announcements'])->name('api.announcements.index');
        Route::get('class-notices', [CommunicationController::class, 'classNotices'])->name('api.class-notices.index');
        Route::post('me/devices', [CommunicationController::class, 'registerDevice'])->name('api.me.devices');
        Route::get('contacts', [CommunicationController::class, 'contacts'])->name('api.contacts');
        Route::get('messages', [CommunicationController::class, 'inbox'])->name('api.messages.inbox');
        Route::post('messages', [CommunicationController::class, 'sendMessage'])->name('api.messages.send');
        Route::post('messages/{message}/read', [CommunicationController::class, 'markRead'])->name('api.messages.read');

        // ---------- Students ----------
        Route::middleware('can:education.view')->group(function () {
            Route::get('students', [StudentApiController::class, 'index'])->name('api.students.index');
            Route::get('students/{student}', [StudentApiController::class, 'show'])->name('api.students.show');
            Route::get('guardians', [GuardianApiController::class, 'index'])->name('api.guardians.index');
            Route::get('guardians/{guardian}', [GuardianApiController::class, 'show'])->name('api.guardians.show');

            // Academic structure (read).
            Route::get('classes', [ClassApiController::class, 'index'])->name('api.classes.index');
            Route::get('classes/{class}', [ClassApiController::class, 'show'])->name('api.classes.show');
            Route::get('classes/{class}/sections', [SectionApiController::class, 'index'])->name('api.classes.sections.index');
            Route::get('classes/{class}/students', [ClassApiController::class, 'roster'])->name('api.classes.roster');
            Route::get('subjects', [SubjectApiController::class, 'index'])->name('api.subjects.index');
            Route::get('subjects/{subject}', [SubjectApiController::class, 'show'])->name('api.subjects.show');
            Route::get('teachers', [TeacherApiController::class, 'index'])->name('api.teachers.index');
            Route::get('teachers/{teacher}', [TeacherApiController::class, 'show'])->name('api.teachers.show');

            // Attendance (read) + timetable (read).
            Route::get('classes/{class}/attendance', [AttendanceApiController::class, 'forClass'])->name('api.classes.attendance');
            Route::get('classes/{class}/attendance/report', [AttendanceApiController::class, 'monthlyReport'])->name('api.classes.attendance.report');
            Route::get('students/{student}/attendance', [AttendanceApiController::class, 'forStudent'])->name('api.students.attendance');
            Route::get('classes/{class}/timetable', [TimetableApiController::class, 'forClass'])->name('api.classes.timetable');
            Route::get('teachers/{teacher}/timetable', [TimetableApiController::class, 'forTeacher'])->name('api.teachers.timetable');

            // Exams + results (read).
            Route::get('exams', [ExamApiController::class, 'index'])->name('api.exams.index');
            Route::get('exams/{exam}', [ExamApiController::class, 'show'])->name('api.exams.show');
            Route::get('exams/{exam}/results', [ExamApiController::class, 'results'])->name('api.exams.results');
            Route::get('students/{student}/exams/{exam}/report-card', [ExamApiController::class, 'reportCard'])->name('api.students.report-card');

            // Assignments (read).
            Route::get('assignments', [AssignmentApiController::class, 'index'])->name('api.assignments.index');
            Route::get('assignments/{assignment}', [AssignmentApiController::class, 'show'])->name('api.assignments.show');
        });

        // Teacher academic actions (education.teach) — also available to admins.
        Route::middleware('can:education.teach')->group(function () {
            Route::post('classes/{class}/attendance', [AttendanceApiController::class, 'mark'])->name('api.classes.attendance.mark');

            // Exam marks entry (per subject).
            Route::put('exams/{exam}/subjects/{subject}/marks', [ExamApiController::class, 'enterMarks'])->name('api.exams.marks');

            // Assignment authoring + grading.
            Route::post('assignments', [AssignmentApiController::class, 'store'])->name('api.assignments.store');
            Route::match(['put', 'patch'], 'assignments/{assignment}', [AssignmentApiController::class, 'update'])->name('api.assignments.update');
            Route::delete('assignments/{assignment}', [AssignmentApiController::class, 'destroy'])->name('api.assignments.destroy');
            Route::get('assignments/{assignment}/submissions', [AssignmentApiController::class, 'submissions'])->name('api.assignments.submissions');
            Route::post('submissions/{submission}/grade', [AssignmentApiController::class, 'grade'])->name('api.submissions.grade');
        });

        // Student + Parent self-service portals (education.self).
        Route::middleware('can:education.self')->group(function () {
            Route::post('assignments/{assignment}/submit', [AssignmentApiController::class, 'submit'])->name('api.assignments.submit');

            // Student portal.
            Route::get('me/student', [StudentPortalController::class, 'profile'])->name('api.me.student');
            Route::get('me/attendance', [StudentPortalController::class, 'attendance'])->name('api.me.attendance');
            Route::get('me/timetable', [StudentPortalController::class, 'timetable'])->name('api.me.timetable');
            Route::get('me/results', [StudentPortalController::class, 'results'])->name('api.me.results');
            Route::get('me/assignments', [StudentPortalController::class, 'assignments'])->name('api.me.assignments');
            Route::get('me/fees', [StudentPortalController::class, 'fees'])->name('api.me.fees');

            // Parent portal.
            Route::get('me/children', [ParentPortalController::class, 'children'])->name('api.me.children');
            Route::get('me/children/{student}/attendance', [ParentPortalController::class, 'attendance'])->name('api.me.children.attendance');
            Route::get('me/children/{student}/results', [ParentPortalController::class, 'results'])->name('api.me.children.results');
            Route::get('me/children/{student}/assignments', [ParentPortalController::class, 'assignments'])->name('api.me.children.assignments');
            Route::get('me/children/{student}/fees', [ParentPortalController::class, 'fees'])->name('api.me.children.fees');
        });

        // Post a class notice — teachers + admins.
        Route::middleware('can:education.teach')->group(function () {
            Route::post('class-notices', [CommunicationController::class, 'storeClassNotice'])->name('api.class-notices.store');
        });

        // Publish a mosque-wide announcement.
        Route::middleware('can:announcements.manage')->group(function () {
            Route::post('announcements', [CommunicationController::class, 'storeAnnouncement'])->name('api.announcements.store');
        });

        // ---------- Fees (Accountant: education.fees; admins included) ----------
        Route::middleware('can:education.fees')->group(function () {
            // Fee categories.
            Route::get('fee-categories', [FeeCategoryApiController::class, 'index'])->name('api.fee-categories.index');
            Route::post('fee-categories', [FeeCategoryApiController::class, 'store'])->name('api.fee-categories.store');
            Route::get('fee-categories/{feeCategory}', [FeeCategoryApiController::class, 'show'])->name('api.fee-categories.show');
            Route::match(['put', 'patch'], 'fee-categories/{feeCategory}', [FeeCategoryApiController::class, 'update'])->name('api.fee-categories.update');
            Route::delete('fee-categories/{feeCategory}', [FeeCategoryApiController::class, 'destroy'])->name('api.fee-categories.destroy');

            // Reports (declared before {studentFee} so "reports" isn't captured as an id).
            Route::get('fees/reports/collection', [FeeReportApiController::class, 'collection'])->name('api.fees.reports.collection');
            Route::get('fees/reports/due', [FeeReportApiController::class, 'due'])->name('api.fees.reports.due');
            Route::get('fees/reports/paid', [FeeReportApiController::class, 'paid'])->name('api.fees.reports.paid');

            // Student fees + payments.
            Route::get('student-fees', [StudentFeeApiController::class, 'index'])->name('api.student-fees.index');
            Route::post('student-fees', [StudentFeeApiController::class, 'store'])->name('api.student-fees.store');
            Route::post('student-fees/bulk', [StudentFeeApiController::class, 'bulkAssign'])->name('api.student-fees.bulk');
            Route::get('student-fees/{studentFee}', [StudentFeeApiController::class, 'show'])->name('api.student-fees.show');
            Route::delete('student-fees/{studentFee}', [StudentFeeApiController::class, 'destroy'])->name('api.student-fees.destroy');
            Route::post('student-fees/{studentFee}/waive', [StudentFeeApiController::class, 'waive'])->name('api.student-fees.waive');
            Route::post('student-fees/{studentFee}/payments', [StudentFeeApiController::class, 'pay'])->name('api.student-fees.pay');
            Route::get('student-fees/{studentFee}/payments', [StudentFeeApiController::class, 'payments'])->name('api.student-fees.payments');
            Route::get('payments/{payment}/receipt', [StudentFeeApiController::class, 'receipt'])->name('api.payments.receipt');
        });

        Route::middleware('can:education.manage')->group(function () {
            Route::post('students', [StudentApiController::class, 'store'])->name('api.students.store');
            Route::match(['put', 'patch'], 'students/{student}', [StudentApiController::class, 'update'])->name('api.students.update');
            Route::post('students/{student}/archive', [StudentApiController::class, 'archive'])->name('api.students.archive');
            Route::delete('students/{student}', [StudentApiController::class, 'destroy'])->name('api.students.destroy');

            Route::post('students/{student}/guardians', [StudentApiController::class, 'attachGuardian'])->name('api.students.guardians.attach');
            Route::delete('students/{student}/guardians/{guardian}', [StudentApiController::class, 'detachGuardian'])->name('api.students.guardians.detach');
            Route::post('students/{student}/documents', [StudentApiController::class, 'uploadDocument'])->name('api.students.documents.store');
            Route::delete('students/{student}/documents/{document}', [StudentApiController::class, 'deleteDocument'])->name('api.students.documents.destroy');

            // ---------- Guardians ----------
            Route::post('guardians', [GuardianApiController::class, 'store'])->name('api.guardians.store');
            Route::match(['put', 'patch'], 'guardians/{guardian}', [GuardianApiController::class, 'update'])->name('api.guardians.update');
            Route::delete('guardians/{guardian}', [GuardianApiController::class, 'destroy'])->name('api.guardians.destroy');

            // ---------- Admissions (review workflow) ----------
            Route::get('admissions', [AdmissionApiController::class, 'index'])->name('api.admissions.index');
            Route::get('admissions/{admission}', [AdmissionApiController::class, 'show'])->name('api.admissions.show');
            Route::post('admissions/{admission}/approve', [AdmissionApiController::class, 'approve'])->name('api.admissions.approve');
            Route::post('admissions/{admission}/reject', [AdmissionApiController::class, 'reject'])->name('api.admissions.reject');
            Route::post('admissions/{admission}/enroll', [AdmissionApiController::class, 'enroll'])->name('api.admissions.enroll');

            // ---------- Classes ----------
            Route::post('classes', [ClassApiController::class, 'store'])->name('api.classes.store');
            Route::match(['put', 'patch'], 'classes/{class}', [ClassApiController::class, 'update'])->name('api.classes.update');
            Route::delete('classes/{class}', [ClassApiController::class, 'destroy'])->name('api.classes.destroy');
            Route::put('classes/{class}/subjects', [ClassApiController::class, 'syncSubjects'])->name('api.classes.subjects.sync');
            Route::post('classes/{class}/students', [ClassApiController::class, 'enroll'])->name('api.classes.enroll');
            Route::delete('classes/{class}/students/{student}', [ClassApiController::class, 'unenroll'])->name('api.classes.unenroll');

            // ---------- Sections ----------
            Route::post('classes/{class}/sections', [SectionApiController::class, 'store'])->name('api.classes.sections.store');
            Route::match(['put', 'patch'], 'sections/{section}', [SectionApiController::class, 'update'])->name('api.sections.update');
            Route::delete('sections/{section}', [SectionApiController::class, 'destroy'])->name('api.sections.destroy');

            // ---------- Subjects ----------
            Route::post('subjects', [SubjectApiController::class, 'store'])->name('api.subjects.store');
            Route::match(['put', 'patch'], 'subjects/{subject}', [SubjectApiController::class, 'update'])->name('api.subjects.update');
            Route::delete('subjects/{subject}', [SubjectApiController::class, 'destroy'])->name('api.subjects.destroy');

            // ---------- Teachers ----------
            Route::post('teachers', [TeacherApiController::class, 'store'])->name('api.teachers.store');
            Route::match(['put', 'patch'], 'teachers/{teacher}', [TeacherApiController::class, 'update'])->name('api.teachers.update');
            Route::delete('teachers/{teacher}', [TeacherApiController::class, 'destroy'])->name('api.teachers.destroy');
            Route::post('teachers/{teacher}/subjects', [TeacherApiController::class, 'assignSubject'])->name('api.teachers.subjects.assign');
            Route::delete('teachers/{teacher}/subjects/{subject}', [TeacherApiController::class, 'unassignSubject'])->name('api.teachers.subjects.unassign');

            // ---------- Timetable ----------
            Route::post('timetables', [TimetableApiController::class, 'store'])->name('api.timetables.store');
            Route::match(['put', 'patch'], 'timetables/{timetable}', [TimetableApiController::class, 'update'])->name('api.timetables.update');
            Route::delete('timetables/{timetable}', [TimetableApiController::class, 'destroy'])->name('api.timetables.destroy');

            // ---------- Exams ----------
            Route::post('exams', [ExamApiController::class, 'store'])->name('api.exams.store');
            Route::match(['put', 'patch'], 'exams/{exam}', [ExamApiController::class, 'update'])->name('api.exams.update');
            Route::delete('exams/{exam}', [ExamApiController::class, 'destroy'])->name('api.exams.destroy');
            Route::put('exams/{exam}/subjects', [ExamApiController::class, 'syncSubjects'])->name('api.exams.subjects.sync');
            Route::post('exams/{exam}/publish', [ExamApiController::class, 'publish'])->name('api.exams.publish');
        });
    });
});
