import { useState, type ButtonHTMLAttributes, type PointerEvent } from 'react';
import { AnimatePresence, motion } from 'framer-motion';
import { Loader2 } from 'lucide-react';

interface ButtonProps extends ButtonHTMLAttributes<HTMLButtonElement> {
    loading?: boolean;
}

interface Ripple {
    id: number;
    x: number;
    y: number;
}

let rippleId = 0;

/**
 * Primary emerald-gradient button with a gold shimmer on hover, a pointer
 * ripple, scale feedback and a loading spinner.
 */
export function Button({ loading = false, children, disabled, className = '', ...props }: ButtonProps) {
    const [ripples, setRipples] = useState<Ripple[]>([]);

    const spawnRipple = (event: PointerEvent<HTMLButtonElement>) => {
        const rect = event.currentTarget.getBoundingClientRect();
        setRipples(prev => [...prev, { id: ++rippleId, x: event.clientX - rect.left, y: event.clientY - rect.top }]);
    };

    return (
        <motion.button
            whileHover={{ scale: 1.015 }}
            whileTap={{ scale: 0.97 }}
            transition={{ type: 'spring', stiffness: 420, damping: 22 }}
            onPointerDown={spawnRipple}
            disabled={disabled || loading}
            aria-busy={loading}
            className={`group relative w-full overflow-hidden rounded-xl bg-gradient-to-r from-emerald-500 to-emerald-600 py-3 text-sm font-semibold text-white
                shadow-lg shadow-emerald-950/50 transition-shadow duration-300
                hover:shadow-[0_0_28px_-4px_rgba(212,175,55,0.45)]
                focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/70 focus-visible:ring-offset-2 focus-visible:ring-offset-night-900
                disabled:cursor-not-allowed disabled:opacity-70 ${className}`}
            {...props}
        >
            {/* Gold shimmer sweep on hover */}
            <span
                aria-hidden="true"
                className="pointer-events-none absolute inset-0 bg-gradient-to-r from-transparent via-gold-soft/25 to-transparent bg-[length:200%_100%] opacity-0 transition-opacity duration-300 group-hover:opacity-100 group-hover:animate-shimmer"
            />

            {/* Pointer ripples */}
            <AnimatePresence>
                {ripples.map(ripple => (
                    <motion.span
                        key={ripple.id}
                        aria-hidden="true"
                        initial={{ scale: 0, opacity: 0.35, x: ripple.x, y: ripple.y }}
                        animate={{ scale: 5, opacity: 0 }}
                        exit={{ opacity: 0 }}
                        transition={{ duration: 0.65, ease: 'easeOut' }}
                        onAnimationComplete={() => setRipples(prev => prev.filter(r => r.id !== ripple.id))}
                        className="pointer-events-none absolute -left-10 -top-10 h-20 w-20 rounded-full bg-white"
                    />
                ))}
            </AnimatePresence>

            <span className="relative flex items-center justify-center gap-2">
                {loading && <Loader2 aria-hidden="true" className="h-4 w-4 animate-spin" />}
                {children}
            </span>
        </motion.button>
    );
}
