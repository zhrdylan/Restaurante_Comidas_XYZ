/**
 * Lógica de Autenticación Frontend - Comidas XYZ
 * Separación estricta de JavaScript puro fuera de archivos PHP.
 */

'use strict';

document.addEventListener('DOMContentLoaded', () => {
    // 1. Alternancia de visibilidad de contraseña (Ojito)
    const btnToggle = document.getElementById('btn-toggle-password');
    const inputPassword = document.getElementById('password');
    const iconEye = document.querySelector('.icon-eye');
    const iconEyeOff = document.querySelector('.icon-eye-off');

    if (btnToggle && inputPassword) {
        btnToggle.addEventListener('click', () => {
            const isPassword = inputPassword.type === 'password';
            inputPassword.type = isPassword ? 'text' : 'password';

            if (iconEye && iconEyeOff) {
                iconEye.style.display = isPassword ? 'none' : 'inline-flex';
                iconEyeOff.style.display = isPassword ? 'inline-flex' : 'none';
            }

            btnToggle.setAttribute('aria-label', isPassword ? 'Ocultar contraseña' : 'Mostrar contraseña');
            btnToggle.setAttribute('title', isPassword ? 'Ocultar contraseña' : 'Mostrar contraseña');
            inputPassword.focus();
        });
    }

    // 2. Selección rápida de usuario
    const inputUsername = document.getElementById('username');
    const demoCards = document.querySelectorAll('.demo-account-card');

    demoCards.forEach(card => {
        card.addEventListener('click', () => {
            const user = card.dataset.username;
            const pass = card.dataset.password;

            if (inputUsername && inputPassword) {
                if (pass !== undefined) {
                    inputPassword.value = pass;
                } else if (inputUsername.value !== user) {
                    inputPassword.value = '';
                }
                inputUsername.value = user;

                inputUsername.classList.add('input-filled-flash');
                inputPassword.classList.add('input-filled-flash');
                setTimeout(() => {
                    inputUsername.classList.remove('input-filled-flash');
                    inputPassword.classList.remove('input-filled-flash');
                }, 500);

                inputPassword.focus();
            }
        });
    });
});
