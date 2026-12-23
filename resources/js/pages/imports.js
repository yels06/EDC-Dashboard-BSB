export function installImportPreview(renderIcons) {
    const upload = document.querySelector('#import-upload');
    const dialog = document.querySelector('#import-dialog');
    if (!upload || !dialog?.showModal) return;

    const result = dialog.querySelector('.import-result');
    const actions = dialog.querySelector('.import-actions');
    const cancel = actions.querySelector('button');
    const title = dialog.querySelector('#import-title');
    let pending;

    function resetPreview() {
        pending?.abort();
        pending = null;
        actions.querySelector('[data-import-publish]')?.remove();
        cancel.textContent = 'Tutup';
        result.replaceChildren();
    }

    function showError(message) {
        resetPreview();
        title.textContent = 'Berkas belum bisa diperiksa';
        const notice = document.createElement('p');
        notice.className = 'notice error';
        notice.textContent = message;
        result.replaceChildren(notice);
    }

    upload.addEventListener('change', resetPreview);
    upload.addEventListener('submit', async event => {
        event.preventDefault();
        dialog.querySelector('#import-file').textContent = upload.elements.file.files[0].name;
        dialog.showModal();
        result.scrollTop = 0;

        // Buka kembali pratinjau yang sama tanpa membuat batch kedua.
        if (pending || result.querySelector('[data-import-result]')) return;

        title.textContent = 'Memeriksa berkas';
        result.textContent = 'Mengunggah dan memeriksa data…';
        const request = new AbortController();
        pending = request;
        try {
            const response = await fetch(upload.action, {
                method: 'POST',
                body: new FormData(upload),
                headers: { Accept: 'application/json' },
                signal: request.signal,
            });
            if (response.status === 422) {
                const { errors } = await response.json();
                showError(Object.values(errors).flat().join(' '));
                return;
            }
            if (response.status === 401 || response.status === 419) {
                showError('Sesi berakhir. Muat ulang halaman dan masuk kembali.');
                return;
            }
            if (response.status === 403) {
                showError('Akun Anda tidak memiliki akses ke data impor ini.');
                return;
            }
            if (!response.ok) throw new Error();

            // Gunakan hasil dan izin publikasi dari halaman detail setelah pengalihan.
            const detail = new DOMParser().parseFromString(await response.text(), 'text/html');
            const sections = detail.querySelectorAll('[data-import-result]');
            if (!sections.length) throw new Error();
            title.textContent = 'Hasil pemeriksaan';
            result.replaceChildren(...sections);
            const publish = detail.querySelector('[data-import-publish]');
            if (publish) {
                title.textContent = 'Konfirmasi impor';
                cancel.textContent = 'Batal';
                actions.append(publish);
                publish.addEventListener('submit', () => {
                    publish.querySelector('button').disabled = true;
                });
            }
            renderIcons(dialog);
        } catch (error) {
            if (!request.signal.aborted) {
                showError('Pratinjau gagal dimuat. Periksa riwayat impor sebelum mencoba lagi.');
            }
        } finally {
            if (pending === request) pending = null;
        }
    });
}
