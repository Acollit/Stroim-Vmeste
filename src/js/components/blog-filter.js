// Применяет выбранную тему из URL к карточкам и чипам статического блога.
(function () {
  function filterBlog(wrap, slug, hidePagination = true) {
    const items = wrap.querySelectorAll('[data-blog-article]');

    items.forEach((item) => {
      const cats = (item.dataset.categories || '').split(',').filter(Boolean);
      const isFeatured = item.classList.contains('featured-article');
      const show = (!slug || cats.includes(slug)) && (!isFeatured || !slug);
      item.hidden = !show;
    });

    const empty = wrap.querySelector('[data-blog-empty]');
    if (empty) {
      const visible = Array.from(items).some((item) => !item.hidden);
      empty.hidden = visible;
    }

    const pagination = wrap.querySelector('[data-blog-pagination]');
    if (pagination) {
      pagination.hidden = Boolean(slug) && hidePagination;
    }
  }

  document.querySelectorAll('[data-blog-filter-wrap]').forEach((wrap) => {
    const slug = new URLSearchParams(window.location.search).get('topic') || '';
    const selectedChip = Array.from(wrap.querySelectorAll('[data-blog-filter]'))
      .find((chip) => (chip.dataset.blogFilter || '') === slug);

    if (!selectedChip) return;

    wrap.querySelectorAll('[data-blog-filter]').forEach((chip) => {
      chip.classList.toggle('chips__item--active', chip === selectedChip);
    });

    filterBlog(wrap, slug, !wrap.hasAttribute('data-blog-server-filtered'));
  });

  document.addEventListener('click', (event) => {
    const chip = event.target.closest('[data-blog-filter]');
    if (!chip) return;

    const wrap = chip.closest('[data-blog-filter-wrap]');
    if (!wrap) return;

    if (chip.tagName === 'A') return;

    event.preventDefault();

    wrap.querySelectorAll('[data-blog-filter]').forEach((item) => {
      item.classList.toggle('chips__item--active', item === chip);
    });

    filterBlog(wrap, chip.dataset.blogFilter || '');
  });
})();
