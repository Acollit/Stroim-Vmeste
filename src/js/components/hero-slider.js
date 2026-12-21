// Hero-слайдер: точки, стрелки, свайп мышью/тачем
(function () {
  document.querySelectorAll('[data-hero-slider]').forEach((root) => {
    const viewport = root.querySelector('[data-hero-viewport]');
    const track = root.querySelector('[data-hero-track]');
    const slides = Array.from(root.querySelectorAll('[data-hero-slide]'));
    const dots = Array.from(root.querySelectorAll('[data-hero-dot]'));
    const prevBtn = root.querySelector('[data-hero-prev]');
    const nextBtn = root.querySelector('[data-hero-next]');

    if (!viewport || !track || slides.length < 2) return;

    let index = 0;
    let startX = 0;
    let currentX = 0;
    let dragging = false;
    let moved = false;

    const goTo = (next) => {
      index = (next + slides.length) % slides.length;
      track.style.transform = `translateX(-${index * 100}%)`;

      dots.forEach((dot, i) => {
        dot.classList.toggle('hero__dot--active', i === index);
      });
    };

    prevBtn?.addEventListener('click', () => goTo(index - 1));
    nextBtn?.addEventListener('click', () => goTo(index + 1));

    dots.forEach((dot, i) => {
      dot.addEventListener('click', () => goTo(i));
    });

    // Не даём случайному клику по ссылке/кнопке в слайде сработать после свайпа
    const swallowClick = (e) => {
      e.preventDefault();
      e.stopPropagation();
      viewport.removeEventListener('click', swallowClick, true);
    };

    viewport.addEventListener('pointerdown', (e) => {
      if (e.button !== undefined && e.button !== 0) return;

      dragging = true;
      moved = false;
      startX = e.clientX;
      currentX = startX;
      track.style.transition = 'none';
      viewport.setPointerCapture(e.pointerId);
    });

    viewport.addEventListener('pointermove', (e) => {
      if (!dragging) return;

      currentX = e.clientX;
      const delta = currentX - startX;

      if (Math.abs(delta) > 5) moved = true;

      track.style.transform = `translateX(calc(-${index * 100}% + ${delta}px))`;
    });

    const endDrag = () => {
      if (!dragging) return;

      dragging = false;
      track.style.transition = '';

      const delta = currentX - startX;
      const threshold = viewport.clientWidth * 0.15;

      if (delta > threshold) {
        goTo(index - 1);
      } else if (delta < -threshold) {
        goTo(index + 1);
      } else {
        goTo(index);
      }

      if (moved) {
        viewport.addEventListener('click', swallowClick, true);
      }
    };

    viewport.addEventListener('pointerup', endDrag);
    viewport.addEventListener('pointercancel', endDrag);
    viewport.addEventListener('pointerleave', () => {
      if (dragging) endDrag();
    });

    goTo(0);
  });
})();
