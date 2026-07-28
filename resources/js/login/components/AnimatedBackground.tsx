import { IslamicPattern } from './IslamicPattern';
import { CrescentMoon } from './CrescentMoon';
import { Lantern } from './Lantern';

/** Deterministic star field (position / size / twinkle delay as Tailwind classes). */
const STARS: ReadonlyArray<{ pos: string; size: string; delay: string }> = [
    { pos: 'left-[6%] top-[12%]', size: 'h-1 w-1', delay: '[animation-delay:0s]' },
    { pos: 'left-[14%] top-[28%]', size: 'h-0.5 w-0.5', delay: '[animation-delay:1.4s]' },
    { pos: 'left-[22%] top-[8%]', size: 'h-1 w-1', delay: '[animation-delay:2.8s]' },
    { pos: 'left-[31%] top-[19%]', size: 'h-0.5 w-0.5', delay: '[animation-delay:0.9s]' },
    { pos: 'left-[44%] top-[6%]', size: 'h-1 w-1', delay: '[animation-delay:2.1s]' },
    { pos: 'left-[52%] top-[15%]', size: 'h-0.5 w-0.5', delay: '[animation-delay:3.4s]' },
    { pos: 'left-[63%] top-[9%]', size: 'h-1 w-1', delay: '[animation-delay:1.1s]' },
    { pos: 'left-[71%] top-[22%]', size: 'h-0.5 w-0.5', delay: '[animation-delay:0.4s]' },
    { pos: 'left-[83%] top-[15%]', size: 'h-1 w-1', delay: '[animation-delay:2.5s]' },
    { pos: 'left-[91%] top-[30%]', size: 'h-0.5 w-0.5', delay: '[animation-delay:1.8s]' },
    { pos: 'left-[9%] top-[45%]', size: 'h-0.5 w-0.5', delay: '[animation-delay:3.1s]' },
    { pos: 'left-[88%] top-[48%]', size: 'h-1 w-1', delay: '[animation-delay:0.7s]' },
    { pos: 'left-[27%] top-[38%]', size: 'h-0.5 w-0.5', delay: '[animation-delay:2.2s]' },
    { pos: 'left-[76%] top-[36%]', size: 'h-0.5 w-0.5', delay: '[animation-delay:1.6s]' },
    { pos: 'left-[38%] top-[27%]', size: 'h-0.5 w-0.5', delay: '[animation-delay:3.8s]' },
    { pos: 'left-[58%] top-[33%]', size: 'h-1 w-1', delay: '[animation-delay:0.2s]' },
];

/** Rising ember particles, staggered across the width. */
const PARTICLES: ReadonlyArray<{ pos: string; delay: string }> = [
    { pos: 'left-[12%]', delay: '[animation-delay:0s]' },
    { pos: 'left-[25%]', delay: '[animation-delay:3s]' },
    { pos: 'left-[38%]', delay: '[animation-delay:6s]' },
    { pos: 'left-[55%]', delay: '[animation-delay:1.5s]' },
    { pos: 'left-[68%]', delay: '[animation-delay:8s]' },
    { pos: 'left-[81%]', delay: '[animation-delay:4.5s]' },
    { pos: 'left-[92%]', delay: '[animation-delay:10s]' },
];

/**
 * Layered ambient scene: gradient mesh → geometric pattern → sky (moon, stars,
 * lanterns) → mosque silhouette → floating particles. Everything is aria-hidden
 * and pointer-transparent.
 */
export function AnimatedBackground() {
    return (
        <div aria-hidden="true" className="pointer-events-none absolute inset-0 overflow-hidden">
            {/* Gradient mesh lighting */}
            <div className="absolute inset-0 bg-gradient-to-b from-night-950 via-night-900 to-night-800" />
            <div className="absolute -left-32 -top-32 h-[34rem] w-[34rem] rounded-full bg-emerald-500/15 blur-3xl animate-glow-pulse" />
            <div className="absolute -right-24 top-1/4 h-[28rem] w-[28rem] rounded-full bg-gold/10 blur-3xl animate-glow-pulse [animation-delay:2s]" />
            <div className="absolute bottom-0 left-1/3 h-[24rem] w-[40rem] rounded-full bg-teal-500/10 blur-3xl" />

            <IslamicPattern />

            {/* Sky */}
            <CrescentMoon />
            {STARS.map((star, i) => (
                <span key={i} className={`absolute ${star.pos} ${star.size} ${star.delay} rounded-full bg-white animate-twinkle`} />
            ))}
            <Lantern position="left-[7%] top-[14%]" />
            <Lantern position="right-[6%] top-[42%]" delayClass="[animation-delay:2.5s]" scaleClass="scale-75" />
            <Lantern position="left-[16%] bottom-[24%]" delayClass="[animation-delay:4s]" scaleClass="scale-90 hidden md:block" />

            {/* Mosque silhouette */}
            <svg
                viewBox="0 0 1440 320"
                preserveAspectRatio="xMidYMax slice"
                className="absolute bottom-0 left-0 w-full text-night-950 opacity-70"
            >
                <path
                    fill="currentColor"
                    d="M0 320V240h60v-24h12v24h48v-90c0-30 24-42 30-66 6 24 30 36 30 66v90h48v-24h12v24h80v-60h40 l4-26 8-14 8 14 4 26h40v60h100v-140c0-52 42-74 52-116 10 42 52 64 52 116v140h100v-60h40l4-26 8-14 8 14 4 26h40v60h80v-24h12v24h48v-90c0-30 24-42 30-66 6 24 30 36 30 66v90h48v-24h12v24h60v80z"
                />
            </svg>

            {/* Floating particles */}
            {PARTICLES.map((p, i) => (
                <span key={i} className={`absolute bottom-16 ${p.pos} ${p.delay} h-1 w-1 rounded-full bg-gold-soft/70 blur-[1px] animate-drift-up`} />
            ))}
        </div>
    );
}
