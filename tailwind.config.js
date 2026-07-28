import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js', // portal.js builds Tailwind classes in JS strings
        './resources/js/**/*.{ts,tsx}', // React login page
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
                display: ['"Plus Jakarta Sans"', 'Inter', ...defaultTheme.fontFamily.sans],
                body: ['Inter', ...defaultTheme.fontFamily.sans],
                arabic: ['Amiri', 'serif'],
            },
            colors: {
                brand: {
                    50: '#ecfdf5', 100: '#d1fae5', 200: '#a7f3d0',
                    500: '#10b981', 600: '#059669', 700: '#047857',
                },
                night: { 950: '#0B1220', 900: '#0F172A', 800: '#111827' },
                gold: { DEFAULT: '#D4AF37', soft: '#F4D03F' },
            },
            keyframes: {
                float: {
                    '0%, 100%': { transform: 'translateY(0)' },
                    '50%': { transform: 'translateY(-14px)' },
                },
                twinkle: {
                    '0%, 100%': { opacity: '0.15' },
                    '50%': { opacity: '0.9' },
                },
                shimmer: {
                    '0%': { backgroundPosition: '-200% 0' },
                    '100%': { backgroundPosition: '200% 0' },
                },
                'glow-pulse': {
                    '0%, 100%': { opacity: '0.55' },
                    '50%': { opacity: '1' },
                },
                'drift-up': {
                    '0%': { transform: 'translateY(0)', opacity: '0' },
                    '10%': { opacity: '0.6' },
                    '90%': { opacity: '0.2' },
                    '100%': { transform: 'translateY(-45vh)', opacity: '0' },
                },
            },
            animation: {
                float: 'float 7s ease-in-out infinite',
                twinkle: 'twinkle 4s ease-in-out infinite',
                shimmer: 'shimmer 2.6s linear infinite',
                'glow-pulse': 'glow-pulse 5s ease-in-out infinite',
                'drift-up': 'drift-up 14s linear infinite',
                'spin-slow': 'spin 9s linear infinite',
            },
        },
    },

    plugins: [forms],
};
