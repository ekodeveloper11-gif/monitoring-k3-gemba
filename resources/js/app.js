import axios from 'axios';
import Alpine from 'alpinejs';
import { registerAnalyticsComponent } from './analytics';

window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

const csrfMeta = document.querySelector('meta[name="csrf-token"]');
if (csrfMeta) {
    window.axios.defaults.headers.common['X-CSRF-TOKEN'] = csrfMeta.getAttribute('content');
}

/**
 * Kompresi foto bukti di sisi client menggunakan HTML5 Canvas:
 * - Maksimal dimensi 1200px (menjaga rasio aspek)
 * - Format output JPEG dengan quality 0.8
 *
 * @param {File} file
 * @param {number} maxDimension
 * @param {number} quality
 * @returns {Promise<{file: File, previewUrl: string, originalSize: number, compressedSize: number, width: number, height: number}>}
 */
window.compressK3Image = function compressK3Image(file, maxDimension = 1200, quality = 0.8) {
    return new Promise((resolve, reject) => {
        if (!file || !file.type.startsWith('image/')) {
            reject(new Error('File yang dipilih bukan gambar yang valid.'));
            return;
        }

        const reader = new FileReader();
        reader.onerror = () => reject(new Error('Gagal membaca file gambar.'));
        reader.onload = (event) => {
            const img = new Image();
            img.onerror = () => reject(new Error('File gambar tidak dapat diproses.'));
            img.onload = () => {
                let { width, height } = img;

                if (width > maxDimension || height > maxDimension) {
                    if (width >= height) {
                        height = Math.round((height * maxDimension) / width);
                        width = maxDimension;
                    } else {
                        width = Math.round((width * maxDimension) / height);
                        height = maxDimension;
                    }
                }

                const canvas = document.createElement('canvas');
                canvas.width = width;
                canvas.height = height;

                const ctx = canvas.getContext('2d');
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, width, height);
                ctx.drawImage(img, 0, 0, width, height);

                canvas.toBlob(
                    (blob) => {
                        if (!blob) {
                            reject(new Error('Gagal mengompresi gambar.'));
                            return;
                        }

                        const baseName = (file.name || 'bukti-k3').replace(/\.[^/.]+$/, '');
                        const compressedFile = new File([blob], `${baseName}.jpg`, {
                            type: 'image/jpeg',
                            lastModified: Date.now(),
                        });

                        const previewUrl = URL.createObjectURL(compressedFile);

                        resolve({
                            file: compressedFile,
                            previewUrl,
                            originalSize: file.size,
                            compressedSize: compressedFile.size,
                            width,
                            height,
                        });
                    },
                    'image/jpeg',
                    quality
                );
            };
            img.src = event.target.result;
        };
        reader.readAsDataURL(file);
    });
};

window.formatFileSize = function formatFileSize(bytes) {
    if (!bytes || bytes <= 0) return '0 B';
    const units = ['B', 'KB', 'MB', 'GB'];
    const i = Math.min(Math.floor(Math.log(bytes) / Math.log(1024)), units.length - 1);
    return `${(bytes / Math.pow(1024, i)).toFixed(i === 0 ? 0 : 1)} ${units[i]}`;
};

window.openK3Lightbox = function openK3Lightbox(url, caption = '') {
    window.dispatchEvent(new CustomEvent('k3-lightbox-open', {
        detail: { url, caption },
    }));
};

window.showK3Toast = function showK3Toast(message, type = 'success') {
    window.dispatchEvent(new CustomEvent('k3-toast', {
        detail: { message, type },
    }));
};

window.Alpine = Alpine;
registerAnalyticsComponent(Alpine);
Alpine.start();
