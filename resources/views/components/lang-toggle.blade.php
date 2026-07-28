{{-- Bilingual English/বাংলা(/Both) toggle. Expects an Alpine `lang` variable in
     the surrounding scope (x-data="{ lang: 'both' }"). Shared by the Prayer &
     Janazah guides (3-state) and the public pages (:both="false" → 2-state). --}}
@props(['both' => true])
<div {{ $attributes->merge(['class' => 'inline-flex rounded-lg border border-gray-200 bg-white p-0.5 text-sm']) }}>
    <template x-for="opt in [{ v: 'en', t: 'English' }, { v: 'bn', t: 'বাংলা' }@if($both), { v: 'both', t: 'Both' }@endif]" :key="opt.v">
        <button type="button" @click="lang = opt.v"
                class="rounded-md px-3 py-1.5 font-medium transition"
                :class="lang === opt.v ? 'bg-emerald-600 text-white' : 'text-gray-600 hover:bg-gray-100'"
                x-text="opt.t"></button>
    </template>
</div>
