
import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

import './ui';

document.addEventListener('DOMContentLoaded', () => {

    // =====================================
    // SIDEBAR TOGGLE
    // =====================================

    const shell = document.querySelector('.app-shell');

    const sidebarToggle = document.querySelector('[data-sidebar-toggle]');

    sidebarToggle?.addEventListener('click', () => {
        shell?.classList.add('sidebar-open');
    });

    document.querySelectorAll('[data-sidebar-close]').forEach((element) => {
        element.addEventListener('click', () => {
            shell?.classList.remove('sidebar-open');
        });
    });

    // =====================================
    // DARK MODE (works for both landing page and dashboard)
    // =====================================

    // Support both landing page (landingThemeToggle) and dashboard (themeToggle) IDs
    const themeToggle = document.getElementById('themeToggle') || document.getElementById('landingThemeToggle');
    const themeIcon = document.getElementById('themeIcon') || document.getElementById('landingThemeIcon');
    const htmlEl = document.documentElement;

    // Load saved theme
    const savedTheme = localStorage.getItem('salon_theme');

    if (savedTheme === 'dark') {
        htmlEl.classList.add('dark');
    } else {
        htmlEl.classList.remove('dark');
    }

    // Update theme icon
    const updateThemeIcon = () => {
        if (!themeIcon) return;

        const isDark = htmlEl.classList.contains('dark');

        themeIcon.className = isDark
            ? 'bi bi-sun-fill'
            : 'bi bi-moon-stars-fill';
    };

    updateThemeIcon();

    // Toggle theme
    themeToggle?.addEventListener('click', () => {
        htmlEl.classList.toggle('dark');

        const isDark = htmlEl.classList.contains('dark');

        localStorage.setItem(
            'salon_theme',
            isDark ? 'dark' : 'light'
        );

        updateThemeIcon();
    });

});
