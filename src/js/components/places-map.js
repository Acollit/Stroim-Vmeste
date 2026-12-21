// Интерактивная карта Яндекса с точками магазина и склада (places__map).
// Скрипт API грузится лениво, только когда блок попадает во вьюпорт — карта
// не нужна сразу при заходе на главную и не должна тормозить первый экран.
(function () {
  const roots = document.querySelectorAll('[data-yandex-map]');
  if (!roots.length) return;

  let apiPromise = null;

  const loadYmaps = () => {
    if (apiPromise) return apiPromise;

    apiPromise = new Promise((resolve, reject) => {
      if (window.ymaps) {
        window.ymaps.ready(() => resolve(window.ymaps));
        return;
      }

      const apiKey = window.starterAssets?.yandexMapsApiKey;
      const script = document.createElement('script');
      script.src = 'https://api-maps.yandex.ru/2.1/?lang=ru_RU' + (apiKey ? `&apikey=${encodeURIComponent(apiKey)}` : '');
      script.onload = () => window.ymaps.ready(() => resolve(window.ymaps));
      script.onerror = () => reject(new Error('Не удалось загрузить api-maps.yandex.ru'));
      document.head.appendChild(script);
    });

    return apiPromise;
  };

  const initMap = (ymaps, root) => {
    const canvas = root.querySelector('[data-yandex-map-canvas]');
    if (!canvas) return;

    let points = [];
    try {
      points = JSON.parse(root.dataset.points || '[]');
    } catch (e) {
      return;
    }
    if (!points.length) return;

    const toCoords = (point) => point.coords.split(',').map(Number);

    const map = new ymaps.Map(
      canvas,
      {
        center: toCoords(points[0]),
        zoom: 14,
        controls: ['zoomControl'],
      },
      {
        suppressMapOpenBlock: true,
      }
    );

    // На главной карта — витрина, а не рабочий инструмент: колесо мыши не
    // должно перехватывать скролл страницы при наведении.
    map.behaviors.disable('scrollZoom');

    points.forEach((point) => {
      const placemark = new ymaps.Placemark(
        toCoords(point),
        {
          balloonContentHeader: point.label,
          balloonContentBody: point.address,
          hintContent: `${point.label} — ${point.address}`,
        },
        {
          preset: 'islands#redDotIconWithCaption',
          iconCaptionMaxWidth: '200',
        }
      );
      map.geoObjects.add(placemark);
    });

    if (points.length > 1) {
      map.setBounds(map.geoObjects.getBounds(), {
        checkZoomRange: true,
        zoomMargin: 48,
      });
    }

    root.classList.add('places__map--ready');
  };

  const bootMap = (root) => {
    loadYmaps()
      .then((ymaps) => initMap(ymaps, root))
      .catch(() => {
        // Карта не загрузилась (сеть/блокировщик) — остаётся декоративный
        // фон блока и ссылка «Открыть на Яндекс.Картах», сайт не ломается.
      });
  };

  if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver(
      (entries, obs) => {
        entries.forEach((entry) => {
          if (!entry.isIntersecting) return;
          obs.unobserve(entry.target);
          bootMap(entry.target);
        });
      },
      { rootMargin: '200px' }
    );

    roots.forEach((root) => observer.observe(root));
  } else {
    roots.forEach(bootMap);
  }
})();
