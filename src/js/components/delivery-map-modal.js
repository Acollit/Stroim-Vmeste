// Модалка «Доставка по городу Иваново» — 1:1 по логике авторского
// калькулятора (Калькулятор_доставки_и_подъема_Иваново_v4.html): зоны по
// прямой от точки отправки с допуском 15%, маршрут по дорогам дальше зон
// через OSRM, фиксированные районы. Раздел «Подъём материалов» и PDF-отчёт
// из исходного калькулятора убраны по просьбе заказчика. Карта — Leaflet +
// OpenStreetMap + Nominatim (без API-ключа, в отличие от Яндекс.Карт, у
// которых ключ на этом сайте не заработал), тайлы — CartoDB Voyager вместо
// стандартного OSM-стиля. Открывается по клику на карточку способа доставки,
// помеченную data-shipping-map="1" (см. woocommerce/cart/cart-shipping.php) —
// разметка способов доставки перерисовывается WooCommerce через AJAX, поэтому
// слушаем клики делегированно на document, а не вешаем обработчик на
// конкретные узлы. Стоимость доставки подтверждает и сохраняет в сессию
// сервер (inc/city-delivery.php, starter_ajax_city_delivery_quote) и реально
// применяет её к заказу.
const modal = document.getElementById('delivery-map-modal');

if (modal) {
  const cfg = window.starterCityDelivery || {};
  // wp_localize_script приводит скалярные значения верхнего уровня к строкам
  // (PHP WP_Scripts::localize()) — без Number() "1 + TOLERANCE" стало бы
  // конкатенацией строк и ломало сравнение зон.
  const ORIGIN = [Number(cfg.origin?.lat ?? 57.0047914), Number(cfg.origin?.lon ?? 40.9347027)];
  const ZONES = cfg.zones || [];
  const TOLERANCE = Number(cfg.tolerance ?? 0.15);
  const RATE = Number(cfg.rate ?? 75);
  const OUT_MIN_PRICE = Number(cfg.outMinPrice ?? 0);
  const DISTRICTS = cfg.districts || [];
  const CITY = 'Иваново';
  const OBLAST = { s: 56.3, n: 57.8, w: 39.1, e: 42.8 };

  const canvas = modal.querySelector('[data-address-map-canvas]');
  const searchInput = modal.querySelector('[data-address-map-search]');
  const searchBtn = modal.querySelector('[data-address-map-search-btn]');
  const districtSelect = modal.querySelector('[data-address-map-district]');
  const resultEl = modal.querySelector('[data-address-map-result]');
  const confirmBtn = modal.querySelector('[data-address-map-confirm]');
  const resetBtn = modal.querySelector('[data-reset-calc]');
  const totalDeliveryEl = modal.querySelector('[data-total-delivery]');
  const totalGrandEl = modal.querySelector('[data-total-grand]');

  const fmt = (n) => Number(n || 0).toLocaleString('ru-RU') + ' ₽';
  const km1 = (n) => n.toFixed(1).replace('.', ',');

  let leafletPromise = null;
  let map = null;
  let pin = null;
  let routeLayer = null;
  let reqId = 0;
  let pending = null; // { lat, lon, address } | { district: index }
  let deliveryPrice = 0;
  let deliveryInfo = null;

  const loadLeaflet = () => {
    if (leafletPromise) return leafletPromise;

    leafletPromise = new Promise((resolve, reject) => {
      if (window.L) {
        resolve(window.L);
        return;
      }

      const link = document.createElement('link');
      link.rel = 'stylesheet';
      link.href = 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.css';
      document.head.appendChild(link);

      const script = document.createElement('script');
      script.src = 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.js';
      script.onload = () => resolve(window.L);
      script.onerror = () => reject(new Error('Не удалось загрузить Leaflet'));
      document.head.appendChild(script);
    });

    return leafletPromise;
  };

  const setResultHtml = (html) => {
    resultEl.innerHTML = html;
  };

  const clearRoute = () => {
    if (routeLayer) {
      map.removeLayer(routeLayer);
      routeLayer = null;
    }
  };

  const haversineKm = (lat, lon) => {
    const R = 6371;
    const p = Math.PI / 180;
    const a =
      Math.sin(((lat - ORIGIN[0]) * p) / 2) ** 2 +
      Math.cos(ORIGIN[0] * p) * Math.cos(lat * p) * Math.sin(((lon - ORIGIN[1]) * p) / 2) ** 2;
    return 2 * R * Math.asin(Math.sqrt(a));
  };

  const zoneForDistance = (d) => {
    const idx = ZONES.filter((z) => z.km * (1 + TOLERANCE) < d).length;
    return idx >= ZONES.length ? null : { zone: ZONES[idx].km, price: ZONES[idx].price, byTolerance: d > ZONES[idx].km };
  };

  const disableConfirm = () => {
    confirmBtn.disabled = true;
  };

  // --- Итог доставки, как updateTotal() в калькуляторе (без подъёма) ---
  const updateTotal = () => {
    totalDeliveryEl.textContent = fmt(deliveryPrice);
    totalGrandEl.textContent = fmt(deliveryPrice);
  };

  // --- Доставка: зоны/допуск/маршрут/районы, 1:1 с show()/routeDelivery() ---
  const placePin = (lat, lon) => {
    if (pin) map.removeLayer(pin);
    pin = window.L.circleMarker([lat, lon], { radius: 8, color: '#d93025', fillOpacity: 0.9 }).addTo(map);
  };

  const showPoint = (lat, lon, label, my) => {
    const d = haversineKm(lat, lon);
    const zone = zoneForDistance(d);
    const head = `<div>${label}</div><div>По прямой: <b>${km1(d)} км</b></div>`;

    if (zone) {
      pending = { lat, lon, address: label };
      deliveryPrice = zone.price;
      deliveryInfo = { label, straight: d, zone: zone.zone, tol: zone.byTolerance };
      setResultHtml(
        head +
          `<div>Зона: до ${zone.zone} км</div><div class="delivery-map-modal__price">${fmt(zone.price)}</div>` +
          (zone.byTolerance ? '<div class="delivery-map-modal__warn">Выбрана с учётом допуска 15%</div>' : '')
      );
      confirmBtn.disabled = false;
      updateTotal();
      return;
    }

    pending = null;
    deliveryPrice = 0;
    deliveryInfo = { label, straight: d };
    disableConfirm();
    updateTotal();
    setResultHtml(head + '<div class="delivery-map-modal__muted">Дальше зон города — строю маршрут по дорогам…</div>');
    routeDelivery(lat, lon, label, head, my);
  };

  async function routeDelivery(lat, lon, label, head, my) {
    try {
      const url = `https://router.project-osrm.org/route/v1/driving/${ORIGIN[1]},${ORIGIN[0]};${lon},${lat}?overview=full&geometries=geojson`;
      const data = await (await fetch(url)).json();
      if (my !== reqId) return;
      if (data.code !== 'Ok' || !data.routes.length) throw new Error('no route');

      const route = data.routes[0];
      const km = route.distance / 1000;
      const price = Math.max(OUT_MIN_PRICE, Math.round(km * RATE));

      clearRoute();
      routeLayer = window.L.geoJSON(route.geometry, { style: { color: '#23753a', weight: 4, opacity: 0.85 } }).addTo(map);
      map.fitBounds(routeLayer.getBounds(), { paddingTopLeft: [20, 40], paddingBottomRight: [40, 40] });

      pending = { lat, lon, address: label };
      deliveryPrice = price;
      deliveryInfo.roadKm = km;
      setResultHtml(head + `<div>По дорогам: <b>${km1(km)} км</b> × ${RATE} ₽</div><div class="delivery-map-modal__price">${fmt(price)}</div>`);
      confirmBtn.disabled = false;
      updateTotal();
    } catch (e) {
      if (my !== reqId) return;
      pending = null;
      disableConfirm();
      setResultHtml(
        head +
          '<div class="delivery-map-modal__warn">Не удалось построить маршрут</div><div class="delivery-map-modal__muted">Нужен интернет, сервис маршрутов может быть занят. Стоимость уточнит менеджер после оформления заказа.</div>'
      );
    }
  }

  async function nominatim(q) {
    const url =
      'https://nominatim.openstreetmap.org/search?format=json&limit=1&accept-language=ru&countrycodes=ru&bounded=1&viewbox=' +
      `${OBLAST.w},${OBLAST.n},${OBLAST.e},${OBLAST.s}&q=${encodeURIComponent(q)}`;
    return await (await fetch(url)).json();
  }

  async function nominatimReverse(lat, lon) {
    const url = `https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lon}&zoom=18&accept-language=ru`;
    return await (await fetch(url)).json();
  }

  const geocodeQuery = async (query) => {
    if (!query.trim()) return;
    const my = ++reqId;
    setResultHtml('<div class="delivery-map-modal__muted">Ищу адрес…</div>');
    try {
      const low = query.toLowerCase();
      let data = [];
      if (!query.includes(',') && !low.includes(CITY.toLowerCase())) data = await nominatim(`${CITY}, ${query}`);
      if (!data.length) data = await nominatim(query + (low.includes('област') ? '' : ', Ивановская область'));
      if (my !== reqId) return;
      if (!data.length) {
        setResultHtml(
          '<div class="delivery-map-modal__warn">Адрес не найден</div><div class="delivery-map-modal__muted">Для области пишите с населённым пунктом: «Шуя, Ленина 5». Или выберите точку на карте.</div>'
        );
        return;
      }
      const lat = parseFloat(data[0].lat);
      const lon = parseFloat(data[0].lon);
      const label = data[0].display_name.split(',').slice(0, 3).join(',');
      searchInput.value = label;
      map.setView([lat, lon], 15);
      clearRoute();
      districtSelect.value = '';
      placePin(lat, lon);
      showPoint(lat, lon, label, my);
    } catch (e) {
      if (my !== reqId) return;
      setResultHtml('<div class="delivery-map-modal__warn">Не удалось выполнить поиск</div><div class="delivery-map-modal__muted">Проверьте интернет или выберите точку на карте.</div>');
    }
  };

  // Клик по карте: сразу переставляем булавку и показываем «Определяю
  // адрес…», затем асинхронно получаем настоящий адрес точки через обратное
  // геокодирование Nominatim (вместо статичной подписи «Выбрана точка на
  // карте») — reqId защищает от гонки, если пользователь успел кликнуть по
  // новой точке до того, как пришёл ответ на предыдущий клик.
  const handleMapClick = async (lat, lon) => {
    const my = ++reqId;
    clearRoute();
    districtSelect.value = '';
    placePin(lat, lon);
    searchInput.value = '';
    setResultHtml('<div class="delivery-map-modal__muted">Определяю адрес…</div>');

    let label = 'Точка на карте';
    try {
      const data = await nominatimReverse(lat, lon);
      if (my !== reqId) return;
      if (data?.display_name) {
        label = data.display_name.split(',').slice(0, 4).join(',');
        searchInput.value = label;
      }
    } catch (e) {
      if (my !== reqId) return;
    }

    showPoint(lat, lon, label, my);
  };

  const selectDistrict = (index) => {
    reqId++;
    clearRoute();
    if (pin) {
      map.removeLayer(pin);
      pin = null;
    }

    if (index === '' || index === null) {
      pending = null;
      deliveryPrice = 0;
      deliveryInfo = null;
      disableConfirm();
      setResultHtml('<div class="delivery-map-modal__muted">Кликните по карте или найдите адрес.</div>');
      updateTotal();
      return;
    }

    const district = DISTRICTS[Number(index)];
    if (!district) return;

    pending = { district: Number(index) };
    deliveryPrice = district.price;
    deliveryInfo = { district: district.name };
    searchInput.value = '';
    setResultHtml(
      `<div>Район: <b>${district.name}</b></div><div class="delivery-map-modal__price">${fmt(district.price)}</div><div class="delivery-map-modal__muted">Фиксированная цена района.</div>`
    );
    confirmBtn.disabled = false;
    updateTotal();
  };

  const drawZones = (L) => {
    ZONES.forEach((z) => {
      L.circle(ORIGIN, { radius: z.km * 1000, color: '#1677d2', weight: 2, fill: false }).addTo(map);
      L.circle(ORIGIN, {
        radius: z.km * (1 + TOLERANCE) * 1000,
        color: '#e8710a',
        weight: 1,
        dashArray: '5,6',
        fill: false,
      }).addTo(map);
    });
  };

  const initMap = (L) => {
    if (map) return;

    // attributionControl: false — убирает плашку "Leaflet | © OpenStreetMap"
    // поверх карты (мешала в маленькой модалке); сама подпись источника
    // данных вынесена статическим текстом под картой в delivery-map-modal.php
    // — требование лицензии OSM соблюдено, просто не поверх тайлов.
    map = L.map(canvas, { attributionControl: false }).setView(ORIGIN, 12);
    // Стандартные тайлы OpenStreetMap — единственный надёжный вариант без
    // API-ключа: и Яндекс.Карты (ключ не заработал), и CartoDB (теперь тоже
    // требует ключ — "API KEY REQUIRED" прямо на тайлах) отпали.
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(map);
    L.marker(ORIGIN).addTo(map).bindTooltip('Точка отправки');
    drawZones(L);
    map.on('click', (e) => handleMapClick(e.latlng.lat, e.latlng.lng));
  };

  const openMapModal = () => {
    window.starterModal?.open(modal);

    loadLeaflet()
      .then((L) => {
        initMap(L);
        // Карта инициализируется в модалке, которая до открытия имела
        // нулевой размер — без пересчёта она рисуется неправильно.
        setTimeout(() => map.invalidateSize(), 0);
      })
      .catch(() => setResultHtml('<div class="delivery-map-modal__warn">Не удалось загрузить карту</div><div class="delivery-map-modal__muted">Укажите адрес через поиск или фиксированный район.</div>'));
  };

  document.addEventListener('click', (event) => {
    const label = event.target.closest('label[data-shipping-map]');
    if (!label) return;

    // Клик по label сам отмечает радио способа доставки — проверяем в
    // следующем тике, что способ действительно выбран.
    requestAnimationFrame(() => {
      const input = document.getElementById(label.getAttribute('for'));
      if (input && input.checked) openMapModal();
    });
  });

  searchBtn?.addEventListener('click', () => geocodeQuery(searchInput.value));
  searchInput?.addEventListener('keydown', (event) => {
    if (event.key === 'Enter') {
      event.preventDefault();
      geocodeQuery(searchInput.value);
    }
  });
  districtSelect?.addEventListener('change', (event) => selectDistrict(event.target.value));

  resetBtn?.addEventListener('click', () => {
    reqId++;
    clearRoute();
    if (pin) {
      map?.removeLayer(pin);
      pin = null;
    }
    pending = null;
    deliveryPrice = 0;
    deliveryInfo = null;
    searchInput.value = '';
    districtSelect.value = '';
    disableConfirm();
    setResultHtml('<div class="delivery-map-modal__muted">Кликните по карте или найдите адрес.</div>');
    updateTotal();
    map?.setView(ORIGIN, 12);
  });

  confirmBtn?.addEventListener('click', () => {
    if (!pending || !cfg.ajaxUrl) return;

    confirmBtn.disabled = true;
    confirmBtn.textContent = 'Считаю…';

    const body = new URLSearchParams({ action: 'starter_city_delivery_quote', nonce: cfg.nonce || '' });
    if ('district' in pending) {
      body.set('district', String(pending.district));
    } else {
      body.set('lat', String(pending.lat));
      body.set('lon', String(pending.lon));
      body.set('address', pending.address || '');
    }

    fetch(cfg.ajaxUrl, { method: 'POST', body })
      .then((r) => r.json())
      .then((res) => {
        if (!res.success) {
          setResultHtml(`<div class="delivery-map-modal__warn">${res.data?.message || 'Не удалось подтвердить адрес'}</div>`);
          confirmBtn.textContent = 'Выбрать этот адрес';
          confirmBtn.disabled = false;
          return;
        }

        const addressField = document.getElementById('billing_address_1');
        const cityField = document.getElementById('billing_city');
        const address = res.data.address || res.data.label || '';

        if (addressField && address) {
          addressField.value = address;
          addressField.dispatchEvent(new Event('change', { bubbles: true }));
        }
        if (cityField && !cityField.value) {
          cityField.value = 'Иваново';
          cityField.dispatchEvent(new Event('change', { bubbles: true }));
        }

        window.starterModal?.close(modal);
        confirmBtn.textContent = 'Выбрать этот адрес';
        confirmBtn.disabled = false;

        if (window.jQuery) {
          window.jQuery(document.body).trigger('update_checkout');
        }
      })
      .catch(() => {
        setResultHtml('<div class="delivery-map-modal__warn">Не удалось подтвердить адрес</div><div class="delivery-map-modal__muted">Проверьте интернет и попробуйте ещё раз.</div>');
        confirmBtn.textContent = 'Выбрать этот адрес';
        confirmBtn.disabled = false;
      });
  });

  updateTotal();
}
