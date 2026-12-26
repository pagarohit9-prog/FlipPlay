function updateNavigation() {
    const role = localStorage.getItem('userRole');
    const loggedIn = Boolean(localStorage.getItem('token'));
    const creatorMenu = document.getElementById('creator-menu');
    const loginMenu = document.getElementById('login-menu');
    const registerMenu = document.getElementById('register-menu');
    const logoutButton = document.getElementById('logout-button');
    if (creatorMenu) creatorMenu.classList.toggle('hidden', !(role === 'creator'));
    if (loginMenu) loginMenu.classList.toggle('hidden', loggedIn);
    if (registerMenu) registerMenu.classList.toggle('hidden', loggedIn);
    if (logoutButton) logoutButton.classList.toggle('hidden', !loggedIn);
}
async function logout() {
    try {
        if (localStorage.getItem('token')) await apiFetch('/auth/logout', { method: 'POST' });
    } catch (error) {
        console.warn('Logout API:', error.message);
    } finally {
        localStorage.removeItem('token');
        localStorage.removeItem('userRole');
        localStorage.removeItem('userName');
        window.location.href = 'login.html';
    }
}
document.addEventListener('DOMContentLoaded', () => {
    updateNavigation();
    const button = document.getElementById('logout-button');
    if (button) button.addEventListener('click', logout);
});
