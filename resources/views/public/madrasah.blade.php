@extends('public.layout')

@section('title', 'Madrasah')

@section('content')
    <section class="bg-white rounded-xl shadow-sm p-6 mb-6">
        <h1 class="text-2xl font-bold text-emerald-800">Madrasah &amp; Classes</h1>
        <p class="mt-1 text-sm text-gray-500">Islamic education at {{ $tenant?->name }}.</p>

        @if ($classes->isNotEmpty())
            <dl class="mt-5 grid grid-cols-3 gap-3 text-center">
                <div class="rounded-lg bg-emerald-50 px-3 py-4">
                    <dt class="text-xs font-medium uppercase tracking-wide text-emerald-700">Classes</dt>
                    <dd class="mt-1 text-2xl font-bold text-emerald-800">{{ $classes->count() }}</dd>
                </div>
                <div class="rounded-lg bg-emerald-50 px-3 py-4">
                    <dt class="text-xs font-medium uppercase tracking-wide text-emerald-700">Teachers</dt>
                    <dd class="mt-1 text-2xl font-bold text-emerald-800">{{ $teacherCount }}</dd>
                </div>
                <div class="rounded-lg bg-emerald-50 px-3 py-4">
                    <dt class="text-xs font-medium uppercase tracking-wide text-emerald-700">Students</dt>
                    <dd class="mt-1 text-2xl font-bold text-emerald-800">{{ $studentTotal }}</dd>
                </div>
            </dl>
        @endif
    </section>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        @forelse ($classes as $class)
            <div class="bg-white rounded-xl shadow-sm p-6">
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <h2 class="font-semibold text-gray-900">{{ $class->name }}</h2>
                        @if ($class->teacher)
                            <div class="mt-1 text-sm text-gray-600">
                                <span class="text-gray-500">Teacher:</span> {{ $class->teacher->name }}
                                @if ($class->teacher->specialization)
                                    <span class="text-gray-400">· {{ $class->teacher->specialization }}</span>
                                @endif
                            </div>
                        @endif
                    </div>
                    @if ($class->monthly_fee > 0)
                        <span class="shrink-0 rounded-full bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700">
                            {{ $tenant?->currency }} {{ number_format((float) $class->monthly_fee, 0) }}/mo
                        </span>
                    @else
                        <span class="shrink-0 rounded-full bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700">Free</span>
                    @endif
                </div>

                <dl class="mt-4 flex flex-wrap gap-x-6 gap-y-2 text-sm border-t border-gray-100 pt-4">
                    @if ($class->schedule)
                        <div>
                            <dt class="text-xs uppercase tracking-wide text-gray-400">Schedule</dt>
                            <dd class="mt-0.5 text-gray-700">{{ $class->schedule }}</dd>
                        </div>
                    @endif
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-gray-400">Enrolled</dt>
                        <dd class="mt-0.5 text-gray-700">
                            {{ $class->students_count }} {{ $class->students_count === 1 ? 'student' : 'students' }}
                        </dd>
                    </div>
                </dl>
            </div>
        @empty
            <div class="lg:col-span-2 bg-white rounded-xl shadow-sm p-10 text-center text-gray-400">No classes are open for enrolment right now.</div>
        @endforelse
    </div>

    @if ($profile && ($profile->phone || $profile->email))
        <div class="mt-6 bg-emerald-50 rounded-xl p-5 text-sm text-emerald-900">
            <span class="font-semibold">Interested in enrolling?</span>
            Contact us
            @if ($profile->phone) at <span class="font-medium">{{ $profile->phone }}</span>@endif
            @if ($profile->email) · <span class="font-medium">{{ $profile->email }}</span>@endif.
        </div>
    @endif
@endsection
