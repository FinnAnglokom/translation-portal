/*
 * Chunked uploader for the Majenta review portal.
 * Sends each file in small pieces, retries a failed piece, and adds a hidden
 * uploads[] field to the form once a file is complete.
 */
(function () {
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

    async function request(url, options) {
        const response = await fetch(url, {
            credentials: 'same-origin',
            ...options,
            headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json', ...(options.headers || {}) },
        });
        if (!response.ok) {
            let message = 'Upload failed (' + response.status + ').';
            try {
                const body = await response.json();
                message = body.errors ? Object.values(body.errors).flat().join(' ') : body.message || message;
            } catch (error) { /* keep default */ }
            const failure = new Error(message);
            failure.status = response.status;
            throw failure;
        }
        return response.json();
    }

    function formatSize(bytes) {
        if (bytes > 1024 * 1024 * 1024) return (bytes / 1024 / 1024 / 1024).toFixed(1) + ' GB';
        if (bytes > 1024 * 1024) return (bytes / 1024 / 1024).toFixed(1) + ' MB';
        return Math.max(1, Math.round(bytes / 1024)) + ' KB';
    }

    function setup(root) {
        const form = root.closest('form');
        const input = root.querySelector('input[type=file]');
        const dropzone = root.querySelector('.dropzone');
        const list = root.querySelector('.upload-list');
        const allowed = root.dataset.accept.split(',');
        const maxBytes = Number(root.dataset.maxMb) * 1024 * 1024;
        let active = 0;

        const submit = form.querySelector('[data-submit]');
        const refreshSubmit = () => { if (submit) submit.disabled = active > 0; };

        form.addEventListener('submit', (event) => {
            if (active > 0) {
                event.preventDefault();
                alert('Please wait until all files have finished uploading.');
            }
        });

        async function uploadFile(file) {
            const item = document.createElement('li');
            item.innerHTML = '<span class="name"></span><span class="state">Waiting</span><progress max="100" value="0"></progress>';
            item.querySelector('.name').textContent = file.name + ' · ' + formatSize(file.size);
            const state = item.querySelector('.state');
            const bar = item.querySelector('progress');
            list.appendChild(item);

            const extension = file.name.includes('.') ? file.name.split('.').pop().toLowerCase() : '';
            if (!allowed.includes(extension)) {
                state.textContent = 'This file type is not accepted';
                state.className = 'state error';
                return;
            }
            if (file.size > maxBytes) {
                state.textContent = 'Too large';
                state.className = 'state error';
                return;
            }

            active++;
            refreshSubmit();
            try {
                const upload = await request(root.dataset.startUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ name: file.name, size: file.size, extension }),
                });

                for (let index = 0; index < upload.total_chunks; index++) {
                    const piece = file.slice(index * upload.chunk_size, (index + 1) * upload.chunk_size);
                    const url = root.dataset.chunkUrl.replace('__ID__', upload.id).replace('__INDEX__', index);
                    for (let attempt = 1; ; attempt++) {
                        try {
                            const data = new FormData();
                            data.append('chunk', piece, 'chunk');
                            await request(url, { method: 'POST', body: data });
                            break;
                        } catch (error) {
                            if (attempt >= 5 || (error.status && error.status < 500 && error.status !== 429)) throw error;
                            state.textContent = 'Connection lost, retrying…';
                            await sleep(2000 * attempt);
                        }
                    }
                    const percent = Math.round(((index + 1) / upload.total_chunks) * 100);
                    bar.value = percent;
                    state.textContent = percent + '%';
                }

                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = 'uploads[]';
                hidden.value = upload.id;
                form.appendChild(hidden);
                state.textContent = 'Uploaded';
                state.className = 'state done';
            } catch (error) {
                state.textContent = error.message;
                state.className = 'state error';
            } finally {
                active--;
                refreshSubmit();
            }
        }

        const handle = (files) => Array.from(files).forEach(uploadFile);
        input.addEventListener('change', () => { handle(input.files); input.value = ''; });
        ['dragenter', 'dragover'].forEach((name) => dropzone.addEventListener(name, (event) => { event.preventDefault(); dropzone.classList.add('dragging'); }));
        ['dragleave', 'drop'].forEach((name) => dropzone.addEventListener(name, (event) => { event.preventDefault(); dropzone.classList.remove('dragging'); }));
        dropzone.addEventListener('drop', (event) => handle(event.dataTransfer.files));
    }

    document.querySelectorAll('[data-uploader]').forEach(setup);
})();
