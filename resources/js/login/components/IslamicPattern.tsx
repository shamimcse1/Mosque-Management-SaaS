/**
 * Full-bleed, very subtle 8-point-star (khatam) tiling — the classic Islamic
 * geometric motif, kept near-invisible so it reads as texture, not decoration.
 */
export function IslamicPattern() {
    return (
        <svg aria-hidden="true" className="absolute inset-0 h-full w-full opacity-[0.05]">
            <defs>
                <pattern id="khatam" width="96" height="96" patternUnits="userSpaceOnUse">
                    {/* Two overlapping squares (45° apart) form the 8-point star */}
                    <g fill="none" strokeWidth="1">
                        <rect x="28" y="28" width="40" height="40" stroke="#10B981" />
                        <rect x="28" y="28" width="40" height="40" stroke="#D4AF37" transform="rotate(45 48 48)" />
                        <circle cx="48" cy="48" r="7" stroke="#D4AF37" />
                        <circle cx="0" cy="0" r="7" stroke="#10B981" />
                        <circle cx="96" cy="0" r="7" stroke="#10B981" />
                        <circle cx="0" cy="96" r="7" stroke="#10B981" />
                        <circle cx="96" cy="96" r="7" stroke="#10B981" />
                    </g>
                </pattern>
            </defs>
            <rect width="100%" height="100%" fill="url(#khatam)" />
        </svg>
    );
}
