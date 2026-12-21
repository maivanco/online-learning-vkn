import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import typography from '@tailwindcss/typography';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.tsx',
    ],

    theme: {
        container: {
            center: true,
            padding: '2rem',
        },
        extend: {
            fontFamily: {
                sans: [
                    ['"Google Sans Flex"', ...defaultTheme.fontFamily.sans],
                    {
                        fontVariationSettings: '"slnt" 0, "wdth" 100, "ROND" 0',
                    },
                ],
            },
        },
    },

    plugins: [forms, typography],
};
