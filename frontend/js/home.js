let currentPage = 1;
function makeMediaCard(media) {
    const card = document.createElement('article'); card.className = 'media-card';
    if (media.thumbnail_url) {
        const img = document.createElement('img'); img.src = media.thumbnail_url; img.alt = `Cover ${media.title}`; img.loading = 'lazy';
        img.onerror = () => { img.remove(); }; card.appendChild(img);
    }
    const body = document.createElement('div'); body.className = 'card-body';
    const type = document.createElement('span'); type.className = 'tag'; type.textContent = media.type || 'media';
    const title = document.createElement('h3'); title.textContent = media.title;
    const meta = document.createElement('p'); meta.textContent = `${media.genre || '-'}${media.release_year ? ` • ${media.release_year}` : ''}`;
    const description = document.createElement('p'); description.textContent = media.description || 'Belum ada deskripsi.';
    body.append(type, title, meta, description); card.appendChild(body); return card;
}
async function getMedia(page = 1) {
    const status = document.getElementById('status-message');
    const list = document.getElementById('media-list');
    const pagination = document.getElementById('pagination');
    status.textContent = 'Memuat konten...'; list.replaceChildren(); pagination.replaceChildren();
    try {
        const result = await apiFetch(`/media?page=${page}`);
        const items = getResourceData(result) || [];
        status.textContent = items.length ? '' : 'Belum ada konten yang tersedia.';
        items.forEach((item) => list.appendChild(makeMediaCard(item)));
        const meta = result.meta;
        if (meta) {
            if (meta.current_page > 1) {
                const prev = document.createElement('button'); prev.className = 'button button-outline'; prev.textContent = 'Sebelumnya';
                prev.addEventListener('click', () => getMedia(meta.current_page - 1)); pagination.appendChild(prev);
            }
            if (meta.current_page < meta.last_page) {
                const next = document.createElement('button'); next.className = 'button button-outline'; next.textContent = 'Berikutnya';
                next.addEventListener('click', () => getMedia(meta.current_page + 1)); pagination.appendChild(next);
            }
        }
    } catch (error) { status.textContent = `Gagal memuat konten: ${error.message}`; }
}
document.addEventListener('DOMContentLoaded', () => {
    getMedia();
    document.getElementById('refresh-button')?.addEventListener('click', () => getMedia(currentPage));
});
