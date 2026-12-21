import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', 'Figtree', ...defaultTheme.fontFamily.sans],
                display: ['Fredoka', '"Plus Jakarta Sans"', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                huhu: {
                    yellow: '#FFD900',
                    'yellow-deep': '#FFC400',
                    coral: '#FF665F',
                    dark: '#171717',
                    muted: '#777777',
                    cream: '#FFFDF8',
                },
            },
            boxShadow: {
                'huhu-card': '0 24px 60px -15px rgba(23, 23, 23, 0.14), 0 8px 24px -8px rgba(23, 23, 23, 0.06)',
                'huhu-soft': '0 14px 36px -10px rgba(23, 23, 23, 0.12)',
                'huhu-btn': '0 10px 24px -6px rgba(23, 23, 23, 0.30)',
            },
        },
    },

    plugins: [forms],
};
