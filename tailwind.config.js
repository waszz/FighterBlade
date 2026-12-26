import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

// Los emojis salen con los íconos del juego (ver IconosJuego en resources/css/app.css): va primera en todas las tipografías
const conIconos = (fuentes) => ['IconosJuego', ...fuentes];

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
                sans: conIconos(defaultTheme.fontFamily.sans),
                mono: conIconos(defaultTheme.fontFamily.mono),
            },
        },
    },
    plugins: [
        forms,
        function({ addUtilities }) {
            const newUtilities = {
                '.flip-horizontal': {
                    transform: 'scaleX(-1)',
                },
            }
            addUtilities(newUtilities, ['responsive', 'hover'])
        }
    ],
};