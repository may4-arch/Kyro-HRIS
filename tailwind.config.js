import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                primary: {
                    DEFAULT: '#0B5ED7',
                    hover: '#094DB3',
                    soft: '#EFF6FF',
                    500: '#0B5ED7',
                    600: '#0B5ED7',
                },
                canvas: '#F4F6F9',
            },
            // Design.md: sharp corporate corners (max 6px)
            borderRadius: {
                md: '4px',
                lg: '4px',
                xl: '6px',
                '2xl': '6px',
            },
        },
    },

    plugins: [forms],
};
