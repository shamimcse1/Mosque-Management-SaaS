import { useEffect } from 'react';
import { motion, useMotionValue, useSpring } from 'framer-motion';
import { AnimatedBackground } from './components/AnimatedBackground';
import { LoginCard } from './components/LoginCard';

const container = {
    hidden: { opacity: 0 },
    visible: { opacity: 1, transition: { staggerChildren: 0.07, delayChildren: 0.15 } },
};

/** Premium Islamic-themed sign-in page: ambient scene + glass card, with a soft mouse parallax. */
export default function App() {
    const boot = window.__LOGIN__;

    // Subtle parallax: the whole scene drifts a few px against the pointer.
    const mx = useMotionValue(0);
    const my = useMotionValue(0);
    const px = useSpring(mx, { stiffness: 40, damping: 18 });
    const py = useSpring(my, { stiffness: 40, damping: 18 });

    useEffect(() => {
        const onMove = (event: MouseEvent) => {
            mx.set((event.clientX / window.innerWidth - 0.5) * -14);
            my.set((event.clientY / window.innerHeight - 0.5) * -10);
        };
        window.addEventListener('mousemove', onMove);
        return () => window.removeEventListener('mousemove', onMove);
    }, [mx, my]);

    return (
        <div className="relative grid min-h-screen place-items-center overflow-hidden bg-night-950 px-4 py-10 font-body sm:px-6">
            <motion.div aria-hidden="true" style={{ x: px, y: py }} className="absolute inset-[-24px]">
                <AnimatedBackground />
            </motion.div>

            <motion.main
                variants={container}
                initial="hidden"
                animate="visible"
                className="relative z-10 w-full max-w-md"
                aria-label={`Sign in to ${boot.appName}`}
            >
                <LoginCard boot={boot} />
            </motion.main>
        </div>
    );
}
