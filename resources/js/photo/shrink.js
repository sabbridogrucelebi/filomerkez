/** Fotoğrafı telefonda küçültür: hızlı yüklenir, sunucu sınırına ve HEIC biçimine takılmaz. */
const toBlob = (canvas) => new Promise((ok, no) => canvas.toBlob((blob) => (blob ? ok(blob) : no(new Error('Fotoğraf hazırlanamadı.'))), 'image/jpeg', 0.88));

function draw(source, width, height, max = 2400) {
    const scale = Math.min(1, max / Math.max(width, height));
    const canvas = Object.assign(document.createElement('canvas'), { width: Math.round(width * scale), height: Math.round(height * scale) });
    canvas.getContext('2d').drawImage(source, 0, 0, canvas.width, canvas.height);
    return canvas;
}

export const captureVideo = (video) => toBlob(draw(video, video.videoWidth, video.videoHeight));

export async function shrink(file) {
    const image = await createImageBitmap(file, { imageOrientation: 'from-image' });
    try { return await toBlob(draw(image, image.width, image.height)); } finally { image.close(); }
}
