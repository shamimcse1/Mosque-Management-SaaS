/** Gold crescent with a soft halo, floating slowly in the upper sky. */
export function CrescentMoon() {
    return (
        <div aria-hidden="true" className="absolute right-[12%] top-[10%] animate-float [animation-duration:11s]">
            <div className="absolute -inset-8 rounded-full bg-gold/20 blur-2xl animate-glow-pulse" />
            <svg width="72" height="72" viewBox="0 0 72 72" className="relative drop-shadow-[0_0_18px_rgba(212,175,55,0.45)]">
                <defs>
                    <linearGradient id="moon-gold" x1="0" y1="0" x2="1" y2="1">
                        <stop offset="0%" stopColor="#F4D03F" />
                        <stop offset="100%" stopColor="#D4AF37" />
                    </linearGradient>
                    <mask id="crescent">
                        <circle cx="36" cy="36" r="26" fill="white" />
                        <circle cx="46" cy="30" r="24" fill="black" />
                    </mask>
                </defs>
                <circle cx="36" cy="36" r="26" fill="url(#moon-gold)" mask="url(#crescent)" />
            </svg>
        </div>
    );
}
