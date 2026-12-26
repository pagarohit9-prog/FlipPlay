const API_BASE_URL = (window.FLIPPLAY_CONFIG?.API_BASE_URL || 'http://127.0.0.1:8000/api').replace(/\/$/, '');

function handleExpiredSession() {
    localStorage.removeItem('token');
    localStorage.removeItem('userRole');
    localStorage.removeItem('userName');
    if (!window.location.pathname.endsWith('/login.html') && !window.location.pathname.endsWith('login.html')) {
        sessionStorage.setItem('flashMessage', 'Sesi berakhir atau token tidak valid. Silakan login kembali.');
        window.location.href = 'login.html';
    }
}

async function apiFetch(endpoint, options = {}) {
    const token = localStorage.getItem('token');
    const headers = { Accept: 'application/json', ...options.headers };
    const isFormData = options.body instanceof FormData;
    if (!isFormData && options.body !== undefined && !headers['Content-Type']) {
        headers['Content-Type'] = 'application/json';
    }
    if (token) headers.Authorization = `Bearer ${token}`;

    const response = await fetch(`${API_BASE_URL}${endpoint}`, { ...options, headers });
    if (response.status === 401) {
        handleExpiredSession();
        const error = new Error('Sesi berakhir. Silakan login kembali.');
        error.status = 401;
        throw error;
    }
    if (response.status === 204) return null;

    let result = null;
    try { result = await response.json(); } catch (_) { result = null; }
    if (!response.ok) {
        const error = new Error(result?.message || `Permintaan gagal (${response.status}).`);
        error.status = response.status;
        error.body = result;
        throw error;
    }
    return result;
}

function getResourceData(result) {
    return result && Object.prototype.hasOwnProperty.call(result, 'data') ? result.data : result;
}

function showValidationErrors(form, errors) {
    clearValidationErrors(form);
    Object.entries(errors || {}).forEach(([field, messages]) => {
        const target = form.querySelector(`[data-error="${field}"]`);
        if (target) target.textContent = Array.isArray(messages) ? messages[0] : String(messages);
    });
}
function clearValidationErrors(form) {
    form.querySelectorAll('[data-error]').forEach((el) => { el.textContent = ''; });
}
