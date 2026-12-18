import { Controller } from '@hotwired/stimulus';
import { Modal } from 'bootstrap';

/*
 * Shows the photos of the business form in a modal window, one at a time.
 * A click with a modifier key still opens the photo in a new tab.
 */
export default class extends Controller {
    static targets = ['modal', 'image', 'title', 'navigation'];

    open(event) {
        if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
            return;
        }

        event.preventDefault();
        // The photos can be reordered, so the order is read from the page each time.
        this.show(this.links().indexOf(event.currentTarget));
        Modal.getOrCreateInstance(this.modalTarget).show();
    }

    previous() {
        this.show(this.index - 1);
    }

    next() {
        this.show(this.index + 1);
    }

    show(index) {
        const links = this.links();
        this.index = (index + links.length) % links.length;
        const link = links[this.index];
        const alt = link.querySelector('img').alt;
        this.imageTarget.src = link.href;
        this.imageTarget.alt = alt;
        this.titleTarget.textContent = alt;
        this.navigationTargets.forEach((button) => { button.hidden = links.length < 2; });
    }

    links() {
        return [...this.element.querySelectorAll('[data-action~="lightbox#open"]')];
    }
}
