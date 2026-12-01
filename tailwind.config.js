import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        // Não incluir storage/framework/views: são as views compiladas (geradas a cada acesso).
        // O Vite passava a vigiar essa pasta e recarregava as páginas abertas no meio dos cliques.
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"DM Sans Variable"', ...defaultTheme.fontFamily.sans],
                display: ['"DM Sans Variable"', ...defaultTheme.fontFamily.sans],
            },
            fontWeight: { bold: '650', extrabold: '725', black: '750' },
            borderRadius: { xl: '0.85rem', '2xl': '1.2rem', '3xl': '1.5rem' },
            colors: {
                // Cor de destaque da empresa (Personalização), via variáveis de <x-brand-style>
                brand: {
                    DEFAULT: 'rgb(var(--brand-rgb) / <alpha-value>)',
                    dark: 'rgb(var(--brand-dark-rgb) / <alpha-value>)',
                    soft: 'rgb(var(--brand-soft-rgb) / <alpha-value>)',
                    light: '#F6F7F8', // papel: fundo das telas
                },
                // Cinzas da identidade: do papel (#F6F7F8) à tinta (#18262F), com leve tom ardósia-esverdeado
                gray: {
                    50: '#F6F7F8',
                    100: '#EAEDF0',
                    200: '#DCE1E4',
                    300: '#B9C1BB',
                    400: '#697680',
                    500: '#5E6972',
                    600: '#4F5C64',
                    700: '#3A4750',
                    800: '#26333C',
                    900: '#18262F',
                },
                black: '#18262F', // tinta
            }
        },
    },

    // O painel não tem tema escuro: sem isto, o Tailwind seguia o tema do sistema e escurecia só partes das telas
    darkMode: 'class',

    plugins: [forms],
};
