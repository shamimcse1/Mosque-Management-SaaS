<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-900">{{ __('Prayer Guide') }}</h2>
            @feature('website.public')
                <a href="{{ route('public.guide') }}" target="_blank" class="text-sm text-emerald-700 hover:underline">View public page ↗</a>
            @endfeature
        </div>
    </x-slot>

    <style>
        .pf-fill { fill: #059669; }
        .pf-lb { stroke: #059669; stroke-width: 10; stroke-linecap: round; fill: none; }
        .pf-lm { stroke: #059669; stroke-width: 7; stroke-linecap: round; fill: none; }
        .pf-gnd { stroke: #a7f3d0; stroke-width: 3; stroke-linecap: round; }
    </style>

    @php($input = 'mt-1 block w-full rounded-lg border-gray-300 shadow-sm text-sm')

    <div class="px-4 py-6 sm:px-8 sm:py-8 space-y-6">
        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif

        <p class="max-w-2xl text-sm text-gray-500">
            These bilingual steps appear on your public <span class="font-medium">Prayer Guide</span> page. Edit them to fit your mosque, or start from the standard sequence.
        </p>

        @if ($steps->isEmpty())
            <div class="rounded-xl border border-gray-200 bg-white p-8 text-center shadow-sm">
                <p class="text-sm text-gray-500">Your guide is empty — visitors currently see the standard steps.</p>
                <form method="POST" action="{{ route('prayer-guide.load-defaults') }}" class="mt-4">@csrf
                    <button class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Load standard steps to edit</button>
                </form>
            </div>
        @else
            <div class="space-y-4">
                @foreach ($steps as $step)
                    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                        <div class="flex flex-col gap-4 sm:flex-row">
                            <div class="flex h-24 w-24 shrink-0 items-center justify-center self-start rounded-xl bg-emerald-50">
                                @include('public.partials.prayer-figure', ['fig' => $step->figure])
                            </div>
                            <form method="POST" action="{{ route('prayer-guide.update', $step) }}" class="flex-1">
                                @csrf @method('PUT')
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div>
                                        <label class="block text-xs font-medium text-gray-500">Illustration</label>
                                        <select name="figure" class="{{ $input }}">
                                            @foreach ($figures as $key => $label)
                                                <option value="{{ $key }}" @selected($step->figure === $key)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-500">Order</label>
                                        <input type="number" name="sort_order" value="{{ $step->sort_order }}" class="{{ $input }}">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-500">Name (English)</label>
                                        <input name="en_name" value="{{ $step->en_name }}" class="{{ $input }}">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-500">নাম (বাংলা)</label>
                                        <input name="bn_name" value="{{ $step->bn_name }}" class="{{ $input }}">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-500">Description (English)</label>
                                        <textarea name="en_text" rows="2" class="{{ $input }}">{{ $step->en_text }}</textarea>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-500">বর্ণনা (বাংলা)</label>
                                        <textarea name="bn_text" rows="2" class="{{ $input }}">{{ $step->bn_text }}</textarea>
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <button class="rounded-lg bg-gray-900 px-3.5 py-2 text-sm font-medium text-white hover:bg-gray-800">Save</button>
                                </div>
                            </form>
                            <form method="POST" action="{{ route('prayer-guide.destroy', $step) }}" class="self-start" onsubmit="return confirm('Remove this step?')">@csrf @method('DELETE')
                                <button class="text-sm font-medium text-rose-600 hover:text-rose-700">Delete</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- Add a step --}}
        <div class="rounded-xl border border-dashed border-gray-300 bg-white p-5 shadow-sm">
            <h3 class="text-sm font-semibold text-gray-900">Add a step</h3>
            <form method="POST" action="{{ route('prayer-guide.store') }}" class="mt-3">
                @csrf
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-medium text-gray-500">Illustration</label>
                        <select name="figure" class="{{ $input }}">
                            @foreach ($figures as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div></div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500">Name (English)</label>
                        <input name="en_name" value="{{ old('en_name') }}" class="{{ $input }}">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500">নাম (বাংলা)</label>
                        <input name="bn_name" value="{{ old('bn_name') }}" class="{{ $input }}">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500">Description (English)</label>
                        <textarea name="en_text" rows="2" class="{{ $input }}">{{ old('en_text') }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500">বর্ণনা (বাংলা)</label>
                        <textarea name="bn_text" rows="2" class="{{ $input }}">{{ old('bn_text') }}</textarea>
                    </div>
                </div>
                <div class="mt-3">
                    <x-primary-button>Add step</x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
