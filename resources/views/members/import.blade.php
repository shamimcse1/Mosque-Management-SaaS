<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-900">{{ __('Import Members') }}</h2>
            <a href="{{ route('members.index') }}" class="text-sm text-gray-600 hover:underline">← Members</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm rounded-2xl p-6 sm:p-8 space-y-5">
                <p class="text-sm text-gray-500">Upload a CSV with a header row. Recognised columns: <code class="rounded bg-gray-100 px-1">name</code>, <code class="rounded bg-gray-100 px-1">phone</code>, <code class="rounded bg-gray-100 px-1">email</code>, <code class="rounded bg-gray-100 px-1">membership_no</code>. Rows beyond your plan's member quota are skipped.</p>

                @error('file')<div class="rounded-lg bg-rose-50 border border-rose-200 text-rose-800 p-3 text-sm">{{ $message }}</div>@enderror

                <form method="POST" action="{{ route('members.import') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <input type="file" name="file" accept=".csv,text/csv" required
                           class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-600 file:px-4 file:py-2 file:text-white hover:file:bg-emerald-700" />
                    <x-primary-button>Import</x-primary-button>
                </form>

                <div class="rounded-lg bg-gray-50 p-3 text-xs text-gray-500">
                    <div class="font-medium text-gray-600 mb-1">Example</div>
                    <pre class="whitespace-pre-wrap">name,phone,email,membership_no
Abdullah Rahman,017100000001,abd@example.com,M-1001
Fatima Begum,017100000002,,M-1002</pre>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
