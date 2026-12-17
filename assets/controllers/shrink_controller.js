import { Controller } from '@hotwired/stimulus';

const MAX_SIDE = 1600;
// The "max_size" in config/packages/ux_upload.yaml.
const MAX_BYTES = 2 * 1024 * 1024;
const QUALITY = 0.85;

/*
 * Shrinks large photos before UX Upload sends them.
 * UX Upload has no hook for this, so this controller takes the files first and passes them on.
 */
export default class extends Controller {
    static targets = ['submit'];

    async receive(event) {
        const files = [...((event.dataTransfer ?? event.clipboardData ?? event.target).files ?? [])];
        if (this.passingOn || files.length === 0) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();

        const input = event.currentTarget.querySelector('input[type="file"]');
        input.value = '';
        // UX Upload did not see the drop, and would keep showing the drop area as active.
        input.dispatchEvent(new Event('dragleave', { bubbles: true, cancelable: true }));

        // UX Upload blocks the form only while it uploads.
        this.pending = (this.pending ?? 0) + 1;
        this.submitTarget.disabled = true;
        const shrunk = await this.shrinkAll(files);
        this.pending--;
        this.submitTarget.disabled = this.pending > 0;

        const transfer = new DataTransfer();
        shrunk.forEach((file) => transfer.items.add(file));
        input.files = transfer.files;
        this.passingOn = true;
        input.dispatchEvent(new Event('change', { bubbles: true }));
        this.passingOn = false;
    }

    async shrinkAll(files) {
        const result = [];
        // One after the other, because a decoded photo takes a lot of memory on a phone.
        for (const file of files) {
            try {
                result.push(await this.shrinkFile(file));
            } catch {
                // The server validates the original file.
                result.push(file);
            }
        }

        return result;
    }

    async shrinkFile(file) {
        const image = await createImageBitmap(file);

        try {
            const scale = Math.min(1, MAX_SIDE / Math.max(image.width, image.height));
            if (scale === 1 && file.size <= MAX_BYTES) {
                return file;
            }

            const canvas = document.createElement('canvas');
            canvas.width = Math.round(image.width * scale);
            canvas.height = Math.round(image.height * scale);

            const context = canvas.getContext('2d');
            // JPEG has no transparency: without a background, transparent areas become black.
            context.fillStyle = '#fff';
            context.fillRect(0, 0, canvas.width, canvas.height);
            context.imageSmoothingQuality = 'high';
            context.drawImage(image, 0, 0, canvas.width, canvas.height);

            const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', QUALITY));

            return new File([blob], file.name.replace(/\.[^.]*$/, '') + '.jpg', {
                type: 'image/jpeg',
                lastModified: file.lastModified,
            });
        } finally {
            image.close();
        }
    }
}
