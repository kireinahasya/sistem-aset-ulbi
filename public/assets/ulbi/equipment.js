document.querySelectorAll('[data-equipment-photo]').forEach((photo) => {
    const image = photo.querySelector('img');
    if (!image) return;

    const fallback = () => {
        image.hidden = true;
        const placeholder = photo.querySelector('.equipment-photo-placeholder');
        if (placeholder) placeholder.hidden = false;
        const label = photo.querySelector('.equipment-photo-label');
        if (label) label.hidden = true;
        const credit = photo.closest('.directory-gallery')?.querySelector('[data-equipment-credit]');
        if (credit) credit.hidden = true;
    };

    image.addEventListener('error', fallback);
    if (image.complete && !image.naturalWidth) fallback();
});
