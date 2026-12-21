// AJAX-фильтрация и пагинация каталога (archive-product.php в WP-теме).
// Прогрессивное улучшение: без этого скрипта форма фильтров и ссылки
// пагинации/категорий работают как обычные GET-ссылки с перезагрузкой
// страницы — так же, как раньше. `window.starterCatalog` (ajaxUrl + nonce)
// печатается темой только на страницах каталога (см. inc/catalog-ajax.php),
// поэтому на статичной Vite-сборке (localhost:5173) этот блок ничего не делает.
(function () {
  const form = document.querySelector('[data-catalog-form]');
  const resultsEl = document.querySelector('[data-catalog-results]');

  if (!form || !resultsEl || typeof window.starterCatalog === 'undefined') return;

  const { ajaxUrl, nonce } = window.starterCatalog;

  // Текущие параметры формы (цена/наличие/бренд/сортировка/paged берётся
  // отдельно для пагинации) — basовые данные для AJAX-запроса.
  function formToParams() {
    const params = new URLSearchParams();
    new FormData(form).forEach((value, key) => {
      if (value !== '') params.append(key, value);
    });
    return params;
  }

  function syncFormFields(params) {
    form.querySelectorAll('input[type="text"], input[type="number"]').forEach((field) => {
      field.value = params.get(field.name) || '';
    });
    form.querySelectorAll('input[type="checkbox"]').forEach((field) => {
      field.checked = params.getAll(field.name).includes(field.value);
    });
    form.querySelectorAll('select').forEach((field) => {
      field.value = params.get(field.name) || field.options[0]?.value || '';
    });
    const catField = form.querySelector('input[name="product_cat"]');
    if (catField) catField.value = params.get('product_cat') || '';
  }

  function syncChips(catSlug, chipsHtml) {
    // Чипы категорий подменяются целиком (а не просто ставится --active на
    // старых элементах) — у новой категории может быть другой набор
    // подкатегорий 2 уровня (см. starter_render_catalog_chips в
    // inc/catalog-ajax.php), набор элементов меняется, не только активность.
    const chipsArea = document.querySelector('[data-catalog-chips-area]');
    if (chipsArea && typeof chipsHtml === 'string') {
      chipsArea.outerHTML = chipsHtml;
      window.starterInitChipsCollapse?.();
    }

    // «Сбросить всё» всегда должна вести на текущую категорию (или на весь
    // каталог, если категории нет) — после AJAX-переключения категории её
    // href/data-catalog-cat, выставленные PHP при первой загрузке, устарели.
    const resetLink = document.querySelector('[data-catalog-reset-link]');
    if (resetLink) {
      resetLink.dataset.catalogCat = catSlug;
      const matchedChip = [...document.querySelectorAll('.chips__item[data-catalog-cat]')]
        .find((chip) => (chip.dataset.catalogCat || '') === catSlug);
      if (matchedChip) resetLink.href = matchedChip.href;
    }
  }

  function applyPayload(data, params) {
    resultsEl.innerHTML = data.html;
    document.querySelectorAll('[data-catalog-count]').forEach((el) => { el.textContent = data.count; });
    document.querySelectorAll('[data-catalog-heading]').forEach((el) => {
      el.textContent = data.heading;
      el.hidden = !data.hasActiveFilters;
    });
    document.querySelectorAll('[data-catalog-title]').forEach((el) => { el.textContent = data.title; });
    document.querySelectorAll('[data-catalog-desc]').forEach((el) => { el.textContent = data.description || ''; });
    syncChips(params.get('product_cat') || '', data.chipsHtml);

    // Обёртка [data-selected-filters-area] всегда в разметке (даже когда
    // фильтров нет — тогда просто пустая), чтобы было во что подставить
    // innerHTML, если фильтр появился уже после AJAX-запроса.
    const selectedFiltersArea = document.querySelector('[data-selected-filters-area]');
    if (selectedFiltersArea && typeof data.selectedFiltersHtml === 'string') {
      selectedFiltersArea.innerHTML = data.selectedFiltersHtml;
    }

    // Сами группы фильтров (бренд/цвет/и т. п.) — набор и доступные значения
    // зависят от категории/уже применённых фильтров, поэтому подменяются
    // целиком новым HTML с сервера, а не просто перекрашиваются чекбоксы.
    const attributeFiltersArea = document.querySelector('[data-catalog-attribute-filters]');
    if (attributeFiltersArea && typeof data.attributeFiltersHtml === 'string') {
      attributeFiltersArea.innerHTML = data.attributeFiltersHtml;
      window.starterInitAccordion?.(attributeFiltersArea);
    }
  }

  // Счётчик запросов — на быстрый переход «вперёд» и сразу «назад» (или
  // два клика по чипам подряд) мог прилететь более медленный устаревший
  // ответ ПОСЛЕ свежего и перезаписать chips/результаты данными уже
  // неактуального запроса (например, пустые chipsHtml от категории без
  // подкатегорий поверх только что отрисованных чипов родителя). Применяем
  // только ответ последнего отправленного запроса, остальные отбрасываем.
  let latestRequestId = 0;

  // params — параметры страницы каталога (как в адресной строке, без action/nonce).
  // pathname — реальный путь страницы (для переключения категории это путь
  // термина, например /product-category/doors-hardware/ — чтобы адресная
  // строка и перезагрузка без JS вели на тот же контент, а не на несуществующий
  // query-параметр на старом пути).
  async function fetchCatalog(params, { push = true, syncForm = false, pathname = window.location.pathname } = {}) {
    const requestId = ++latestRequestId;
    resultsEl.classList.add('catalog-results--loading');

    const ajaxTarget = new URL(ajaxUrl, window.location.origin);
    ajaxTarget.search = params.toString();
    ajaxTarget.searchParams.set('action', 'starter_filter_products');
    ajaxTarget.searchParams.set('nonce', nonce);

    try {
      const response = await fetch(ajaxTarget.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
      const payload = await response.json();

      if (requestId !== latestRequestId) return false; // устарел — пришёл не последним

      if (!payload || !payload.success) throw new Error('catalog ajax failed');

      if (syncForm) syncFormFields(params);
      applyPayload(payload.data, params);

      if (push) {
        const displayParams = new URLSearchParams(params);
        displayParams.delete( 'product_cat' ); // в URL категория — часть пути, не query
        const search = displayParams.toString();
        // Слаг категории и полные параметры кладём прямо в state — на popstate
        // восстанавливаем их оттуда, а не пытаемся угадать по чипам в DOM
        // (чипы на экране — это только подкатегории ТЕКУЩЕЙ категории, там
        // может не быть ни самой целевой категории, ни вообще никаких чипов,
        // из-за чего «назад»/«вперёд» подменяли контент на весь каталог при
        // сохранённом в адресной строке URL категории).
        window.history.pushState(
          { starterCatalog: true, slug: params.get( 'product_cat' ) || '', params: params.toString() },
          '',
          `${pathname}${search ? `?${search}` : ''}`
        );
      }

      resultsEl.scrollIntoView({ behavior: 'smooth', block: 'start' });

      return true;
    } catch (error) {
      return false;
    } finally {
      if (requestId === latestRequestId) resultsEl.classList.remove('catalog-results--loading');
    }
  }

  // Отправка формы фильтров (цена/наличие/бренд) и автосабмит сортировки/размера страницы
  form.addEventListener('submit', (event) => {
    event.preventDefault();
    fetchCatalog(formToParams());
  });

  form.querySelectorAll('[data-filter-autosubmit]').forEach((field) => {
    field.addEventListener('change', () => fetchCatalog(formToParams()));
  });

  // Категория (чипы) и «Сбросить всё» — оба сбрасывают все фильтры/сортировку
  // и переключают только product_cat, как и обычная ссылка без JS
  document.addEventListener('click', (event) => {
    const pageLink = event.target.closest('.pagination__item');
    if (pageLink && resultsEl.contains(pageLink)) {
      event.preventDefault();
      const params = formToParams();
      params.set('paged', pageLink.dataset.paged || '1');
      fetchCatalog(params);
      return;
    }

    const catLink = event.target.closest('[data-catalog-cat]');
    if (catLink) {
      event.preventDefault();
      const slug = catLink.dataset.catalogCat || '';
      const params = new URLSearchParams();
      if (slug) params.set('product_cat', slug);
      fetchCatalog(params, { syncForm: true, pathname: catLink.pathname });
      return;
    }

    // Чипы «активных фильтров» и «Сбросить фильтры» — ссылки на текущую
    // страницу каталога с уже пересчитанными на сервере query-параметрами
    // (см. starter_render_selected_filters в inc/catalog-ajax.php), просто
    // переходим на них через fetchCatalog вместо обычной перезагрузки.
    const filterLink = event.target.closest('[data-catalog-filter-link]');
    if (filterLink) {
      event.preventDefault();
      const url = new URL(filterLink.href);
      fetchCatalog(new URLSearchParams(url.search), { syncForm: true, pathname: url.pathname });
    }
  });

  // Начальная запись истории (прямой заход на страницу) тоже должна нести
  // state — иначе «назад» до неё (event.state === null) не даст fetchCatalog
  // параметров для восстановления.
  window.history.replaceState(
    { starterCatalog: true, slug: form.querySelector('input[name="product_cat"]')?.value || '', params: formToParams().toString() },
    '',
    window.location.href
  );

  // Назад/вперёд в истории браузера — слаг категории и параметры читаем из
  // state, записанного в fetchCatalog() при переходе, а не ищем по чипам в
  // DOM: на экране в любой момент — только подкатегории ТЕКУЩЕЙ категории
  // (см. starter_render_catalog_chips), целевой категории из истории среди
  // них может не быть вовсе (или чипов не быть вообще), из-за чего раньше
  // переход «назад»/«вперёд» подменял контент на весь каталог при
  // сохранённом в адресной строке URL категории.
  window.addEventListener('popstate', (event) => {
    if (!event.state?.starterCatalog) {
      window.location.reload();
      return;
    }

    const params = new URLSearchParams(event.state.params || '');
    if (event.state.slug) params.set('product_cat', event.state.slug);
    fetchCatalog(params, { push: false, syncForm: true });
  });
})();
