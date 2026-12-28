import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/*
 * Renkler resources/css/app.css içindeki değişkenlerden gelir; açık/koyu tema orada değişir.
 * Sayfalar bildik sınıfları (bg-white, text-slate-700...) kullanmaya devam eder.
 */
const v = (name) => `rgb(var(--${name}) / <alpha-value>)`;
const steps = [50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950];
const scale = (prefix, over = {}) => Object.fromEntries(steps.map((s) => [s, over[s] ?? v(`${prefix}-${s}`)]));

const tones = ['royal', 'crimson', 'mint', 'gold', 'aqua', 'iris'];
const family = Object.fromEntries(tones.map((t) => [t, t]));
const alias = {
    indigo: family.royal, blue: family.royal,
    rose: family.crimson, red: family.crimson, pink: family.crimson,
    emerald: family.mint, green: family.mint,
    amber: family.gold, orange: family.gold, yellow: family.gold,
    sky: family.aqua, cyan: family.aqua, teal: family.aqua,
    purple: family.iris, violet: family.iris, fuchsia: family.iris,
};
const toned = (kind) => Object.fromEntries(Object.entries(alias).map(([k, t]) => [k, scale(`${kind}-${t}`)]));
const neutral = (kind) => ({ slate: scale(`${kind}-n`), gray: scale(`${kind}-n`), zinc: scale(`${kind}-n`) });

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: ['selector', '[data-theme="dark"]'],
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        './app/**/*.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['-apple-system', 'Inter', ...defaultTheme.fontFamily.sans],
            },
            fontWeight: { semibold: '600', bold: '600', extrabold: '700', black: '700' },
            letterSpacing: { tighter: '-0.02em', tight: '-0.015em', wide: '0', wider: '0', widest: '0' },
            borderRadius: { xl: '10px', '2xl': '12px', '3xl': '18px' },
            boxShadow: {
                sm: '0 1px 2px rgb(7 25 54 / 0.05)',
                md: '0 2px 8px -2px rgb(7 25 54 / 0.1)',
                lg: '0 6px 18px -8px rgb(7 25 54 / 0.18)',
                xl: '0 12px 32px -14px rgb(7 25 54 / 0.22)',
                '2xl': '0 24px 60px -20px rgb(7 25 54 / 0.35)',
                inner: 'none',
            },
            boxShadowColor: { ...toned('bg'), ...neutral('bg') },
            backgroundColor: { white: v('surface'), ...toned('bg'), ...neutral('bg') },
            gradientColorStops: { white: v('surface'), ...toned('bg'), ...neutral('bg') },
            textColor: { ...toned('tx'), ...neutral('tx') },
            placeholderColor: neutral('tx'),
            borderColor: { white: v('line-white'), ...toned('ln'), ...neutral('ln') },
            divideColor: neutral('ln'),
            ringColor: { ...toned('ln'), ...neutral('ln') },
            ringOffsetColor: { white: v('surface') },
        },
    },

    plugins: [forms],
};
