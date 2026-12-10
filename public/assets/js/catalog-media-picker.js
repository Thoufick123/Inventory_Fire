document.querySelectorAll('[data-media-picker]').forEach(picker => {
    const field = picker.querySelector('[name="media_image_id"]');
    const query = picker.querySelector('[data-media-query]');
    const results = picker.querySelector('[data-media-results]');
    const status = picker.querySelector('[data-media-status]');
    const search = picker.querySelector('[data-media-search]');
    const clear = picker.querySelector('[data-media-clear]');
    const concern = picker.closest('form').querySelector('[name="concern_id"]');
    let request;

    function clearSelection() {
        field.value = '';
        clear.hidden = true;
        status.textContent = '';
    }

    async function loadImages() {
        request?.abort();
        request = new AbortController();
        const currentRequest = request;
        const endpoint = new URL(picker.dataset.searchUrl, location.href);
        endpoint.searchParams.set('q', query.value);
        endpoint.searchParams.set('concern_id', concern?.value || picker.dataset.concern || '1');
        results.replaceChildren();
        status.textContent = 'Loading images…';
        try {
            const response = await fetch(endpoint, { signal: currentRequest.signal, headers: { Accept: 'application/json' } });
            const payload = await response.json();
            if (currentRequest.signal.aborted) return;
            if (!response.ok || !payload.success) throw new Error(payload.message);
            status.textContent = payload.data.items.length ? 'Choose an image below.' : 'No matching images.';
            payload.data.items.forEach(item => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'btn btn-outline-secondary btn-sm text-truncate';
                button.style.width = '110px';
                const image = document.createElement('img');
                image.className = 'd-block w-100 object-fit-contain mb-1';
                image.height = 65;
                image.src = item.url;
                image.alt = '';
                button.title = item.name;
                button.append(image, item.name);
                button.addEventListener('click', () => {
                    field.value = item.id;
                    clear.hidden = false;
                    status.textContent = 'Selected: ' + item.name;
                });
                results.append(button);
            });
        } catch (error) {
            if (!currentRequest.signal.aborted) status.textContent = 'Unable to load the image library.';
        }
    }

    search.addEventListener('click', loadImages);
    clear.addEventListener('click', clearSelection);
    query.addEventListener('keydown', event => {
        if (event.key === 'Enter') {
            event.preventDefault();
            loadImages();
        }
    });
    concern?.addEventListener('change', () => {
        request?.abort();
        clearSelection();
        results.replaceChildren();
    });
});
