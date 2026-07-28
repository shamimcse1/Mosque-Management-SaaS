{{-- Bilingual inline text: shows `bn` unless the surrounding Alpine `lang` is
     'en'-ish. The English span is x-cloak'd so বাংলা (the default) renders
     before Alpine boots. --}}
@props(['en', 'bn'])
<span x-cloak x-show="lang !== 'bn'" {{ $attributes }}>{{ $en }}</span><span x-show="lang === 'bn'" {{ $attributes }}>{{ $bn }}</span>
