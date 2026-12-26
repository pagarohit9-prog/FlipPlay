document.addEventListener('DOMContentLoaded', () => {
    const flash = sessionStorage.getItem('flashMessage');
    if (flash) {
        const errorEl = document.getElementById('form-error');
        if (errorEl) errorEl.textContent = flash;
        sessionStorage.removeItem('flashMessage');
    }
    const loginForm = document.getElementById('login-form');
    const registerForm = document.getElementById('register-form');

    if (loginForm) loginForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = loginForm.querySelector('button[type="submit"]');
        const errorEl = document.getElementById('form-error');
        button.disabled = true; button.textContent = 'Memproses...'; errorEl.textContent = '';
        try {
            const form = new FormData(loginForm);
            // Login memakai fetch manual karena token baru diperoleh setelah login berhasil.
            const response = await fetch(`${API_BASE_URL}/auth/login`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({ email: form.get('email'), password: form.get('password') })
            });
            const result = await response.json();
            if (!response.ok) throw new Error(result.message || 'Login gagal.');
            // AuthController Modul 5 mengembalikan profil pada result.data, bukan result.user.
            const user = result.data || result.user;
            localStorage.setItem('token', result.token);
            localStorage.setItem('userRole', user.role);
            localStorage.setItem('userName', user.name);
            window.location.href = 'index.html';
        } catch (error) {
            errorEl.textContent = error.message || 'Tidak dapat terhubung ke server.';
        } finally {
            button.disabled = false; button.textContent = 'Login';
        }
    });

    if (registerForm) registerForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = registerForm.querySelector('button[type="submit"]');
        const errorEl = document.getElementById('form-error');
        button.disabled = true; button.textContent = 'Mendaftarkan...'; errorEl.textContent = '';
        clearValidationErrors(registerForm);
        const data = Object.fromEntries(new FormData(registerForm).entries());
        try {
            await apiFetch('/auth/register', { method: 'POST', body: JSON.stringify(data) });
            alert('Registrasi berhasil. Silakan login menggunakan akun yang dibuat.');
            window.location.href = 'login.html';
        } catch (error) {
            if (error.status === 422) showValidationErrors(registerForm, error.body?.errors);
            else errorEl.textContent = error.message;
        } finally {
            button.disabled = false; button.textContent = 'Daftar';
        }
    });
});
