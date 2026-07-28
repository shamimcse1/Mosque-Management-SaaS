<?php

namespace App\Modules\Education\Http\Api;

use App\Http\Controllers\Api\ApiController;
use App\Models\User;
use App\Modules\Announcement\Models\Announcement;
use App\Modules\Education\Models\ClassNotice;
use App\Modules\Education\Models\DeviceToken;
use App\Modules\Education\Models\Message;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CommunicationController extends ApiController
{
    /**
     * GET /contacts — staff a member can message (admins, imam, teachers,
     * accountant). Members don't get each other's details; staff can also
     * reply to anyone who messaged them via the inbox.
     */
    public function contacts(Request $request): JsonResponse
    {
        $staffRoles = ['Mosque Admin', 'Imam', 'Accountant', 'Staff', 'Teacher'];

        $contacts = User::where('tenant_id', app('tenant.context')->id())
            ->where('id', '!=', $request->user()->id)
            ->get()
            ->filter(fn ($u) => $u->getRoleNames()->intersect($staffRoles)->isNotEmpty())
            ->map(fn ($u) => ['id' => $u->id, 'name' => $u->name, 'roles' => $u->getRoleNames()])
            ->values();

        return $this->respondOk($contacts, 'Contacts retrieved.');
    }

    /** GET /announcements — mosque-wide published announcements. */
    public function announcements(Request $request): JsonResponse
    {
        $items = Announcement::published()->limit(50)->get()->map(fn ($a) => [
            'id'           => $a->id,
            'title'        => $a->title,
            'body'         => $a->body,
            'type'         => $a->type,
            'published_at' => optional($a->published_at)->toIso8601String(),
        ]);

        return $this->respondOk($items, 'Announcements retrieved.');
    }

    /** POST /announcements — create + publish (announcements.manage). */
    public function storeAnnouncement(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body'  => ['required', 'string'],
            'type'  => ['nullable', Rule::in(Announcement::TYPES)],
        ]);

        $announcement = Announcement::create($data + [
            'is_published' => true,
            'published_at' => now(),
        ]);

        return $this->respondCreated([
            'id' => $announcement->id, 'title' => $announcement->title,
        ], 'Announcement published.');
    }

    /** GET /class-notices?class_id= — notices for a class. */
    public function classNotices(Request $request): JsonResponse
    {
        $notices = ClassNotice::query()
            ->when($request->input('class_id'), fn ($q, $id) => $q->where('education_class_id', $id))
            ->latest('published_at')
            ->limit(50)
            ->get()
            ->map(fn ($n) => [
                'id'                 => $n->id,
                'education_class_id' => $n->education_class_id,
                'title'              => $n->title,
                'body'               => $n->body,
                'published_at'       => optional($n->published_at)->toIso8601String(),
            ]);

        return $this->respondOk($notices, 'Class notices retrieved.');
    }

    /** POST /class-notices — teacher/admin posts a class notice (education.teach). */
    public function storeClassNotice(Request $request): JsonResponse
    {
        $tenantId = app('tenant.context')->id();
        $data = $request->validate([
            'education_class_id' => ['required', Rule::exists('education_classes', 'id')->where('tenant_id', $tenantId)],
            'teacher_id'         => ['nullable', Rule::exists('teachers', 'id')->where('tenant_id', $tenantId)],
            'title'              => ['required', 'string', 'max:255'],
            'body'               => ['required', 'string'],
        ]);

        $notice = ClassNotice::create($data + [
            'posted_by'    => $request->user()?->id,
            'published_at' => now(),
        ]);

        return $this->respondCreated(['id' => $notice->id, 'title' => $notice->title], 'Class notice posted.');
    }

    /** POST /me/devices — register a push-notification token. */
    public function registerDevice(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token'    => ['required', 'string', 'max:512'],
            'platform' => ['nullable', Rule::in(['ios', 'android'])],
        ]);

        $device = DeviceToken::updateOrCreate(
            ['token' => $data['token']],
            ['user_id' => $request->user()->id, 'platform' => $data['platform'] ?? null]
        );

        return $this->respondOk(['id' => $device->id], 'Device registered for notifications.');
    }

    /** GET /messages — the current user's inbox. */
    public function inbox(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $messages = Message::where('recipient_id', $userId)
            ->with('sender:id,name')
            ->latest()
            ->limit(100)
            ->get()
            ->map(fn ($m) => [
                'id'        => $m->id,
                'from'      => ['id' => $m->sender_id, 'name' => $m->sender?->name],
                'body'      => $m->body,
                'read'      => $m->read_at !== null,
                'sent_at'   => optional($m->created_at)->toIso8601String(),
            ]);

        return $this->respondOk([
            'unread'   => Message::where('recipient_id', $userId)->whereNull('read_at')->count(),
            'messages' => $messages,
        ], 'Inbox retrieved.');
    }

    /** POST /messages — send a direct message to another user in the mosque. */
    public function sendMessage(Request $request): JsonResponse
    {
        $tenantId = app('tenant.context')->id();
        $data = $request->validate([
            'recipient_id' => ['required', Rule::exists('users', 'id')->where('tenant_id', $tenantId)],
            'body'         => ['required', 'string', 'max:5000'],
        ]);

        $message = Message::create([
            'sender_id'    => $request->user()->id,
            'recipient_id' => $data['recipient_id'],
            'body'         => $data['body'],
        ]);

        return $this->respondCreated(['id' => $message->id], 'Message sent.');
    }

    /** POST /messages/{message}/read — recipient marks a message read. */
    public function markRead(Request $request, Message $message): JsonResponse
    {
        abort_unless($message->recipient_id === $request->user()->id, 403);

        $message->update(['read_at' => now()]);

        return $this->respondNoContent('Message marked read.');
    }
}
