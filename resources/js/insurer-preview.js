import workerUrl from 'pdfjs-dist/legacy/build/pdf.worker.min.mjs?url';

let controller;
let task;
let fileUrl;

function close() {
    controller?.abort();
    task?.destroy().catch(() => {});
    task = null;
    if (fileUrl) URL.revokeObjectURL(fileUrl);
    fileUrl = null;
    document.getElementById('m-preview').replaceChildren();
}

async function open(url) {
    close();
    const request = new AbortController();
    controller = request;
    const preview = document.getElementById('m-preview');
    const pages = document.createElement('div');
    pages.style.cssText = 'width:100%;padding:12px;box-sizing:border-box;color:white;text-align:center;';
    pages.textContent = 'Belge yükleniyor…';
    preview.append(pages);

    const showError = (message = 'Belge önizlemesi açılamadı. Dosyayı İndir ile açmayı deneyin.') => {
        if (!request.signal.aborted) pages.textContent = message;
    };
    let pdfBlob;
    try {
        const response = await fetch(url, { signal: request.signal, headers: { Accept: 'application/json' } });
        if (!response.ok) {
            const messages = {
                401: 'Oturumunuz sona erdi. Tekrar giriş yapın.',
                403: 'Bu belgeye erişim izniniz yok.',
                404: 'Belge dosyası bulunamadı.',
                415: 'Bu dosya biçimi önizlenemiyor. PDF veya fotoğraf olarak yüklenmesi gerekiyor.',
            };
            return showError(messages[response.status]);
        }
        const type = response.headers.get('content-type') || '';
        if (type.startsWith('image/')) {
            const blob = await response.blob();
            if (request.signal.aborted) return;
            fileUrl = URL.createObjectURL(blob);
            const image = new Image();
            image.alt = 'Belge önizleme';
            image.style.maxWidth = '100%';
            image.onerror = () => showError();
            image.src = fileUrl;
            pages.replaceChildren(image);
            return;
        }
        if (!type.includes('application/pdf')) return showError();
        pdfBlob = await response.blob();
        const data = await pdfBlob.arrayBuffer();
        const pdfjs = await import('pdfjs-dist/legacy/build/pdf.mjs');
        if (request.signal.aborted) return;
        pdfjs.GlobalWorkerOptions.workerSrc = workerUrl;
        task = pdfjs.getDocument({ data, useWasm: false, isEvalSupported: false });
        const pdf = await task.promise;
        const next = document.createElement('button');
        next.type = 'button';
        next.className = 'pill';
        next.textContent = 'Sonraki sayfa';
        let number = 1;
        const render = async () => {
            next.remove();
            const page = await pdf.getPage(number);
            const base = page.getViewport({ scale: 1 });
            const scale = Math.min((pages.clientWidth || 650) * 1.5 / base.width, 2);
            const viewport = page.getViewport({ scale });
            const canvas = document.createElement('canvas');
            canvas.width = Math.ceil(viewport.width);
            canvas.height = Math.ceil(viewport.height);
            canvas.style.cssText = 'display:block;max-width:100%;height:auto;margin:0 auto 12px;';
            canvas.setAttribute('aria-label', 'Sayfa ' + number);
            await page.render({ canvas, viewport }).promise;
            if (request.signal.aborted) return;
            if (number === 1) pages.replaceChildren();
            pages.append(canvas);
            number += 1;
            if (number <= pdf.numPages) pages.append(next);
        };
        next.onclick = () => render().catch(() => showError());
        await render();
    } catch {
        if (request.signal.aborted) return;
        if (pdfBlob && navigator.pdfViewerEnabled) {
            fileUrl = URL.createObjectURL(pdfBlob);
            const frame = document.createElement('iframe');
            frame.title = 'PDF önizleme';
            frame.src = fileUrl;
            frame.style.cssText = 'display:block;width:100%;height:70vh;border:0;';
            pages.replaceChildren(frame);
        } else {
            showError();
        }
    }
}

window.insurerPreview = { open, close };
