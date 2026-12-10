/**
 * Utilidades Frontend Globales - Comidas XYZ
 * Separación estricta de JavaScript puro.
 */

'use strict';

document.addEventListener('DOMContentLoaded', () => {
    // 1. Control del Menú Hamburguesa y Sidebar Responsive
    const layout = document.getElementById('admin-layout');
    const btnToggleSidebar = document.getElementById('btn-toggle-sidebar');
    const btnCloseSidebar = document.getElementById('btn-sidebar-close');
    const backdropSidebar = document.getElementById('sidebar-backdrop');

    if (layout && btnToggleSidebar) {
        btnToggleSidebar.addEventListener('click', () => {
            if (window.innerWidth <= 900) {
                layout.classList.toggle('sidebar-mobile-open');
            } else {
                layout.classList.toggle('sidebar-collapsed');
            }
        });
    }

    const cerrarMenuMovil = () => {
        if (layout) {
            layout.classList.remove('sidebar-mobile-open');
        }
    };

    if (btnCloseSidebar) {
        btnCloseSidebar.addEventListener('click', cerrarMenuMovil);
    }

    if (backdropSidebar) {
        backdropSidebar.addEventListener('click', cerrarMenuMovil);
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            cerrarMenuMovil();
        }
    });

    // 2. Cierre suave automático de alertas flash tras 5 segundos
    const alerts = document.querySelectorAll('.alert');
    if (alerts.length > 0) {
        setTimeout(() => {
            alerts.forEach(alert => {
                alert.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                alert.style.opacity = '0';
                alert.style.transform = 'translateY(-6px)';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
    }
});
