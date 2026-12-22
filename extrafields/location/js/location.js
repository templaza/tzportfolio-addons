/**
 * TZ Portfolio, field Location: finds the coordinates of an address when the button is pressed.
 */
document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-tz-location] button.btn-secondary');

    if (!button) {
        return;
    }

    const box = button.closest('[data-tz-location]');
    const input = (name) => box.querySelector(`input[name$="[${name}]"]`);
    const status = box.querySelector('[role="status"]');
    const address = input('address').value.trim();

    if (!address) {
        input('address').focus();
        return;
    }

    button.disabled = true;
    status.textContent = '';

    try {
        const answer = await fetch('https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&q=' + encodeURIComponent(address));

        if (!answer.ok) {
            throw new Error(answer.status);
        }

        const [place] = await answer.json();

        if (place) {
            input('lat').value = Number(place.lat).toFixed(6);
            input('lng').value = Number(place.lon).toFixed(6);
            status.textContent = place.display_name;
        } else {
            status.textContent = box.dataset.none;
        }
    } catch (error) {
        status.textContent = box.dataset.error;
    }

    button.disabled = false;
});
