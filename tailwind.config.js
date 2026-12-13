import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './app/**/*.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                canvas: '#F3F5F2',
                line: '#E3E8E4',
                ink: { DEFAULT: '#14231C', muted: '#5B6B63', faint: '#687770' },
                brand: { 50: '#EEF6F2', 100: '#D5EBE1', DEFAULT: '#0E4A3A', 700: '#0A3A2D', 900: '#062219' },
                income: { DEFAULT: '#047857', soft: '#E7F6EF', chart: '#059669' },
                expense: { DEFAULT: '#B93434', soft: '#FCEEEE', chart: '#E05A5A' },
                warn: { DEFAULT: '#B45309', soft: '#FDF3E1', chart: '#D97706' },
            },
            boxShadow: {
                card: '0 1px 2px rgba(20, 35, 28, 0.05), 0 1px 3px rgba(20, 35, 28, 0.04)',
            },
        },
    },

    plugins: [forms],
};
