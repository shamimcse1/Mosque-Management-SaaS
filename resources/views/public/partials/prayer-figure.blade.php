{{-- Simple posture illustration for the prayer guide. $fig = takbir|qiyam|ruku|qawmah|sujud|jalsa|salam --}}
<svg viewBox="0 0 100 100" class="h-20 w-20" role="img" aria-hidden="true">
    @switch($fig)
        @case('takbir')
            <line class="pf-gnd" x1="18" y1="90" x2="82" y2="90"/><circle class="pf-fill" cx="50" cy="24" r="8"/>
            <line class="pf-lb" x1="50" y1="33" x2="50" y2="62"/><line class="pf-lb" x1="50" y1="62" x2="42" y2="88"/><line class="pf-lb" x1="50" y1="62" x2="58" y2="88"/>
            <line class="pf-lm" x1="50" y1="40" x2="40" y2="29"/><line class="pf-lm" x1="50" y1="40" x2="60" y2="29"/>
            @break
        @case('qiyam')
            <line class="pf-gnd" x1="18" y1="90" x2="82" y2="90"/><circle class="pf-fill" cx="50" cy="24" r="8"/>
            <line class="pf-lb" x1="50" y1="33" x2="50" y2="62"/><line class="pf-lb" x1="50" y1="62" x2="42" y2="88"/><line class="pf-lb" x1="50" y1="62" x2="58" y2="88"/>
            <line class="pf-lm" x1="41" y1="50" x2="59" y2="47"/>
            @break
        @case('ruku')
            <line class="pf-gnd" x1="16" y1="90" x2="84" y2="90"/><circle class="pf-fill" cx="26" cy="46" r="8"/>
            <line class="pf-lb" x1="32" y1="47" x2="64" y2="45"/><line class="pf-lb" x1="64" y1="45" x2="63" y2="88"/>
            <line class="pf-lm" x1="49" y1="46" x2="55" y2="73"/>
            @break
        @case('qawmah')
            <line class="pf-gnd" x1="18" y1="90" x2="82" y2="90"/><circle class="pf-fill" cx="50" cy="24" r="8"/>
            <line class="pf-lb" x1="50" y1="33" x2="50" y2="62"/><line class="pf-lb" x1="50" y1="62" x2="42" y2="88"/><line class="pf-lb" x1="50" y1="62" x2="58" y2="88"/>
            <line class="pf-lm" x1="46" y1="40" x2="43" y2="60"/><line class="pf-lm" x1="54" y1="40" x2="57" y2="60"/>
            @break
        @case('sujud')
            <line class="pf-gnd" x1="14" y1="88" x2="86" y2="88"/><circle class="pf-fill" cx="26" cy="76" r="8"/>
            <line class="pf-lb" x1="32" y1="74" x2="58" y2="50"/><line class="pf-lb" x1="58" y1="50" x2="72" y2="80"/><line class="pf-lb" x1="72" y1="80" x2="82" y2="85"/>
            <line class="pf-lm" x1="36" y1="62" x2="30" y2="77"/>
            @break
        @case('salam')
            <line class="pf-gnd" x1="18" y1="86" x2="82" y2="86"/><circle class="pf-fill" cx="40" cy="34" r="8"/>
            <line class="pf-lb" x1="46" y1="40" x2="48" y2="64"/><line class="pf-lb" x1="48" y1="64" x2="68" y2="72"/><line class="pf-lb" x1="68" y1="72" x2="42" y2="82"/>
            <line class="pf-lm" x1="47" y1="52" x2="60" y2="60"/>
            @break
        @default {{-- jalsa / sitting --}}
            <line class="pf-gnd" x1="18" y1="86" x2="82" y2="86"/><circle class="pf-fill" cx="48" cy="34" r="8"/>
            <line class="pf-lb" x1="48" y1="42" x2="48" y2="64"/><line class="pf-lb" x1="48" y1="64" x2="68" y2="72"/><line class="pf-lb" x1="68" y1="72" x2="42" y2="82"/>
            <line class="pf-lm" x1="48" y1="52" x2="61" y2="63"/>
    @endswitch
</svg>
