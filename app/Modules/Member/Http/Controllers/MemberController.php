<?php

namespace App\Modules\Member\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Entitlement\Services\Entitlements;
use App\Modules\Member\Http\Requests\MemberRequest;
use App\Modules\Member\Models\Member;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class MemberController extends Controller
{
    public function __construct(protected Entitlements $entitlements) {}

    public function index(Request $request): View
    {
        // Member::query() is already tenant-scoped by the global scope.
        $members = Member::query()
            ->when($request->string('q')->toString(), fn ($q, $term) =>
                $q->where('name', 'like', "%{$term}%")
                  ->orWhere('phone', 'like', "%{$term}%")
                  ->orWhere('membership_no', 'like', "%{$term}%"))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('members.index', [
            'members' => $members,
            'used'    => Member::count(),
            'limit'   => $this->entitlements->quota('members'),
        ]);
    }

    public function create(): View
    {
        $this->ensureQuota();

        return view('members.create', [
            'member'   => new Member(['status' => Member::STATUS_ACTIVE]),
            'families' => \App\Modules\Member\Models\Family::orderBy('name')->get(),
        ]);
    }

    public function store(MemberRequest $request): RedirectResponse
    {
        $this->ensureQuota();

        // tenant_id is auto-filled by BelongsToTenant.
        Member::create($request->validated());

        return redirect()->route('members.index')
            ->with('status', 'Member added.');
    }

    public function edit(Member $member): View
    {
        return view('members.edit', [
            'member'   => $member,
            'families' => \App\Modules\Member\Models\Family::orderBy('name')->get(),
        ]);
    }

    public function update(MemberRequest $request, Member $member): RedirectResponse
    {
        $member->update($request->validated());

        return redirect()->route('members.index')
            ->with('status', 'Member updated.');
    }

    public function destroy(Member $member): RedirectResponse
    {
        $member->delete();

        return redirect()->route('members.index')
            ->with('status', 'Member removed.');
    }

    /** Printable digital member ID card with a QR code. */
    public function idCard(Member $member): View
    {
        $payload = "MEMBER:{$member->membership_no}|{$member->name}";
        $qr = QrCode::format('svg')->size(150)->margin(0)->generate($payload);

        return view('members.id_card', [
            'member' => $member,
            'tenant' => app('tenant.context')->get(),
            'qr'     => $qr,
        ]);
    }

    public function importForm(): View
    {
        return view('members.import');
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt']]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $header = array_map(fn ($h) => strtolower(trim($h)), fgetcsv($handle) ?: []);
        $created = 0;
        $skipped = 0;

        while (($row = fgetcsv($handle)) !== false) {
            if (! $this->entitlements->withinQuota('members', Member::count())) {
                $skipped++;
                continue;
            }

            $data = array_combine($header, array_pad($row, count($header), null));
            if (empty($data['name'])) {
                $skipped++;
                continue;
            }

            Member::create([
                'name'          => $data['name'],
                'phone'         => $data['phone'] ?? null,
                'email'         => $data['email'] ?? null,
                'membership_no' => $data['membership_no'] ?? $data['member #'] ?? null,
                'status'        => 'active',
            ]);
            $created++;
        }
        fclose($handle);

        return redirect()->route('members.index')
            ->with('status', "Imported {$created} members".($skipped ? ", skipped {$skipped}." : '.'));
    }

    /**
     * Block creation once the plan's member quota is reached.
     */
    protected function ensureQuota(): void
    {
        abort_unless(
            $this->entitlements->withinQuota('members', Member::count()),
            403,
            'You have reached the member limit for your plan. Upgrade to add more.'
        );
    }
}
