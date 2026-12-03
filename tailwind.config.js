import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import typography from '@tailwindcss/typography';
const colors = require("tailwindcss/colors")

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './vendor/laravel/jetstream/**/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
        "./node_modules/vue-tailwind-datepicker/**/*.js"
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', 'Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                brand: {
                    DEFAULT: '#087a55',
                    hover: '#056343',
                    soft: '#eaf5ef',
                },
                ink: '#182b28',
                muted: '#637570',
                canvas: '#f5f7f6',
                surface: '#ffffff',
                navy: '#142f29',
                line: '#dfe7e3',
                subtle: '#f0f3f1',
                caution: {
                    DEFAULT: '#8a580c',
                    soft: '#fff5de',
                },
                critical: {
                    DEFAULT: '#b53232',
                    soft: '#fff0ef',
                },
                notice: {
                    DEFAULT: '#2b63a0',
                    soft: '#edf4fc',
                },
                "vtd-primary": colors.sky, // Light mode Datepicker color
                "vtd-secondary": colors.gray, // Dark mode Datepicker color
            },
            borderRadius: {
                '4xl': '20px',
            },
        },
    },

    safelist: ['text-red-400'],

    plugins: [forms, typography, require('flowbite/plugin')],
};
