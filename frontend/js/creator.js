let editingMediaId = null;
function requireCreator() {
    const token = localStorage.getItem('token');
    const role = localStorage.getItem('userRole');
    if (!token || role !== 'creator') {
        sessionStorage.setItem('flashMessage', !token ? 'Silakan login sebagai creator untuk membuka Creator Studio.' : 'Akses ditolak. Halaman ini hanya untuk creator.');
        window.location.href = 'login.html';
        return false;
    }
    return true;
}
function renderCreatorItem(media) {
    const item = document.createElement('article'); item.className = 'creator-item';
    if (media.thumbnail_url) {
        const img = document.createElement('img'); img.src = media.thumbnail_url; img.alt = `Cover ${media.title}`; img.onerror = () => img.remove(); item.appendChild(img);
    }
    const info = document.createElement('div'); info.className = 'item-info';
    const title = document.createElement('h3'); title.textContent = media.title;
    const meta = document.createElement('p'); meta.textContent = `${media.type} • ${media.genre}${media.release_year ? ` • ${media.release_year}` : ''}`;
    info.append(title, meta);
    const actions = document.createElement('div'); actions.className = 'actions';
    const edit = document.createElement('button'); edit.className = 'button button-outline'; edit.textContent = 'Edit'; edit.type = 'button';
    edit.addEventListener('click', () => fillEditForm(media));
    const remove = document.createElement('button'); remove.className = 'button'; remove.textContent = 'Hapus'; remove.type = 'button';
    remove.addEventListener('click', () => deleteMedia(media.id));
    actions.append(edit, remove); item.append(info, actions); return item;
}
async function loadCreatorMedia() {
    const status = document.getElementById('creator-status');
    const list = document.getElementById('creator-list');
    status.textContent = 'Memuat konten...'; list.replaceChildren();
    try {
        const result = await apiFetch('/creator/media');
        const items = getResourceData(result) || [];
        status.textContent = items.length ? '' : 'Belum ada konten. Tambahkan konten pertama.';
        items.forEach((media) => list.appendChild(renderCreatorItem(media)));
    } catch (error) {
        if (error.status === 403) status.textContent = 'Akses ditolak. Akun ini bukan creator.';
        else status.textContent = `Gagal memuat Creator Studio: ${error.message}`;
    }
}
function fillEditForm(media) {
    editingMediaId = media.id;
    const form = document.getElementById('media-form');
    ['title','type','genre','release_year','description'].forEach((key) => { form.elements[key].value = media[key] ?? ''; });
    document.getElementById('form-title').textContent = 'Ubah Konten';
    document.getElementById('submit-button').textContent = 'Simpan Perubahan';
    document.getElementById('cancel-edit').classList.remove('hidden');
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
function resetMediaForm() {
    editingMediaId = null;
    const form = document.getElementById('media-form'); form.reset(); clearValidationErrors(form);
    document.getElementById('form-error').textContent = '';
    document.getElementById('form-title').textContent = 'Tambah Konten';
    document.getElementById('submit-button').textContent = 'Simpan Konten';
    document.getElementById('cancel-edit').classList.add('hidden');
}
async function saveMedia(event) {
    event.preventDefault();
    const form = event.currentTarget;
    const button = document.getElementById('submit-button');
    const errorEl = document.getElementById('form-error');
    const data = new FormData(form);
    clearValidationErrors(form); errorEl.textContent = '';
    button.disabled = true; button.textContent = 'Menyimpan...';
    try {
        if (editingMediaId) {
            // Laravel/PHP membaca multipart melalui POST; _method melakukan method spoofing PATCH.
            data.append('_method', 'PATCH');
            await apiFetch(`/creator/media/${editingMediaId}`, { method: 'POST', body: data });
        } else {
            await apiFetch('/creator/media', { method: 'POST', body: data });
        }
        resetMediaForm(); await loadCreatorMedia();
    } catch (error) {
        if (error.status === 422) showValidationErrors(form, error.body?.errors);
        else if (error.status === 403) errorEl.textContent = 'Akses ditolak. Hanya creator yang dapat mengelola konten.';
        else errorEl.textContent = error.message;
    } finally {
        button.disabled = false;
        button.textContent = editingMediaId ? 'Simpan Perubahan' : 'Simpan Konten';
    }
}
async function deleteMedia(id) {
    if (!confirm('Yakin ingin menghapus konten ini? Tindakan ini tidak dapat dibatalkan.')) return;
    try { await apiFetch(`/creator/media/${id}`, { method: 'DELETE' }); await loadCreatorMedia(); }
    catch (error) {
        const status = document.getElementById('creator-status');
        status.textContent = error.status === 403 ? 'Akses ditolak. Hanya creator yang dapat menghapus konten.' : `Gagal menghapus: ${error.message}`;
    }
}
document.addEventListener('DOMContentLoaded', () => {
    if (!requireCreator()) return;
    document.getElementById('media-form').addEventListener('submit', saveMedia);
    document.getElementById('cancel-edit').addEventListener('click', resetMediaForm);
    document.getElementById('refresh-creator').addEventListener('click', loadCreatorMedia);
    loadCreatorMedia();
});
