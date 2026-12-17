import { Controller } from '@hotwired/stimulus';

/*
 * Connects the coordinate fields of the business form with a map.
 * A click on the map or a drag of the marker fills the fields, and typing in the fields moves the marker.
 */
export default class extends Controller {
    static targets = ['latitude', 'longitude'];

    connectMap({ detail: { map, L } }) {
        this.map = map;
        this.L = L;
        map.on('click', (event) => this.write(event.latlng));
        this.read();
    }

    read() {
        const latitude = this.parse(this.latitudeTarget, 90);
        const longitude = this.parse(this.longitudeTarget, 180);

        if (latitude === null || longitude === null) {
            this.marker?.remove();
            this.marker = null;

            return;
        }

        this.placeMarker([latitude, longitude]);
        this.map.panTo([latitude, longitude]);
    }

    write(position) {
        // The map repeats itself to the left and right, where the longitude is beyond 180 degrees.
        const { lat, lng } = position.wrap();
        this.latitudeTarget.value = lat.toFixed(6);
        this.longitudeTarget.value = lng.toFixed(6);
        this.placeMarker([lat, lng]);
    }

    placeMarker(position) {
        if (this.marker) {
            this.marker.setLatLng(position);

            return;
        }

        this.marker = this.L.marker(position, { draggable: true }).addTo(this.map);
        this.marker.on('dragend', () => this.write(this.marker.getLatLng()));
    }

    parse(input, limit) {
        // German and Spanish use a decimal comma.
        const value = input.value.trim().replace(',', '.');

        return value === '' || !(Math.abs(Number(value)) <= limit) ? null : Number(value);
    }
}
