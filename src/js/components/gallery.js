// Галерея товара: клик по миниатюре меняет главное фото
(function () {
  document.querySelectorAll('[data-gallery]').forEach((gallery) => {
    const thumbs = gallery.querySelectorAll('[data-gallery-thumb]');
    const mainImage = gallery.querySelector('[data-gallery-image]');

    if (!mainImage) return;

    thumbs.forEach((thumb) => {
      thumb.addEventListener('click', () => {
        const full = thumb.dataset.full;
        const alt = thumb.dataset.alt;

        if (full) mainImage.setAttribute('src', full);
        if (alt) mainImage.setAttribute('alt', alt);

        thumbs.forEach((t) => t.classList.remove('gallery__thumb--active'));
        thumb.classList.add('gallery__thumb--active');
      });
    });
  });
})();
