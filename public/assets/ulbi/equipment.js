document.querySelectorAll('[data-equipment-photo]').forEach((photo) => {
    const image = photo.querySelector('img');
    if (!image) return;

    const fallback = () => {
        image.hidden = true;
        photo.querySelector('.equipment-photo-placeholder').hidden = false;
        const label = photo.querySelector('.equipment-photo-label');
        if (label) label.hidden = true;
    };

    image.addEventListener('error', fallback);
    if (image.complete && !image.naturalWidth) fallback();
});
