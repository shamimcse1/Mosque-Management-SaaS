{{-- Bilingual "general guide" disclaimer. Expects an Alpine `lang` variable in scope.
     Shared by the Prayer & Janazah guides. --}}
<div {{ $attributes->merge(['class' => 'rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800']) }}>
    <p x-show="lang !== 'bn'">A general guide — please consult your local imam for detailed rulings.</p>
    <p x-show="lang !== 'en'" :class="lang === 'both' ? 'mt-1' : ''" lang="bn">এটি একটি সাধারণ নির্দেশিকা — বিস্তারিত মাসআলার জন্য আপনার স্থানীয় ইমামের সাথে পরামর্শ করুন।</p>
</div>
