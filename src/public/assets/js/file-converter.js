(() => {
    const track = (name, converter) => {
        if (typeof window.gtag === 'function') {
            window.gtag('event', name, {converter});
        }
    };

    document.querySelectorAll('[data-file-converter-page]').forEach((page) => {
        track('converter_page_view', page.dataset.fileConverterPage);
    });

    document.querySelectorAll('[data-file-converter-search]').forEach((input) => {
        const items = [...document.querySelectorAll('[data-file-converter-item]')];
        const empty = document.querySelector('[data-file-converter-empty]');
        input.addEventListener('input', () => {
            const query = input.value.trim().toLowerCase();
            let visible = 0;
            items.forEach((item) => {
                const match = (item.dataset.searchText || item.textContent).toLowerCase().includes(query);
                item.hidden = !match;
                if (match) visible += 1;
            });
            if (empty) empty.hidden = visible !== 0;
        });
    });

    document.querySelectorAll('[data-file-converter-form]').forEach((form) => {
        const input = form.querySelector('[data-file-converter-input]');
        const dropzone = form.querySelector('[data-file-converter-dropzone]');
        const fileName = form.querySelector('[data-file-converter-file-name]');
        const status = form.querySelector('[data-file-converter-status]');
        const error = form.querySelector('[data-file-converter-error]');
        const submit = form.querySelector('[type="submit"]');
        const converter = form.dataset.converter;

        const showFile = (file) => {
            fileName.textContent = file ? `${file.name} · ${(file.size / 1024).toFixed(1)} KB` : 'No file selected';
            submit.disabled = !file;
            error.hidden = true;
            status.textContent = '';
            if (file) track('file_selected', converter);
        };

        input.addEventListener('change', () => showFile(input.files[0]));
        ['dragenter', 'dragover'].forEach((eventName) => {
            dropzone.addEventListener(eventName, (event) => {
                event.preventDefault();
                dropzone.classList.add('is-dragging');
            });
        });
        ['dragleave', 'drop'].forEach((eventName) => {
            dropzone.addEventListener(eventName, (event) => {
                event.preventDefault();
                dropzone.classList.remove('is-dragging');
            });
        });
        dropzone.addEventListener('drop', (event) => {
            const [file] = event.dataTransfer.files;
            if (!file) return;
            const transfer = new DataTransfer();
            transfer.items.add(file);
            input.files = transfer.files;
            showFile(file);
        });

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (!input.files[0]) return;

            error.hidden = true;
            status.textContent = 'Converting your file…';
            submit.disabled = true;
            track('conversion_started', converter);

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': form.elements._token.value,
                    },
                    body: new FormData(form),
                });

                if (!response.ok) {
                    const payload = await response.json().catch(() => ({}));
                    const validationError = Object.values(payload.errors || {}).flat()[0];
                    throw new Error(payload.message || validationError || 'The conversion could not be completed.');
                }

                const blob = await response.blob();
                const url = URL.createObjectURL(blob);
                const download = document.createElement('a');
                download.href = url;
                download.download = form.dataset.outputFilename;
                document.body.append(download);
                download.click();
                download.remove();
                window.setTimeout(() => URL.revokeObjectURL(url), 1000);
                status.textContent = 'Conversion complete. Your download has started.';
                track('conversion_completed', converter);
                track('file_downloaded', converter);
            } catch (exception) {
                error.textContent = exception.message;
                error.hidden = false;
                status.textContent = '';
                track('conversion_failed', converter);
            } finally {
                submit.disabled = !input.files[0];
            }
        });
    });
})();
