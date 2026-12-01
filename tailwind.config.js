import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // HCB design tokens
                hcb: {
                    // Page & text
                    bg:        '#F4F6F8',
                    text:      '#14202B',
                    muted:     '#4B5A68',
                    // Sidebar
                    sidebar:   '#14202B',
                    'sidebar-link':   '#D5DDE5',
                    'sidebar-active': '#0F766E',
                    // Brand / primary
                    primary:   '#0F766E',
                    'primary-dark': '#0a5c56',
                    // Cards
                    card:      '#FFFFFF',
                    border:    '#DDE3E9',
                    // States
                    warning:   '#FEF3C7',
                    'warning-text': '#7C2D12',
                    error:     '#B91C1C',
                    success:   '#065F46',
                    // Chart
                    made:      '#0F766E',
                    delivered: '#F59E0B',
                    // Input border
                    'input-border': '#6B7A89',
                    'secondary-border': '#6B7A89',
                },
            },
            borderRadius: {
                card: '12px',
                input: '8px',
            },
            spacing: {
                sidebar: '220px',
            },
            fontSize: {
                input: ['15px', '1.4'],
            },
            minHeight: {
                input: '44px',
            },
            padding: {
                card: '18px',
            },
        },
    },

    plugins: [forms],
};
