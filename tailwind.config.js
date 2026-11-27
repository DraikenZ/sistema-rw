import defaultTheme from 'tailwindcss/defaultTheme';

const scale = (n) =>
    Object.fromEntries([50, 100, 200, 300, 400, 500, 600, 700, 800, 900]
        .map((s) => [s, `rgb(var(--${n}-${s}) / <alpha-value>)`]));
const brand = (n) => `rgb(var(--${n}) / <alpha-value>)`;

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './app/Livewire/**/*.php',
    ],
    theme: {
        extend: {
            fontFamily: { sans: ['system-ui', ...defaultTheme.fontFamily.sans] },
            colors: {
                slate: scale('slate'),
                emerald: scale('emerald'),
                blue: scale('blue'),
                red: scale('red'),
                amber: scale('amber'),
                terracotta: scale('terracotta'),
                forest: brand('forest'),
                moss: brand('moss'),
                ivory: brand('ivory'),
                lagoon: brand('lagoon'),
                rock: brand('rock'),
                surface: brand('surface'),
            },
        },
    },
    plugins: [],
};
