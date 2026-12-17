import { Controller } from '@hotwired/stimulus';

/*
 * Changes the order of the photos in the business form.
 * The hidden position fields carry the order to the server.
 */
export default class extends Controller {
    static targets = ['item', 'position'];

    connect() {
        // After a validation error the server renders the stored order, with the submitted positions.
        const position = (item) => Number(item.querySelector('[data-photos-target="position"]').value);
        this.element.append(...this.itemTargets.sort((a, b) => position(a) - position(b)));
    }

    earlier(event) {
        this.move(event, (item) => item.previousElementSibling?.before(item));
    }

    later(event) {
        this.move(event, (item) => item.nextElementSibling?.after(item));
    }

    cover(event) {
        this.move(event, (item) => this.element.prepend(item));
    }

    move(event, callback) {
        const button = event.currentTarget;
        callback(button.closest('[data-photos-target="item"]'));
        this.positionTargets.forEach((input, index) => { input.value = index; });
        // Moving an element in the DOM takes the focus away from it.
        button.focus();
    }
}
