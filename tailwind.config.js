import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    // These classes are assembled in Blade from a variant name (e.g. 'badge-' + tone), so
    // Tailwind cannot see them in the templates and would remove them from the build.
    safelist: ['badge-neutral', 'badge-brand', 'badge-verified', 'badge-pending', 'btn-primary', 'btn-secondary', 'btn-ghost', 'btn-danger', 'btn-sm', 'opp-tone-0', 'opp-tone-1', 'opp-tone-2', 'opp-tone-3'],

    // Hover styles apply only where a real pointer exists, so taps never leave a stuck hover.
    future: { hoverOnlyWhenSupported: true },

    theme: {
        extend: {
            transitionTimingFunction: {
                'out-strong': 'cubic-bezier(0.23, 1, 0.32, 1)',
                'in-out-strong': 'cubic-bezier(0.77, 0, 0.175, 1)',
            },
            // Design tokens. Pink is the client's brand: use it for actions and key state only.
            colors: {
                brand: {
                    50: '#fff1f5', 100: '#ffe0ea', 200: '#ffc2d4', 300: '#ff94b2', 400: '#fb5a88',
                    500: '#e9205c', 600: '#c8134b', 700: '#a50f3f', 800: '#850f37', 900: '#5c0a26',
                },
                ink: {
                    50: '#f2f4fa', 100: '#e4e8f3', 200: '#c9d0e4', 300: '#9aa6c8', 400: '#6c7aa6',
                    500: '#4d5b87', 600: '#3a4670', 700: '#2c3659', 800: '#1f2a5c', 900: '#161d45', 950: '#0d1233',
                },
                paper: { DEFAULT: '#f4f6fb', raised: '#ffffff', sunk: '#e8ecf5' },
                verified: { DEFAULT: '#0f7a4e', soft: '#dff3e9' },
                pending: { DEFAULT: '#8a5a00', soft: '#fbefd0' },
            },
            fontFamily: {
                sans: ['"IBM Plex Sans"', '"IBM Plex Sans Arabic"', ...defaultTheme.fontFamily.sans],
                display: ['"IBM Plex Sans Condensed"', '"IBM Plex Sans Arabic"', ...defaultTheme.fontFamily.sans],
            },
            borderRadius: { control: '6px', panel: '14px' },
            boxShadow: {
                // Hard offset instead of a soft grey blur: reads as a printed card lifting off the page.
                stamp: '0 18px 40px -16px rgba(22,29,69,.5), 0 0 0 1px rgba(22,29,69,.08)',
                'stamp-brand': '0 10px 28px -8px rgba(233,32,92,.75), 0 0 0 1px rgba(233,32,92,.35)',
            },
            fontSize: {
                // Type scale (size / line-height / tracking)
                'display-xl': ['3.5rem', { lineHeight: '1.02', letterSpacing: '-0.02em', fontWeight: '700' }],
                'display-lg': ['2.5rem', { lineHeight: '1.08', letterSpacing: '-0.015em', fontWeight: '700' }],
                'display-md': ['1.75rem', { lineHeight: '1.15', letterSpacing: '-0.01em', fontWeight: '600' }],
                'display-sm': ['1.25rem', { lineHeight: '1.25', fontWeight: '600' }],
            },
            maxWidth: { page: '76rem', prose: '62ch' },
        },
    },

    plugins: [forms],
};
