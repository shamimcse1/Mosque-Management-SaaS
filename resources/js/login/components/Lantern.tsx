interface LanternProps {
    /** Tailwind positioning classes, e.g. "left-[8%] top-[16%]" */
    position: string;
    /** Stagger the float so lanterns don't move in sync. */
    delayClass?: string;
    scaleClass?: string;
}

/** A hanging fanous lantern with a warm pulsing glow. */
export function Lantern({ position, delayClass = '', scaleClass = '' }: LanternProps) {
    return (
        <div aria-hidden="true" className={`absolute ${position} animate-float [animation-duration:8s] ${delayClass} ${scaleClass}`}>
            <div className="absolute left-1/2 top-[46px] h-14 w-14 -translate-x-1/2 rounded-full bg-gold/25 blur-xl animate-glow-pulse" />
            <svg width="44" height="96" viewBox="0 0 44 96" className="relative drop-shadow-[0_0_10px_rgba(212,175,55,0.35)]">
                <defs>
                    <linearGradient id="lantern-body" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stopColor="#D4AF37" stopOpacity="0.9" />
                        <stop offset="100%" stopColor="#8a6d1f" stopOpacity="0.9" />
                    </linearGradient>
                </defs>
                {/* hanging chain */}
                <line x1="22" y1="0" x2="22" y2="18" stroke="#D4AF37" strokeOpacity="0.5" strokeWidth="1.5" strokeDasharray="2 3" />
                {/* crown */}
                <path d="M14 22h16l-3-6H17l-3 6z" fill="url(#lantern-body)" />
                {/* glass body */}
                <path d="M12 24h20l3 22-6 14H15l-6-14 3-22z" fill="#0F172A" stroke="url(#lantern-body)" strokeWidth="1.5" />
                {/* inner flame */}
                <circle cx="22" cy="44" r="7" fill="#F4D03F" className="animate-glow-pulse" opacity="0.85" />
                <circle cx="22" cy="44" r="3" fill="#fff7d6" />
                {/* ribs */}
                <path d="M18 24l-1 34M26 24l1 34" stroke="#D4AF37" strokeOpacity="0.45" strokeWidth="1" />
                {/* finial */}
                <path d="M19 60h6l-3 8-3-8z" fill="url(#lantern-body)" />
            </svg>
        </div>
    );
}
