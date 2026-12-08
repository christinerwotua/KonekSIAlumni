const dropzone = document.querySelector('#attachment-dropzone');

if (dropzone) {
    const attachment = dropzone.querySelector('input[type=file]');
    const filename = document.querySelector('#attachment-filename');
    const action = document.querySelector('#attachment-action');
    const remove = document.querySelector('#attachment-remove');
    const error = document.querySelector('#attachment-error');

    function showSelectedAttachment() {
        const file = attachment.files[0];
        filename.textContent = file?.name ?? '';
        action.textContent = file ? 'Ganti file' : 'Pilih file';
        remove.hidden = !file;
    }

    attachment.addEventListener('change', () => {
        if (error) {
            error.hidden = true;
            attachment.removeAttribute('aria-invalid');
            attachment.setAttribute('aria-describedby', 'attachment-format attachment-filename');
            dropzone.classList.replace('border-red-500', 'border-line');
        }
        showSelectedAttachment();
    });
    remove.addEventListener('click', () => {
        attachment.value = '';
        showSelectedAttachment();
        attachment.focus();
    });
    showSelectedAttachment();
}

const loadMore = document.querySelector('#mentor-load-more');

if (loadMore) {
    const results = document.querySelector('#mentor-results');
    const status = document.querySelector('#mentor-results-status');

    loadMore.addEventListener('click', async (event) => {
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }
        event.preventDefault();
        if (loadMore.getAttribute('aria-disabled') === 'true') {
            return;
        }

        const nextUrl = loadMore.href;
        loadMore.setAttribute('aria-disabled', 'true');
        results.setAttribute('aria-busy', 'true');
        status.textContent = 'Memuat mentor…';

        try {
            const response = await fetch(nextUrl);
            if (!response.ok || response.redirected) {
                window.location.assign(nextUrl);
                return;
            }

            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const nextResults = page.querySelector('#mentor-results');
            const nextLink = page.querySelector('#mentor-load-more');
            if (!nextResults) {
                window.location.assign(nextUrl);
                return;
            }

            const cards = Array.from(nextResults.children);
            results.append(...cards);
            if (nextLink) {
                loadMore.href = nextLink.href;
            } else {
                loadMore.hidden = true;
            }
            if (document.activeElement === loadMore || !nextLink) {
                cards[0]?.querySelector('a')?.focus();
            }
            status.textContent = `${cards.length} mentor ditambahkan.`;
        } catch {
            window.location.assign(nextUrl);
        } finally {
            loadMore.removeAttribute('aria-disabled');
            results.removeAttribute('aria-busy');
        }
    });
}
