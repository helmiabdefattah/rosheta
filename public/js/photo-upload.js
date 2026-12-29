/** Behaviour of <x-photo-upload>: camera and gallery files collected in one input, with previews. */
(function () {
    'use strict';

    const MAX_FILES = 20; // PHP's max_file_uploads: it silently drops anything after that.
    const MAX_SIDE = 2000; // pixels; still sharp enough to read handwriting
    const READY = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    async function shrink(file) {
        if (!file.type.startsWith('image/') || file.type === 'image/gif') return file;
        if (READY.includes(file.type) && file.size < 1024 * 1024) return file;
        const url = URL.createObjectURL(file);
        try {
            const img = new Image();
            img.src = url;
            await img.decode();
            const scale = Math.min(1, MAX_SIDE / Math.max(img.naturalWidth, img.naturalHeight));
            const canvas = document.createElement('canvas');
            canvas.width = Math.round(img.naturalWidth * scale);
            canvas.height = Math.round(img.naturalHeight * scale);
            const ctx = canvas.getContext('2d');
            ctx.fillStyle = '#fff';
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
            const blob = await new Promise((done) => canvas.toBlob(done, 'image/jpeg', 0.85));
            if (!blob || (READY.includes(file.type) && blob.size >= file.size)) return file;
            return new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' });
        } catch (e) {
            return file; // a format this browser cannot read: the server decides
        } finally {
            URL.revokeObjectURL(url);
        }
    }

    function setUp(box) {
        const input = box.querySelector('[data-files]');
        const camera = box.querySelector('[data-camera]');
        const previews = box.querySelector('[data-previews]');
        const error = box.querySelector('[data-error]');
        const maxBytes = box.dataset.maxMb * 1024 * 1024;
        let files = [];
        let working = null;
        let notifying = false;

        try {
            new DataTransfer();
        } catch (e) {
            camera.closest('label').remove(); // very old phones: their own file menu offers the camera
            return;
        }

        const showError = (text) => {
            error.textContent = text;
            error.classList.toggle('hidden', !text);
        };

        function sync() {
            const dt = new DataTransfer();
            files.forEach((f) => dt.items.add(f));
            input.files = dt.files;
            previews.replaceChildren(...files.map(preview));
            previews.classList.toggle('hidden', !files.length);
            notifying = true;
            input.dispatchEvent(new Event('change', { bubbles: true }));
            notifying = false;
        }

        function preview(file) {
            const item = document.createElement('div');
            item.className = 'relative aspect-square rounded-xl overflow-hidden border border-slate-200 bg-slate-50';
            if (file.type.startsWith('image/')) {
                const img = document.createElement('img');
                img.className = 'w-full h-full object-cover';
                img.alt = file.name;
                img.src = URL.createObjectURL(file);
                img.onload = img.onerror = () => URL.revokeObjectURL(img.src);
                item.append(img);
            } else {
                const name = document.createElement('span');
                name.className = 'flex h-full items-center justify-center p-2 text-xs text-slate-600 text-center break-all';
                name.textContent = file.name;
                item.append(name);
            }
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'absolute top-1 end-1 w-8 h-8 rounded-full bg-slate-900/70 text-white text-lg leading-none';
            remove.textContent = '×';
            remove.setAttribute('aria-label', box.dataset.remove + ' ' + file.name);
            remove.addEventListener('click', () => {
                files = files.filter((f) => f !== file);
                showError('');
                sync();
            });
            item.append(remove);
            return item;
        }

        async function add(picked) {
            showError('');
            if (picked.length && !input.multiple) files = [];
            files = files.concat(picked);
            if (files.length > MAX_FILES) {
                files = files.slice(0, MAX_FILES);
                showError(box.dataset.tooMany);
            }
            sync();
            for (const file of picked) {
                const small = await shrink(file);
                const tooBig = small.size > maxBytes;
                if (tooBig) showError(box.dataset.tooBig + ' ' + file.name);
                if (tooBig || small !== file) {
                    files = files.flatMap((f) => (f !== file ? [f] : tooBig ? [] : [small]));
                    sync();
                }
            }
        }

        const queue = (picked) => {
            const job = (working || Promise.resolve()).then(() => add(picked)).finally(() => {
                if (working === job) working = null;
            });
            working = job;
        };

        input.addEventListener('change', () => {
            if (!notifying) queue(Array.from(input.files));
        });
        const view = box.querySelector('[data-camera-view]');
        const video = view.querySelector('video');
        const shoot = view.querySelector('[data-shoot]');
        let stream = null;

        async function openCamera() {
            showError('');
            view.showModal();
            try {
                const opened = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: 'environment', width: { ideal: 2560 }, height: { ideal: 1440 } },
                });
                if (!view.open) return opened.getTracks().forEach((t) => t.stop()); // cancelled while asking
                stream = opened;
                video.srcObject = stream;
            } catch (e) {
                view.close();
                showError(e.name === 'NotAllowedError' ? box.dataset.cameraBlocked : box.dataset.noCamera);
            }
        }

        video.addEventListener('playing', () => { shoot.disabled = false; });
        view.querySelector('[data-cancel]').addEventListener('click', () => view.close());
        view.addEventListener('close', () => { // also Esc and the phone's back gesture
            stream?.getTracks().forEach((t) => t.stop());
            stream = video.srcObject = null;
            shoot.disabled = true;
        });
        shoot.addEventListener('click', () => {
            const canvas = document.createElement('canvas');
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            canvas.getContext('2d').drawImage(video, 0, 0);
            view.close();
            canvas.toBlob((blob) => {
                if (blob) queue([new File([blob], `photo-${Date.now()}.jpg`, { type: 'image/jpeg' })]);
            }, 'image/jpeg', 0.9);
        });
        camera.addEventListener('click', (e) => {
            const canOpen = navigator.mediaDevices?.getUserMedia && view.showModal;
            if (!canOpen && matchMedia('(pointer: coarse)').matches) return; // old phone: its own camera
            e.preventDefault();
            if (canOpen) openCamera();
            else showError(box.dataset.noCamera);
        });
        camera.addEventListener('change', () => {
            const picked = Array.from(camera.files);
            camera.value = '';
            queue(picked);
        });

        // Sent while a photo is still being shrunk: wait for it, then send.
        box.closest('form')?.addEventListener('submit', async (e) => {
            if (!working) return;
            e.preventDefault();
            e.stopImmediatePropagation();
            const form = e.target;
            await working;
            if (error.classList.contains('hidden')) form.requestSubmit?.();
        }, true);
    }

    document.querySelectorAll('[data-photo-upload]').forEach(setUp);
})();
