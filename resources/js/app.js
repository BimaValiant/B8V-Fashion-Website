import { bootLookbookStudios } from './lookbook-studio';
import { bootCartDrawer } from './cart-drawer';
import { bootCatalogPolish } from './catalog-polish';

const html = document.documentElement;
const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const desktopQuery = window.matchMedia('(min-width: 1024px)');

const $ = (selector, scope = document) => scope.querySelector(selector);
const $$ = (selector, scope = document) => Array.from(scope.querySelectorAll(selector));

/* -------------------------------------------------------------------------- */
/*  Scroll lock                                                               */
/* -------------------------------------------------------------------------- */

let menuOpen = false;
let searchOpen = false;
let catalogFilterOpen = false;
let mySizeOpen = false;
let reviewModalOpen = false;
let galleryLightboxOpen = false;
let restockModalOpen = false;

function syncScrollLock() {
    html.classList.toggle(
        'no-scroll',
        menuOpen ||
            searchOpen ||
            catalogFilterOpen ||
            mySizeOpen ||
            reviewModalOpen ||
            galleryLightboxOpen ||
            restockModalOpen,
    );
}

/* -------------------------------------------------------------------------- */
/*  Mobile navigation drawer                                                  */
/* -------------------------------------------------------------------------- */

const mobileMenu = $('#mobile-menu');
const menuOpenButton = $('[data-menu-open]');

function setMenu(open, { restoreFocus = true } = {}) {
    if (!mobileMenu || !menuOpenButton) {
        return;
    }

    menuOpen = open;
    mobileMenu.classList.toggle('hidden', !open);
    mobileMenu.hidden = !open;
    menuOpenButton.setAttribute('aria-expanded', String(open));
    syncScrollLock();

    if (open) {
        window.setTimeout(() => {
            const closeButton = $('button[data-menu-close]:not([tabindex="-1"])', mobileMenu);
            closeButton?.focus({ preventScroll: true });
        }, 60);
    } else if (restoreFocus) {
        menuOpenButton.focus({ preventScroll: true });
    }
}

menuOpenButton?.addEventListener('click', () => setMenu(true));

$$('[data-menu-close]').forEach((button) => {
    button.addEventListener('click', () => setMenu(false));
});

$$('[data-menu-link]', mobileMenu ?? document).forEach((link) => {
    link.addEventListener('click', () => {
        setMenu(false, { restoreFocus: false });

        const href = link.getAttribute('href') ?? '';

        if (href.startsWith('#') && href.length > 1) {
            setActiveNav(href.slice(1));
        }
    });
});

desktopQuery.addEventListener('change', (event) => {
    if (event.matches && menuOpen) {
        setMenu(false, { restoreFocus: false });
    }
});

/* -------------------------------------------------------------------------- */
/*  Product search sheet (client-side filtering of the product grid)          */
/* -------------------------------------------------------------------------- */

const searchPanel = $('#search-panel');
const searchOpenButton = $('[data-search-open]');
const searchForm = $('#search-form');
const searchInput = $('#search-input');
const searchResults = $('#search-results');
const searchResultsWrap = $('#search-results-wrap');
const searchSuggestions = $('#search-suggestions');
const searchCount = $('#search-count');
const searchEmpty = $('#search-empty');
const productCards = $$('[data-product-card]');
const searchIndexNode = $('#product-search-index');

let indexedProducts = [];

if (searchIndexNode) {
    try {
        indexedProducts = JSON.parse(searchIndexNode.textContent);
    } catch {
        indexedProducts = [];
    }
}

if (!Array.isArray(indexedProducts) || indexedProducts.length === 0) {
    indexedProducts = productCards.map((card) => ({
        name: card.dataset.name,
        category_label: card.dataset.categoryLabel,
        color: card.dataset.color,
        keywords: card.dataset.keywords ?? '',
        price: card.dataset.price,
        image: card.dataset.image,
        url: '',
    }));
}

const productIndex = indexedProducts.map((product) => ({
    product,
    haystack: `${product.name} ${product.category_label} ${product.color} ${product.keywords ?? ''}`.toLowerCase(),
}));

function setSearch(open) {
    if (!searchPanel || !searchOpenButton) {
        return;
    }

    searchOpen = open;
    searchPanel.classList.toggle('hidden', !open);
    searchPanel.hidden = !open;
    searchOpenButton.setAttribute('aria-expanded', String(open));
    syncScrollLock();

    if (open) {
        searchInput.value = '';
        renderSearchResults('');
        window.setTimeout(() => searchInput?.focus({ preventScroll: true }), 60);
    } else if (searchOpenButton.offsetParent !== null) {
        searchOpenButton.focus({ preventScroll: true });
    }
}

const searchRecentWrap = $('#search-recent');
const searchRecentList = $('#search-recent-list');
const searchAutocomplete = $('#search-autocomplete');
const searchAutocompleteList = $('#search-autocomplete-list');

let recentSlugs = [];

try {
    recentSlugs = JSON.parse($('#recently-viewed-slugs')?.textContent ?? '[]');
} catch {
    recentSlugs = [];
}

function renderRecentlyViewed() {
    if (!searchRecentWrap || !searchRecentList) {
        return;
    }

    const recentProducts = (Array.isArray(recentSlugs) ? recentSlugs : [])
        .map((slug) => indexedProducts.find((product) => product.slug === slug))
        .filter(Boolean)
        .slice(0, 4);

    searchRecentList.replaceChildren();
    searchRecentWrap.classList.toggle('hidden', recentProducts.length === 0);

    recentProducts.forEach((product) => {
        const link = document.createElement('a');
        link.className = 'search-result';
        link.href = product.url || '#';
        link.dataset.recentItem = product.slug;

        const image = document.createElement('img');
        image.src = product.image;
        image.alt = '';
        image.loading = 'lazy';
        image.className = 'search-result-thumb';

        const details = document.createElement('span');
        details.className = 'min-w-0 flex-1';

        const name = document.createElement('span');
        name.className = 'search-result-name';
        name.textContent = product.name;

        details.append(name);

        const price = document.createElement('span');
        price.className = 'search-result-price';
        price.textContent = product.price;

        link.append(image, details, price);
        searchRecentList.append(link);
    });
}

function renderAutocomplete(query) {
    if (!searchAutocomplete || !searchAutocompleteList) {
        return;
    }

    const seen = new Set();
    const suggestions = [];

    productIndex.forEach(({ product }) => {
        const candidates = [product.name, ...(product.keywords ?? '').split(/\s+/)];

        candidates.forEach((candidate) => {
            const label = candidate.trim();
            const lower = label.toLowerCase();

            if (label.length > 2 && lower.startsWith(query) && lower !== query && !seen.has(lower)) {
                seen.add(lower);
                suggestions.push(label);
            }
        });
    });

    searchAutocompleteList.replaceChildren();
    searchAutocomplete.classList.toggle('hidden', suggestions.length === 0);

    suggestions.slice(0, 6).forEach((label) => {
        const chip = document.createElement('button');
        chip.type = 'button';
        chip.dataset.autocompleteItem = label;
        chip.className = 'rounded-full border border-line px-3.5 py-1.5 text-[12.5px] font-medium text-ink/80 transition hover:border-ink hover:text-ink';
        chip.textContent = label;
        chip.addEventListener('click', () => {
            searchInput.value = label;
            searchInput.focus({ preventScroll: true });
            renderSearchResults(label);
        });
        searchAutocompleteList.append(chip);
    });
}

function renderSearchResults(rawQuery) {
    if (!searchResults || !searchInput) {
        return;
    }

    const query = rawQuery.trim().toLowerCase();
    const isSearching = query.length > 0;

    searchSuggestions?.classList.toggle('hidden', isSearching);
    searchResultsWrap?.classList.toggle('hidden', !isSearching);

    if (!isSearching) {
        renderRecentlyViewed();

        return;
    }

    renderAutocomplete(query);

    const matches = productIndex.filter((product) => product.haystack.includes(query));

    searchResults.replaceChildren();
    searchCount.textContent = `${matches.length} produk`;
    searchEmpty?.classList.toggle('hidden', matches.length > 0);

    const fragment = document.createDocumentFragment();

    matches.forEach((match) => {
        const { product } = match;
        const result = document.createElement('a');
        result.className = 'search-result';
        result.href = product.url || '#';

        const image = document.createElement('img');
        image.src = product.image;
        image.alt = '';
        image.loading = 'lazy';
        image.className = 'search-result-thumb';

        const details = document.createElement('span');
        details.className = 'min-w-0 flex-1';

        const meta = document.createElement('span');
        meta.className = 'search-result-meta';
        meta.textContent = `${product.category_label} · ${product.color}`;

        const name = document.createElement('span');
        name.className = 'search-result-name';
        name.textContent = product.name;

        details.append(meta, name);

        const price = document.createElement('span');
        price.className = 'search-result-price';
        price.textContent = product.price;

        result.append(image, details, price);
        result.addEventListener('click', () => setSearch(false));

        fragment.append(result);
    });

    searchResults.append(fragment);
}

searchOpenButton?.addEventListener('click', () => setSearch(true));

$$('[data-search-close]').forEach((button) => {
    button.addEventListener('click', () => setSearch(false));
});

$$('[data-search-suggestion]').forEach((button) => {
    button.addEventListener('click', () => {
        if (!searchInput) {
            return;
        }

        searchInput.value = button.dataset.searchSuggestion;
        searchInput.focus({ preventScroll: true });
        renderSearchResults(searchInput.value);
    });
});

searchInput?.addEventListener('input', () => renderSearchResults(searchInput.value));

searchForm?.addEventListener('submit', (event) => {
    event.preventDefault();
    $('.search-result', searchResults)?.click();
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') {
        return;
    }

    if (menuOpen) {
        setMenu(false);
    }

    if (searchOpen) {
        setSearch(false);
    }

    if (catalogFilterOpen) {
        setCatalogFilter(false);
    }

    if (mySizeOpen) {
        setMySizeModal(false);
    }

    if (reviewModalOpen) {
        setReviewModal(false);
    }

    if (galleryLightboxOpen) {
        setGalleryLightbox(false);
    }

    if (restockModalOpen) {
        setRestockModal(false);
    }
});

/* -------------------------------------------------------------------------- */
/*  Catalog filter popup & sort dropdown                                      */
/* -------------------------------------------------------------------------- */

const catalogFilterPopup = $('#catalog-filter-popup');
const catalogFilterOpenButton = $('[data-catalog-filter-open]');

function setCatalogFilter(open, { restoreFocus = true } = {}) {
    if (!catalogFilterPopup || !catalogFilterOpenButton) {
        return;
    }

    catalogFilterOpen = open;
    catalogFilterPopup.classList.toggle('hidden', !open);
    catalogFilterPopup.hidden = !open;
    catalogFilterOpenButton.setAttribute('aria-expanded', String(open));
    syncScrollLock();

    if (open) {
        window.setTimeout(() => {
            const closeButton = $('button[data-filter-close]:not([tabindex="-1"])', catalogFilterPopup);
            closeButton?.focus({ preventScroll: true });
        }, 60);
    } else if (restoreFocus) {
        catalogFilterOpenButton.focus({ preventScroll: true });
    }
}

catalogFilterOpenButton?.addEventListener('click', () => setCatalogFilter(true));

$$('[data-filter-close]').forEach((button) => {
    button.addEventListener('click', () => setCatalogFilter(false));
});

const sortMenu = $('[data-sort-menu]');
const sortToggle = $('[data-sort-toggle]');
const sortPanel = $('[data-sort-panel]');

function setSortMenu(open) {
    if (!sortToggle || !sortPanel) {
        return;
    }

    sortToggle.setAttribute('aria-expanded', String(open));
    sortPanel.classList.toggle('hidden', !open);
    sortPanel.hidden = !open;
}

sortToggle?.addEventListener('click', () => {
    setSortMenu(sortPanel?.classList.contains('hidden') ?? false);
});

document.addEventListener('click', (event) => {
    if (sortMenu && sortToggle && sortPanel && !sortPanel.hidden && !sortMenu.contains(event.target)) {
        setSortMenu(false);
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && sortPanel && !sortPanel.hidden) {
        setSortMenu(false);
        sortToggle?.focus({ preventScroll: true });
    }
});

/* -------------------------------------------------------------------------- */
/*  Account dropdown (authenticated header)                                   */
/* -------------------------------------------------------------------------- */

$$('[data-account-menu]').forEach((menu) => {
    document.addEventListener('click', (event) => {
        if (menu.open && !menu.contains(event.target)) {
            menu.open = false;
        }
    });

    menu.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && menu.open) {
            menu.open = false;
            $('summary', menu)?.focus({ preventScroll: true });
        }
    });
});

/* -------------------------------------------------------------------------- */
/*  Color swatch switching (product cards & product detail)                   */
/* -------------------------------------------------------------------------- */

function restartSwatchAnimation(image) {
    image.classList.remove('swatch-image-enter');
    void image.offsetWidth;
    image.classList.add('swatch-image-enter');
}

$$('[data-product-card]').forEach((card) => {
    const image = $('[data-card-image]', card);
    const meta = $('[data-card-meta]', card);

    card.addEventListener('click', (event) => {
        const swatch = event.target.closest('[data-swatch]');

        if (!swatch || !card.contains(swatch)) {
            return;
        }

        const color = swatch.dataset.color ?? '';
        const imageSrc = swatch.dataset.image ?? '';

        $$('[data-swatch]', card).forEach((item) => {
            const isActive = item === swatch;

            item.classList.toggle('is-active', isActive);
            item.setAttribute('aria-pressed', String(isActive));
        });

        if (image && imageSrc) {
            image.src = imageSrc;
            restartSwatchAnimation(image);
        }

        if (meta) {
            meta.textContent = `${card.dataset.categoryLabel ?? ''} · ${color}`;
        }

        card.dataset.color = color;

        if (imageSrc) {
            card.dataset.image = imageSrc;
        }
    });
});

const productDetail = $('[data-product-detail]');
const galleryLightbox = $('[data-gallery-lightbox]');
const galleryZoomOpenButton = $('[data-gallery-zoom-open]');
const restockModal = $('[data-restock-modal]');
const restockOpenButton = $('[data-restock-open]');

function setRestockModal(open, { restoreFocus = true } = {}) {
    if (!restockModal) {
        return;
    }

    restockModalOpen = open;
    restockModal.classList.toggle('hidden', !open);
    restockModal.hidden = !open;
    restockOpenButton?.setAttribute('aria-expanded', String(open));
    syncScrollLock();

    if (open) {
        window.setTimeout(() => {
            const emailInput = $('#restock-email', restockModal);
            const closeButton = $('button[data-restock-close]:not([tabindex="-1"])', restockModal);
            (emailInput ?? closeButton)?.focus({ preventScroll: true });
        }, 60);
    } else if (restoreFocus) {
        restockOpenButton?.focus({ preventScroll: true });
    }
}

function setGalleryLightbox(open, { restoreFocus = true } = {}) {
    if (!galleryLightbox) {
        return;
    }

    galleryLightboxOpen = open;
    galleryLightbox.classList.toggle('hidden', !open);
    galleryLightbox.hidden = !open;
    galleryZoomOpenButton?.setAttribute('aria-expanded', String(open));
    syncScrollLock();

    if (open) {
        window.setTimeout(() => {
            const closeButton = $('button[data-gallery-zoom-close]:not([tabindex="-1"])', galleryLightbox);
            closeButton?.focus({ preventScroll: true });
        }, 60);
    } else if (restoreFocus) {
        galleryZoomOpenButton?.focus({ preventScroll: true });
    }
}

if (productDetail) {
    const image = $('[data-product-image]', productDetail);
    const eyebrow = $('[data-product-eyebrow]', productDetail);
    const skuLabel = $('[data-product-sku]', productDetail);
    const skuInput = $('[data-sku-input]', productDetail);
    const colorLabel = $('[data-product-color]', productDetail);
    const stockWrap = $('[data-product-stock]', productDetail);
    const stockText = $('[data-product-stock-text]', productDetail);
    const stockDot = $('[data-product-stock-dot]', productDetail);
    const quantityInput = $('[data-quantity-input]', productDetail);
    const addToCartButton = $('[data-add-to-cart-button]', productDetail);
    const cartCtaGroup = $('[data-cart-cta-group]', productDetail);
    const restockCtaGroup = $('[data-restock-cta-group]', productDetail);
    const restockTriggerLabel = $('[data-restock-trigger-label]', productDetail);
    const restockHint = $('[data-restock-hint]', productDetail);
    const sizeRadios = $$('[data-size-radio]', productDetail);
    const sizeChips = $$('[data-size-chip]', productDetail);
    const stockMatrixNode = $('[data-product-stock-matrix]', productDetail);
    const subscriptionsNode = $('[data-restock-subscriptions]', productDetail);
    const productSlug = productDetail.dataset.productSlug ?? '';
    const productName = productDetail.dataset.productName ?? '';
    const categoryLabel = productDetail.dataset.categoryLabel ?? '';

    const restockModalColor = $('[data-restock-modal-color]', restockModal ?? document);
    const restockModalSize = $('[data-restock-modal-size]', restockModal ?? document);
    const restockSkuInput = $('[data-restock-sku-input]', restockModal ?? document);
    const restockSizeInput = $('[data-restock-size-input]', restockModal ?? document);
    const restockForm = $('[data-restock-form]', restockModal ?? document);
    const restockSubmitButton = $('[data-restock-submit]', restockModal ?? document);
    const restockFeedback = $('[data-restock-feedback]', restockModal ?? document);
    const restockEmailError = $('[data-restock-field-error="email"]', restockModal ?? document);
    const restockEmailInput = $('#restock-email', restockModal ?? document);

    const galleryRoot = $('[data-product-gallery]', productDetail);
    const galleriesNode = $('[data-product-galleries]', productDetail);
    const galleryThumbs = $$('[data-gallery-thumb]', productDetail);
    const galleryCounter = $('[data-gallery-counter]', productDetail);
    const galleryAngleLabel = $('[data-gallery-angle-label]', productDetail);
    const galleryCaption = $('[data-gallery-caption]', productDetail);
    const stage3d = $('[data-product-3d-stage]', productDetail);
    const card3d = $('[data-product-3d-card]', productDetail);
    const toggle3dBtn = $('[data-gallery-3d-toggle]', productDetail);
    const badge3d = $('[data-gallery-3d-badge]', productDetail);
    const deg3dLabel = $('[data-gallery-3d-deg]', productDetail);
    const hud3d = $('[data-gallery-3d-hud]', productDetail);
    const range3d = $('[data-gallery-3d-range]', productDetail);
    const spin3dBtn = $('[data-gallery-3d-spin]', productDetail);
    const spin3dLabel = $('[data-gallery-3d-spin-label]', productDetail);
    const reset3dBtn = $('[data-gallery-3d-reset]', productDetail);

    const lightboxImage = $('[data-lightbox-image]', galleryLightbox ?? document);
    const lightboxCounter = $('[data-lightbox-counter]', galleryLightbox ?? document);
    const lightboxAngle = $('[data-lightbox-angle]', galleryLightbox ?? document);
    const lightboxColor = $('[data-lightbox-color]', galleryLightbox ?? document);
    const lightboxCaption = $('[data-lightbox-caption]', galleryLightbox ?? document);

    let galleriesBySku = {};
    let stockMatrix = {};
    const subscribedSet = new Set();

    if (galleriesNode) {
        try {
            galleriesBySku = JSON.parse(galleriesNode.textContent);
        } catch {
            galleriesBySku = {};
        }
    }

    if (stockMatrixNode) {
        try {
            stockMatrix = JSON.parse(stockMatrixNode.textContent);
        } catch {
            stockMatrix = {};
        }
    }

    if (subscriptionsNode) {
        try {
            const parsedSubscriptions = JSON.parse(subscriptionsNode.textContent);

            if (Array.isArray(parsedSubscriptions)) {
                parsedSubscriptions.forEach((key) => subscribedSet.add(String(key)));
            }
        } catch {
            // Ignore malformed initial state.
        }
    }

    let currentSku = skuInput?.value ?? '';
    let currentColor = colorLabel?.textContent?.trim() ?? '';
    let currentAngleIndex = Number.parseInt(galleryRoot?.dataset.activeIndex ?? '0', 10) || 0;
    let is3dMode = false;
    let is3dSpinning = false;
    let rotation3dY = 0;
    let tilt3dX = 0;
    let spinRafId = null;

    function triggerCardFlip3d() {
        if (!card3d || prefersReducedMotion || is3dMode) {
            return;
        }

        card3d.classList.remove('is-flipping');
        void card3d.offsetWidth;
        card3d.classList.add('is-flipping');
    }

    function apply3dTransform() {
        if (!card3d) return;

        if (!is3dMode) {
            card3d.style.setProperty('--p3d-rx', '0deg');
            card3d.style.setProperty('--p3d-ry', '0deg');
            card3d.style.setProperty('--p3d-tz', '0px');
            return;
        }

        // Keep the front image legible while rotating smoothly ±42deg visually across full 360° scrub
        const visualYaw = Math.sin((rotation3dY * Math.PI) / 180) * 32 + (rotation3dY / 180) * 14;
        card3d.style.setProperty('--p3d-rx', `${tilt3dX.toFixed(2)}deg`);
        card3d.style.setProperty('--p3d-ry', `${visualYaw.toFixed(2)}deg`);
        card3d.style.setProperty('--p3d-tz', '24px');

        const glintX = 50 + (visualYaw / 46) * 35;
        const glintY = 42 - (tilt3dX / 15) * 28;
        card3d.style.setProperty('--p3d-gx', `${glintX.toFixed(1)}%`);
        card3d.style.setProperty('--p3d-gy', `${glintY.toFixed(1)}%`);

        const normalizedDeg = Math.round(rotation3dY);
        if (deg3dLabel) {
            deg3dLabel.textContent = `${normalizedDeg}°`;
        }
        if (range3d && document.activeElement !== range3d) {
            range3d.value = String(normalizedDeg);
        }
    }

    function syncShotFrom3dRotation(deg) {
        const shots = activeGalleryList();
        if (shots.length <= 1) return;

        const positive = ((deg % 360) + 360) % 360;
        const sector = Math.floor((positive / 360) * shots.length) % shots.length;
        if (sector !== currentAngleIndex) {
            currentAngleIndex = sector;
            syncGalleryView({ animate: true, flip3d: false });
        }
    }

    function set3dRotation(deg, { syncShot = true } = {}) {
        rotation3dY = Math.max(-180, Math.min(180, deg));
        apply3dTransform();
        if (syncShot) {
            syncShotFrom3dRotation(rotation3dY);
        }
    }

    function stop3dSpin() {
        is3dSpinning = false;
        if (spinRafId !== null) {
            window.cancelAnimationFrame(spinRafId);
            spinRafId = null;
        }
        spin3dBtn?.setAttribute('aria-pressed', 'false');
        spin3dBtn?.classList.remove('bg-ink', 'text-paper', 'border-ink');
        if (spin3dLabel) {
            spin3dLabel.textContent = 'Putar Otomatis';
        }
    }

    function start3dSpin() {
        if (prefersReducedMotion || !is3dMode) return;
        is3dSpinning = true;
        spin3dBtn?.setAttribute('aria-pressed', 'true');
        spin3dBtn?.classList.add('bg-ink', 'text-paper', 'border-ink');
        if (spin3dLabel) {
            spin3dLabel.textContent = 'Jeda Putar';
        }

        let lastTs = performance.now();
        const step = (now) => {
            if (!is3dSpinning || !is3dMode) return;
            const dt = Math.min(50, now - lastTs);
            lastTs = now;
            let next = rotation3dY + dt * 0.065;
            if (next > 180) next -= 360;
            tilt3dX = Math.sin((next * Math.PI) / 180) * 6;
            set3dRotation(next, { syncShot: true });
            spinRafId = window.requestAnimationFrame(step);
        };
        spinRafId = window.requestAnimationFrame(step);
    }

    function set3dMode(active) {
        is3dMode = active;
        if (!active) {
            stop3dSpin();
            rotation3dY = 0;
            tilt3dX = 0;
        }

        stage3d?.classList.toggle('is-3d-active', active);
        toggle3dBtn?.setAttribute('aria-pressed', String(active));
        toggle3dBtn?.classList.toggle('bg-ink', active);
        toggle3dBtn?.classList.toggle('text-paper', active);
        toggle3dBtn?.classList.toggle('border-ink', active);
        toggle3dBtn?.classList.toggle('bg-paper/95', !active);
        toggle3dBtn?.classList.toggle('text-ink', !active);

        if (badge3d) {
            badge3d.hidden = !active;
            badge3d.classList.toggle('hidden', !active);
            badge3d.classList.toggle('inline-flex', active);
        }

        if (hud3d) {
            hud3d.hidden = !active;
            hud3d.classList.toggle('hidden', !active);
        }

        apply3dTransform();
    }

    function currentSelectedSize() {
        return sizeRadios.find((radio) => radio.checked)?.value ?? null;
    }

    function stockFor(sku, size = null) {
        const entry = stockMatrix[sku];

        if (!entry) {
            return 0;
        }

        if (!size) {
            return Number.parseInt(entry.total ?? 0, 10) || 0;
        }

        return Number.parseInt(entry.sizes?.[size] ?? 0, 10) || 0;
    }

    function syncStockAndRestockUi() {
        const selectedSize = currentSelectedSize();
        const variantTotalStock = stockFor(currentSku, null);
        const effectiveStock = selectedSize ? stockFor(currentSku, selectedSize) : variantTotalStock;
        const isOutOfStock = effectiveStock <= 0;

        sizeChips.forEach((chip) => {
            const chipSize = chip.dataset.sizeChip ?? '';
            const chipStock = stockFor(currentSku, chipSize);
            const soldOutTag = $('[data-size-soldout-tag]', chip);

            chip.classList.toggle('is-out-of-stock', chipStock <= 0);
            soldOutTag?.classList.toggle('hidden', chipStock > 0);
        });

        if (stockWrap) {
            stockWrap.classList.toggle('font-medium', effectiveStock <= 5);
            stockWrap.classList.toggle('text-wine', effectiveStock <= 5);
            stockWrap.classList.toggle('text-stone', effectiveStock > 5);
        }

        if (stockDot) {
            stockDot.classList.toggle('bg-wine', effectiveStock <= 5);
            stockDot.classList.toggle('bg-ink/50', effectiveStock > 5);
        }

        if (stockText) {
            if (isOutOfStock) {
                stockText.textContent = selectedSize && selectedSize !== 'All Size'
                    ? `Stok habis untuk ukuran ${selectedSize} · 0 pcs`
                    : 'Stok habis · 0 pcs';
            } else if (effectiveStock <= 5) {
                stockText.textContent = `Stok terbatas · tersisa ${effectiveStock} pcs`;
            } else {
                stockText.textContent = `Tersedia · ${effectiveStock} pcs`;
            }
        }

        if (cartCtaGroup) {
            cartCtaGroup.classList.toggle('hidden', isOutOfStock);
            cartCtaGroup.hidden = isOutOfStock;
        }

        if (addToCartButton) {
            addToCartButton.disabled = isOutOfStock;
        }

        if (quantityInput) {
            quantityInput.disabled = isOutOfStock;
            quantityInput.max = String(Math.max(1, effectiveStock));

            const currentQuantity = Number.parseInt(quantityInput.value, 10) || 1;

            if (!isOutOfStock && currentQuantity > effectiveStock) {
                quantityInput.value = String(Math.max(1, effectiveStock));
            }
        }

        if (restockCtaGroup) {
            restockCtaGroup.classList.toggle('hidden', !isOutOfStock);
            restockCtaGroup.hidden = !isOutOfStock;
        }

        const fallbackSize = selectedSize ?? sizeRadios[0]?.value ?? '';
        const subscriptionKey = `${productSlug}|${currentSku}|${fallbackSize}`;
        const isSubscribed = fallbackSize !== '' && subscribedSet.has(subscriptionKey);

        restockOpenButton?.classList.toggle('is-subscribed', isSubscribed);

        if (restockTriggerLabel) {
            restockTriggerLabel.textContent = isSubscribed
                ? 'Pengingat Email Aktif'
                : 'Ingatkan Saya Jika Tersedia';
        }

        if (restockHint) {
            restockHint.textContent = isSubscribed
                ? 'Kamu sudah terdaftar untuk menerima email saat warna & ukuran ini kembali tersedia.'
                : 'Stok warna & ukuran ini sedang habis. Daftar agar kami mengabarimu via email saat stok tersedia kembali.';
        }

        if (restockModalColor) {
            restockModalColor.textContent = currentColor;
        }

        if (restockModalSize) {
            restockModalSize.textContent = fallbackSize;
        }

        if (restockSkuInput) {
            restockSkuInput.value = currentSku;
        }

        if (restockSizeInput) {
            restockSizeInput.value = fallbackSize;
        }
    }

    function activeGalleryList() {
        return Array.isArray(galleriesBySku[currentSku]) ? galleriesBySku[currentSku] : [];
    }

    function applyShotTransform(imgElement, shot) {
        if (!imgElement || !shot) {
            return;
        }

        imgElement.style.transformOrigin = shot.origin ?? '50% 50%';
        imgElement.style.transform = `scale(${shot.scale ?? 1})`;
    }

    function syncGalleryView({ animate = true, flip3d = false } = {}) {
        const shots = activeGalleryList();

        if (!shots.length) {
            return;
        }

        currentAngleIndex = ((currentAngleIndex % shots.length) + shots.length) % shots.length;
        const shot = shots[currentAngleIndex];
        const altText = `${productName} warna ${currentColor} — ${shot.label}`;

        if (galleryRoot) {
            galleryRoot.dataset.activeIndex = String(currentAngleIndex);
        }

        if (image) {
            image.src = shot.image_url;
            image.alt = altText;
            applyShotTransform(image, shot);

            if (animate) {
                restartSwatchAnimation(image);
            }
            if (flip3d) {
                triggerCardFlip3d();
            }
        }

        if (galleryCounter) {
            galleryCounter.textContent = `${currentAngleIndex + 1} / ${shots.length}`;
        }

        if (galleryAngleLabel) {
            galleryAngleLabel.textContent = shot.label;
        }

        if (galleryCaption) {
            galleryCaption.textContent = shot.caption ?? '';
        }

        galleryThumbs.forEach((thumb, index) => {
            const thumbShot = shots[index];
            const isActive = index === currentAngleIndex;

            thumb.classList.toggle('is-active', isActive);
            thumb.setAttribute('aria-pressed', String(isActive));

            if (thumbShot) {
                const thumbImg = $('[data-gallery-thumb-img]', thumb);
                const thumbLabel = $('[data-gallery-thumb-label]', thumb);

                if (thumbImg) {
                    thumbImg.src = thumbShot.image_url;
                    applyShotTransform(thumbImg, thumbShot);
                }

                if (thumbLabel) {
                    thumbLabel.textContent = thumbShot.label;
                }

                thumb.title = thumbShot.label;
                thumb.setAttribute('aria-label', `Foto ${index + 1} dari ${shots.length}: ${thumbShot.label}`);
            }
        });

        if (lightboxImage) {
            lightboxImage.src = shot.image_url;
            lightboxImage.alt = altText;
            applyShotTransform(lightboxImage, shot);
        }

        if (lightboxCounter) {
            lightboxCounter.textContent = `${currentAngleIndex + 1} / ${shots.length}`;
        }

        if (lightboxAngle) {
            lightboxAngle.textContent = shot.label;
        }

        if (lightboxColor) {
            lightboxColor.textContent = currentColor;
        }

        if (lightboxCaption) {
            lightboxCaption.textContent = shot.caption ?? '';
        }
    }

    galleryThumbs.forEach((thumb) => {
        thumb.addEventListener('click', () => {
            currentAngleIndex = Number.parseInt(thumb.dataset.galleryThumb ?? '0', 10) || 0;
            if (is3dMode) {
                const shotsCount = Math.max(1, activeGalleryList().length);
                const targetDeg = Math.round((currentAngleIndex / shotsCount) * 360) - (currentAngleIndex >= shotsCount / 2 ? 360 : 0);
                set3dRotation(targetDeg, { syncShot: false });
            }
            syncGalleryView({ animate: true, flip3d: true });
        });
    });

    $$('[data-gallery-prev]', document).forEach((button) => {
        button.addEventListener('click', () => {
            currentAngleIndex -= 1;
            syncGalleryView({ animate: true, flip3d: true });
        });
    });

    $$('[data-gallery-next]', document).forEach((button) => {
        button.addEventListener('click', () => {
            currentAngleIndex += 1;
            syncGalleryView({ animate: true, flip3d: true });
        });
    });

    toggle3dBtn?.addEventListener('click', () => {
        set3dMode(!is3dMode);
    });

    spin3dBtn?.addEventListener('click', () => {
        if (is3dSpinning) {
            stop3dSpin();
        } else {
            start3dSpin();
        }
    });

    reset3dBtn?.addEventListener('click', () => {
        stop3dSpin();
        tilt3dX = 0;
        currentAngleIndex = 0;
        set3dRotation(0, { syncShot: false });
        syncGalleryView({ animate: true, flip3d: false });
    });

    range3d?.addEventListener('input', () => {
        stop3dSpin();
        set3dRotation(Number(range3d.value || 0), { syncShot: true });
    });

    if (stage3d) {
        let dragPointerId = null;
        let dragStartX = 0;
        let dragStartY = 0;
        let dragStartRot = 0;
        let dragStartTilt = 0;

        stage3d.addEventListener('pointerdown', (e) => {
            if (!is3dMode || e.target.closest('button, a, input')) return;
            stop3dSpin();
            dragPointerId = e.pointerId;
            dragStartX = e.clientX;
            dragStartY = e.clientY;
            dragStartRot = rotation3dY;
            dragStartTilt = tilt3dX;
            stage3d.classList.add('is-3d-dragging');
            stage3d.setPointerCapture?.(e.pointerId);
        });

        stage3d.addEventListener('pointermove', (e) => {
            if (!is3dMode) return;

            if (dragPointerId === e.pointerId) {
                const dx = e.clientX - dragStartX;
                const dy = e.clientY - dragStartY;
                tilt3dX = Math.max(-14, Math.min(14, dragStartTilt - dy * 0.14));
                set3dRotation(dragStartRot + dx * 0.7, { syncShot: true });
                return;
            }

            if (e.pointerType === 'mouse' && !is3dSpinning) {
                const rect = stage3d.getBoundingClientRect();
                if (!rect.width || !rect.height) return;
                const nx = ((e.clientX - rect.left) / rect.width) * 2 - 1;
                const ny = ((e.clientY - rect.top) / rect.height) * 2 - 1;
                tilt3dX = Math.max(-12, Math.min(12, -ny * 10));
                if (card3d) {
                    const baseYaw = Math.sin((rotation3dY * Math.PI) / 180) * 32 + (rotation3dY / 180) * 14;
                    card3d.style.setProperty('--p3d-rx', `${tilt3dX.toFixed(2)}deg`);
                    card3d.style.setProperty('--p3d-ry', `${(baseYaw + nx * 12).toFixed(2)}deg`);
                    card3d.style.setProperty('--p3d-gx', `${(50 + nx * 32).toFixed(1)}%`);
                    card3d.style.setProperty('--p3d-gy', `${(42 + ny * 26).toFixed(1)}%`);
                }
            }
        });

        const end3dDrag = (e) => {
            if (dragPointerId !== e.pointerId) return;
            dragPointerId = null;
            stage3d.classList.remove('is-3d-dragging');
        };

        stage3d.addEventListener('pointerup', end3dDrag);
        stage3d.addEventListener('pointercancel', end3dDrag);
        stage3d.addEventListener('pointerleave', () => {
            if (!is3dMode || dragPointerId !== null || is3dSpinning) return;
            tilt3dX = 0;
            apply3dTransform();
        });
    }

    galleryZoomOpenButton?.addEventListener('click', () => setGalleryLightbox(true));

    $$('[data-gallery-zoom-close]', galleryLightbox ?? document).forEach((button) => {
        button.addEventListener('click', () => setGalleryLightbox(false));
    });

    document.addEventListener('keydown', (event) => {
        const insideGallery = galleryRoot?.contains(document.activeElement) ?? false;

        if (!galleryLightboxOpen && !insideGallery) {
            return;
        }

        if (event.key === 'ArrowLeft') {
            event.preventDefault();
            currentAngleIndex -= 1;
            syncGalleryView();
        } else if (event.key === 'ArrowRight') {
            event.preventDefault();
            currentAngleIndex += 1;
            syncGalleryView();
        }
    });

    productDetail.addEventListener('click', (event) => {
        const swatch = event.target.closest('[data-swatch]');

        if (!swatch || !productDetail.contains(swatch)) {
            return;
        }

        const color = swatch.dataset.color ?? '';
        const sku = swatch.dataset.sku ?? '';
        const imageSrc = swatch.dataset.imageUrl ?? '';
        const stock = Number.parseInt(swatch.dataset.stock ?? '0', 10) || 0;

        $$('[data-swatch]', productDetail).forEach((item) => {
            const isActive = item === swatch;

            item.classList.toggle('is-active', isActive);
            item.setAttribute('aria-pressed', String(isActive));
        });

        currentSku = sku;
        currentColor = color;

        if (activeGalleryList().length > 0) {
            syncGalleryView({ animate: true, flip3d: true });
        } else if (image && imageSrc) {
            image.src = imageSrc;
            image.alt = `${productName} warna ${color}`;
            restartSwatchAnimation(image);
            triggerCardFlip3d();
        }

        if (eyebrow) {
            eyebrow.textContent = `${categoryLabel} · ${color}`;
        }

        if (colorLabel) {
            colorLabel.textContent = color;
        }

        if (skuLabel) {
            skuLabel.textContent = sku;
        }

        if (skuInput) {
            skuInput.value = sku;
        }

        syncStockAndRestockUi();
    });

    sizeRadios.forEach((radio) => {
        radio.addEventListener('change', () => syncStockAndRestockUi());
    });

    if (restockModal) {
        if (restockModal.dataset.restockAutoOpen === 'true') {
            restockModalOpen = true;
            syncScrollLock();
        }

        restockOpenButton?.addEventListener('click', () => {
            if (!currentSelectedSize() && sizeRadios.length > 0) {
                const firstSoldOut = sizeRadios.find((radio) => stockFor(currentSku, radio.value) <= 0) ?? sizeRadios[0];
                firstSoldOut.checked = true;
            }

            syncStockAndRestockUi();

            if (restockFeedback) {
                restockFeedback.classList.add('hidden');
                restockFeedback.hidden = true;
            }

            setRestockModal(true);
        });

        $$('[data-restock-close]', restockModal).forEach((button) => {
            button.addEventListener('click', () => setRestockModal(false));
        });

        restockForm?.addEventListener('submit', async (event) => {
            event.preventDefault();

            if (restockEmailError) {
                restockEmailError.textContent = '';
                restockEmailError.classList.add('hidden');
            }

            restockEmailInput?.classList.remove('border-wine');

            if (restockFeedback) {
                restockFeedback.classList.add('hidden');
                restockFeedback.hidden = true;
            }

            if (restockSubmitButton) {
                restockSubmitButton.disabled = true;
            }

            try {
                const response = await window.fetch(restockForm.action, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new window.FormData(restockForm),
                });

                const payload = await response.json();

                if (!response.ok) {
                    const emailMessage = payload?.errors?.email?.[0];

                    if (emailMessage && restockEmailError) {
                        restockEmailError.textContent = emailMessage;
                        restockEmailError.classList.remove('hidden');
                        restockEmailInput?.classList.add('border-wine');
                    } else if (restockFeedback) {
                        restockFeedback.textContent = payload?.message ?? 'Gagal mendaftarkan pengingat restock.';
                        restockFeedback.className = 'mt-4 rounded-xl border border-wine/25 bg-wine/10 px-4 py-3 text-[12.5px] font-medium leading-relaxed text-wine';
                        restockFeedback.hidden = false;
                    }

                    return;
                }

                if (payload?.key) {
                    subscribedSet.add(String(payload.key));
                }

                syncStockAndRestockUi();

                if (restockFeedback) {
                    restockFeedback.textContent = payload?.message ?? 'Pengingat restock berhasil diaktifkan.';
                    restockFeedback.className = 'mt-4 rounded-xl border border-ink/15 bg-ecru/80 px-4 py-3 text-[12.5px] font-medium leading-relaxed text-ink';
                    restockFeedback.hidden = false;
                }
            } catch {
                restockForm.submit();
            } finally {
                if (restockSubmitButton) {
                    restockSubmitButton.disabled = false;
                }
            }
        });
    }
}

/* -------------------------------------------------------------------------- */
/*  MySize Assist modal & size recommendation                                 */
/* -------------------------------------------------------------------------- */

const mySizeModal = $('[data-mysize-modal]');
const mySizeOpenButtons = $$('[data-mysize-open]');
let mySizeLastTrigger = mySizeOpenButtons[0] ?? null;

function setMySizeModal(open, { trigger = null, restoreFocus = true } = {}) {
    if (!mySizeModal) {
        return;
    }

    if (trigger) {
        mySizeLastTrigger = trigger;
    }

    mySizeOpen = open;
    mySizeModal.classList.toggle('hidden', !open);
    mySizeModal.hidden = !open;

    mySizeOpenButtons.forEach((button) => {
        if (button.hasAttribute('aria-expanded')) {
            button.setAttribute('aria-expanded', String(open));
        }
    });

    syncScrollLock();

    if (open) {
        window.setTimeout(() => {
            const heightInput = $('#mysize-height', mySizeModal);
            const closeButton = $('button[data-mysize-close]:not([tabindex="-1"])', mySizeModal);
            (heightInput ?? closeButton)?.focus({ preventScroll: true });
        }, 60);
    } else if (restoreFocus && mySizeLastTrigger) {
        mySizeLastTrigger.focus({ preventScroll: true });
    }
}

if (mySizeModal) {
    if (mySizeModal.dataset.mysizeAutoOpen === 'true') {
        mySizeOpen = true;
        syncScrollLock();
    }

    mySizeOpenButtons.forEach((button) => {
        button.addEventListener('click', () => setMySizeModal(true, { trigger: button }));
    });

    $$('[data-mysize-close]', mySizeModal).forEach((button) => {
        button.addEventListener('click', () => setMySizeModal(false));
    });

    const mySizeForm = $('[data-mysize-form]', mySizeModal);
    const mySizeResetForm = $('[data-mysize-reset-form]', mySizeModal);
    const mySizeResult = $('[data-mysize-result]', mySizeModal);
    const mySizeResultBadge = $('[data-mysize-result-badge]', mySizeModal);
    const mySizeResultMeasurement = $('[data-mysize-result-measurement]', mySizeModal);
    const mySizeResultSize = $('[data-mysize-result-size]', mySizeModal);
    const mySizeResultSummary = $('[data-mysize-result-summary]', mySizeModal);
    const mySizeResultAlternative = $('[data-mysize-result-alternative]', mySizeModal);
    const mySizeApplyButton = $('[data-mysize-apply]', mySizeModal);
    const mySizeApplyLabel = $('[data-mysize-apply-label]', mySizeModal);
    const mySizeSubmitButton = $('[data-mysize-submit]', mySizeModal);
    const mySizeSubmitLabel = $('[data-mysize-submit-label]', mySizeModal);
    const mySizeErrorBox = $('[data-mysize-error]', mySizeModal);

    const triggerLabels = $$('[data-mysize-trigger-label]');
    const banner = $('[data-mysize-banner]');
    const bannerSize = $('[data-mysize-banner-size]');
    const bannerStatus = $('[data-mysize-banner-status]');
    const bannerProfile = $('[data-mysize-banner-profile]');
    const bannerSummary = $('[data-mysize-banner-summary]');

    function selectSizeOnPage(size) {
        if (!size) {
            return null;
        }

        const matchingRadio = $$('[data-size-radio]').find((radio) => radio.value === size) ?? null;

        if (matchingRadio) {
            matchingRadio.checked = true;
            matchingRadio.dispatchEvent(new Event('change', { bubbles: true }));
        }

        return matchingRadio;
    }

    function highlightSizeChartRow(size) {
        $$('[data-size-chart-row]').forEach((row) => {
            const isMatch = Boolean(size) && row.dataset.sizeChartRow === size;
            const badge = $('[data-size-chart-badge]', row);

            row.classList.toggle('bg-ecru/70', isMatch);
            badge?.classList.toggle('hidden', !isMatch);
        });
    }

    function clearMySizeErrors() {
        if (mySizeErrorBox) {
            mySizeErrorBox.textContent = '';
            mySizeErrorBox.classList.add('hidden');
            mySizeErrorBox.hidden = true;
        }

        $$('[data-mysize-field-error]', mySizeModal).forEach((node) => {
            node.textContent = '';
            node.classList.add('hidden');
        });

        $$('.form-input', mySizeModal).forEach((input) => {
            input.classList.remove('border-wine');
            input.removeAttribute('aria-invalid');
        });
    }

    function renderRecommendation(recommendation) {
        if (!recommendation) {
            return;
        }

        if (mySizeResult) {
            mySizeResult.classList.remove('hidden');
            mySizeResult.hidden = false;
        }

        if (mySizeResultBadge) {
            mySizeResultBadge.textContent = recommendation.badge_label;
        }

        if (mySizeResultMeasurement) {
            mySizeResultMeasurement.textContent = `${recommendation.measurement_label}: ${recommendation.measurement_value} · Panduan: ${recommendation.chart_reference}`;
        }

        if (mySizeResultSize) {
            mySizeResultSize.textContent = recommendation.size;
        }

        if (mySizeResultSummary) {
            mySizeResultSummary.textContent = recommendation.summary;
        }

        if (mySizeResultAlternative) {
            const hasAlternative = Boolean(recommendation.alternative);
            mySizeResultAlternative.textContent = recommendation.alternative ?? '';
            mySizeResultAlternative.classList.toggle('hidden', !hasAlternative);
            mySizeResultAlternative.hidden = !hasAlternative;
        }

        if (mySizeApplyButton) {
            mySizeApplyButton.dataset.recommendedSize = recommendation.size;
        }

        if (mySizeApplyLabel) {
            mySizeApplyLabel.textContent = recommendation.size;
        }

        if (mySizeSubmitLabel) {
            mySizeSubmitLabel.textContent = 'Hitung Ulang Ukuran';
        }

        if (mySizeResetForm) {
            mySizeResetForm.classList.remove('hidden');
            mySizeResetForm.hidden = false;
        }

        triggerLabels.forEach((label) => {
            label.textContent = `MySize: ${recommendation.size} · Ubah`;
        });

        if (banner) {
            banner.classList.remove('hidden');
            banner.hidden = false;
        }

        if (bannerSize) {
            bannerSize.textContent = recommendation.size;
        }

        if (bannerStatus) {
            bannerStatus.textContent = `· ${recommendation.badge_label}`;
        }

        if (bannerProfile) {
            bannerProfile.textContent = recommendation.profile_summary;
        }

        if (bannerSummary) {
            bannerSummary.textContent = recommendation.summary;
        }

        selectSizeOnPage(recommendation.size);
        highlightSizeChartRow(recommendation.size);
    }

    mySizeApplyButton?.addEventListener('click', () => {
        const size = mySizeApplyButton.dataset.recommendedSize ?? '';
        const radio = selectSizeOnPage(size);
        highlightSizeChartRow(size);
        setMySizeModal(false, { restoreFocus: false });
        radio?.focus({ preventScroll: true });
    });

    mySizeForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearMySizeErrors();

        if (mySizeSubmitButton) {
            mySizeSubmitButton.disabled = true;
        }

        try {
            const response = await window.fetch(mySizeForm.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: new window.FormData(mySizeForm),
            });

            const payload = await response.json();

            if (!response.ok) {
                const errors = payload?.errors ?? {};
                let hasFieldError = false;

                Object.entries(errors).forEach(([field, messages]) => {
                    const message = Array.isArray(messages) ? messages[0] : String(messages);
                    const errorNode = $(`[data-mysize-field-error="${field}"]`, mySizeModal);
                    const inputNode = $(`[name="${field}"]`, mySizeModal);

                    if (errorNode && message) {
                        errorNode.textContent = message;
                        errorNode.classList.remove('hidden');
                        hasFieldError = true;
                    }

                    if (inputNode && inputNode.classList.contains('form-input')) {
                        inputNode.classList.add('border-wine');
                        inputNode.setAttribute('aria-invalid', 'true');
                    }
                });

                if (!hasFieldError && mySizeErrorBox) {
                    mySizeErrorBox.textContent = payload?.message ?? 'Periksa kembali data ukuran yang kamu masukkan.';
                    mySizeErrorBox.classList.remove('hidden');
                    mySizeErrorBox.hidden = false;
                }

                return;
            }

            renderRecommendation(payload.recommendation);
            mySizeApplyButton?.focus({ preventScroll: true });
        } catch {
            mySizeForm.submit();
        } finally {
            if (mySizeSubmitButton) {
                mySizeSubmitButton.disabled = false;
            }
        }
    });

    mySizeResetForm?.addEventListener('submit', async (event) => {
        event.preventDefault();

        try {
            const response = await window.fetch(mySizeResetForm.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: new window.FormData(mySizeResetForm),
            });

            if (!response.ok) {
                mySizeResetForm.submit();

                return;
            }

            clearMySizeErrors();

            if (mySizeResult) {
                mySizeResult.classList.add('hidden');
                mySizeResult.hidden = true;
            }

            if (banner) {
                banner.classList.add('hidden');
                banner.hidden = true;
            }

            mySizeResetForm.classList.add('hidden');
            mySizeResetForm.hidden = true;

            if (mySizeSubmitLabel) {
                mySizeSubmitLabel.textContent = 'Lihat Rekomendasi Ukuran';
            }

            triggerLabels.forEach((label) => {
                label.textContent = 'MySize Assist · Cek ukuranmu';
            });

            highlightSizeChartRow('');

            const heightInput = $('#mysize-height', mySizeModal);
            const weightInput = $('#mysize-weight', mySizeModal);

            if (heightInput) {
                heightInput.value = '';
            }

            if (weightInput) {
                weightInput.value = '';
            }

            heightInput?.focus({ preventScroll: true });
        } catch {
            mySizeResetForm.submit();
        }
    });
}

/* -------------------------------------------------------------------------- */
/*  Product review modal, interactive star picker, and filter auto-submit     */
/* -------------------------------------------------------------------------- */

const reviewModal = $('[data-review-modal]');
const reviewOpenButtons = $$('[data-review-open]');
let reviewLastTrigger = reviewOpenButtons[0] ?? null;

function setReviewModal(open, { trigger = null, restoreFocus = true } = {}) {
    if (!reviewModal) {
        return;
    }

    if (trigger) {
        reviewLastTrigger = trigger;
    }

    reviewModalOpen = open;
    reviewModal.classList.toggle('hidden', !open);
    reviewModal.hidden = !open;

    reviewOpenButtons.forEach((button) => {
        if (button.hasAttribute('aria-expanded')) {
            button.setAttribute('aria-expanded', String(open));
        }
    });

    syncScrollLock();

    if (open) {
        window.setTimeout(() => {
            const titleInput = $('#review-title', reviewModal);
            const closeButton = $('button[data-review-close]:not([tabindex="-1"])', reviewModal);
            (titleInput ?? closeButton)?.focus({ preventScroll: true });
        }, 60);
    } else if (restoreFocus && reviewLastTrigger) {
        reviewLastTrigger.focus({ preventScroll: true });
    }
}

if (reviewModal) {
    if (reviewModal.dataset.reviewAutoOpen === 'true') {
        reviewModalOpen = true;
        syncScrollLock();
    }

    reviewOpenButtons.forEach((button) => {
        button.addEventListener('click', () => setReviewModal(true, { trigger: button }));
    });

    $$('[data-review-close]', reviewModal).forEach((button) => {
        button.addEventListener('click', () => setReviewModal(false));
    });

    const starPicker = $('[data-star-picker]', reviewModal);

    if (starPicker) {
        const starInputs = $$('[data-star-input]', starPicker);
        const starLabels = $$('[data-star-label]', starPicker);
        const starCaption = $('[data-star-caption]', starPicker);
        let descriptions = {};

        if (starCaption?.dataset.descriptions) {
            try {
                descriptions = JSON.parse(starCaption.dataset.descriptions);
            } catch {
                descriptions = {};
            }
        }

        function paintStars(activeRating) {
            starLabels.forEach((label) => {
                const starValue = Number.parseInt(label.dataset.starLabel ?? '0', 10);
                const icon = $('[data-star-icon]', label);
                const isLit = starValue <= activeRating;

                icon?.classList.toggle('text-wine', isLit);
                icon?.classList.toggle('text-line', !isLit);
            });

            if (starCaption && descriptions[activeRating]) {
                starCaption.textContent = descriptions[activeRating];
            }
        }

        function selectedRatingValue() {
            const checked = starInputs.find((input) => input.checked);

            return Number.parseInt(checked?.value ?? '5', 10) || 5;
        }

        starInputs.forEach((input) => {
            input.addEventListener('change', () => paintStars(selectedRatingValue()));
        });

        starLabels.forEach((label) => {
            const hoverValue = Number.parseInt(label.dataset.starLabel ?? '5', 10) || 5;
            label.addEventListener('mouseenter', () => paintStars(hoverValue));
        });

        starPicker.addEventListener('mouseleave', () => paintStars(selectedRatingValue()));
    }
}

const reviewFilterForm = $('[data-review-filter-form]');

if (reviewFilterForm) {
    $$('select', reviewFilterForm).forEach((select) => {
        select.addEventListener('change', () => reviewFilterForm.requestSubmit());
    });
}

/* -------------------------------------------------------------------------- */
/*  Saved address quick-fill on checkout                                      */
/* -------------------------------------------------------------------------- */

const savedAddressButtons = $$('[data-saved-address]');

savedAddressButtons.forEach((button) => {
    button.addEventListener('click', () => {
        const fields = {
            customer_name: button.dataset.recipientName ?? '',
            customer_phone: button.dataset.phone ?? '',
            shipping_address: button.dataset.address ?? '',
            city: button.dataset.city ?? '',
            postal_code: button.dataset.postalCode ?? '',
        };

        Object.entries(fields).forEach(([id, value]) => {
            const input = document.getElementById(id);

            if (input) {
                input.value = value;
            }
        });

        savedAddressButtons.forEach((candidate) => {
            const isSelected = candidate === button;
            candidate.classList.toggle('border-ink', isSelected);
            candidate.classList.toggle('bg-ink', isSelected);
            candidate.classList.toggle('text-paper', isSelected);
            candidate.classList.toggle('border-line', !isSelected);
            candidate.classList.toggle('bg-paper', !isSelected);
            candidate.classList.toggle('text-ink', !isSelected);
        });
    });
});

/* -------------------------------------------------------------------------- */
/*  Self-service return / size exchange form sync                             */
/* -------------------------------------------------------------------------- */

const returnForm = $('[data-return-form]');

if (returnForm) {
    const itemSelect = $('[data-return-item-select]', returnForm);
    const typeSelect = $('[data-return-type-select]', returnForm);
    const sizeWrap = $('[data-return-size-wrap]', returnForm);
    const sizeSelect = $('[data-return-size-select]', returnForm);
    const quantityInput = $('[data-return-quantity-input]', returnForm);
    const itemsMapNode = $('[data-return-items-map]', returnForm);
    let itemsMap = [];

    if (itemsMapNode) {
        try {
            itemsMap = JSON.parse(itemsMapNode.textContent);
        } catch {
            itemsMap = [];
        }
    }

    function syncReturnForm() {
        const isExchange = typeSelect?.value === 'exchange';

        if (sizeWrap) {
            sizeWrap.classList.toggle('hidden', !isExchange);
        }

        if (sizeSelect) {
            sizeSelect.required = isExchange;
        }

        const selectedItem = itemsMap.find((entry) => String(entry.id) === String(itemSelect?.value));

        if (!selectedItem) {
            return;
        }

        if (quantityInput) {
            quantityInput.max = String(selectedItem.quantity ?? 1);

            if (Number.parseInt(quantityInput.value, 10) > (selectedItem.quantity ?? 1)) {
                quantityInput.value = String(selectedItem.quantity ?? 1);
            }
        }

        if (sizeSelect && Array.isArray(selectedItem.replacement_sizes)) {
            sizeSelect.replaceChildren();

            selectedItem.replacement_sizes.forEach((opt) => {
                const option = document.createElement('option');
                option.value = opt.size;
                option.disabled = (opt.stock ?? 0) <= 0;
                option.textContent = (opt.stock ?? 0) <= 0 ? `${opt.size} (Habis)` : `${opt.size} (Stok ${opt.stock})`;
                sizeSelect.append(option);
            });
        }
    }

    typeSelect?.addEventListener('change', syncReturnForm);
    itemSelect?.addEventListener('change', syncReturnForm);
}

/* -------------------------------------------------------------------------- */
/*  Limited Offer countdown timer                                             */
/* -------------------------------------------------------------------------- */

const countdownNodes = $$('[data-countdown-until]');

function tickCountdowns() {
    const now = Date.now();

    countdownNodes.forEach((node) => {
        const target = Date.parse(node.dataset.countdownUntil ?? '');
        const display = $('[data-countdown-display]', node);

        if (Number.isNaN(target) || !display) {
            return;
        }

        const remaining = Math.max(0, Math.floor((target - now) / 1000));

        if (remaining === 0) {
            node.classList.add('hidden');

            return;
        }

        const pad = (value) => String(value).padStart(2, '0');
        const days = Math.floor(remaining / 86400);
        const hours = Math.floor((remaining % 86400) / 3600);
        const minutes = Math.floor((remaining % 3600) / 60);
        const seconds = remaining % 60;

        display.textContent = `${pad(days)}h ${pad(hours)}j ${pad(minutes)}m ${pad(seconds)}d`;
    });
}

if (countdownNodes.length > 0) {
    tickCountdowns();
    window.setInterval(tickCountdowns, 1000);
}

/* -------------------------------------------------------------------------- */
/*  StyleHint / Shop the Look hotspot pins, variant sync, and bundle total    */
/* -------------------------------------------------------------------------- */

const rupiahFormatter = new Intl.NumberFormat('id-ID');

function formatRupiah(amount) {
    return `Rp ${rupiahFormatter.format(Math.max(0, Math.round(amount)))}`;
}

$$('[data-stylehint-filter-bar]').forEach((bar) => {
    const slider = $('[data-stylehint-filter-slider]', bar);
    const tabs = $$('[data-stylehint-filter-tab]', bar);
    const activeTab = tabs.find((tab) => tab.classList.contains('is-active')) ?? tabs[0];

    if (!slider || !activeTab) {
        return;
    }

    function moveSliderTo(target) {
        if (!target || target.offsetWidth === 0) {
            return;
        }

        slider.style.width = `${target.offsetWidth}px`;
        slider.style.height = `${target.offsetHeight}px`;
        slider.style.transform = `translate3d(${target.offsetLeft}px, ${target.offsetTop}px, 0)`;
        slider.style.opacity = '1';

        tabs.forEach((tab) => {
            tab.classList.remove('bg-ink');
            const isTarget = tab === target;
            tab.classList.toggle('text-paper', isTarget);
            tab.classList.toggle('text-stone', !isTarget);
            tab.classList.toggle('hover:text-ink', false);
        });
    }

    moveSliderTo(activeTab);

    tabs.forEach((tab) => {
        tab.addEventListener('mouseenter', () => moveSliderTo(tab));
        tab.addEventListener('focus', () => moveSliderTo(tab));
    });

    bar.addEventListener('mouseleave', () => moveSliderTo(activeTab));
    window.addEventListener('resize', () => moveSliderTo(activeTab), { passive: true });
});

$$('[data-stylehint-look-card]').forEach((card) => {
    const pins = $$('[data-stylehint-index-pin]', card);
    const items = $$('[data-stylehint-index-item]', card);
    const preview = $('[data-stylehint-index-preview]', card);
    const previewNum = preview ? $('[data-preview-num]', preview) : null;
    const previewText = preview ? $('[data-preview-text]', preview) : null;
    const previewPrice = preview ? $('[data-preview-price]', preview) : null;

    function syncPreview(activeIndex) {
        pins.forEach((pin, idx) => {
            pin.classList.toggle('is-active', idx === activeIndex);
        });
        items.forEach((item, idx) => {
            item.classList.toggle('is-active', idx === activeIndex);
        });

        const activePin = pins[activeIndex];
        if (activePin && preview) {
            if (previewNum) previewNum.textContent = String(activeIndex + 1);
            if (previewText) previewText.textContent = activePin.dataset.pinName ?? '';
            if (previewPrice) previewPrice.textContent = activePin.dataset.pinPrice ?? '';
        }
    }

    pins.forEach((pin, idx) => {
        pin.addEventListener('mouseenter', () => syncPreview(idx));
        pin.addEventListener('focus', () => syncPreview(idx));
    });

    items.forEach((item, idx) => {
        item.addEventListener('mouseenter', () => syncPreview(idx));
    });
});

$$('[data-product-stylehint]').forEach((section) => {
    const tabs = $$('[data-stylehint-tab]', section);
    const panels = $$('[data-stylehint-panel]', section);

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            const targetIndex = tab.dataset.stylehintTab;

            tabs.forEach((candidate) => {
                const isActive = candidate === tab;
                candidate.classList.toggle('is-active', isActive);
                candidate.setAttribute('aria-selected', String(isActive));
            });

            panels.forEach((panel) => {
                const isMatch = panel.dataset.stylehintPanel === targetIndex;
                panel.classList.toggle('hidden', !isMatch);
                panel.hidden = !isMatch;

                if (isMatch && !prefersReducedMotion) {
                    panel.classList.remove('stylehint-panel-enter');
                    void panel.offsetWidth;
                    panel.classList.add('stylehint-panel-enter');
                }
            });
        });
    });
});

$$('[data-stylehint-card]').forEach((card) => {
    const pins = $$('[data-stylehint-pin]', card);
    const itemRows = $$('[data-stylehint-item]', card);
    const popoverLink = $('[data-popover-link]', card);
    const popoverImg = $('[data-popover-img]', card);
    const popoverMeta = $('[data-popover-meta]', card);
    const popoverName = $('[data-popover-name]', card);
    const popoverPrice = $('[data-popover-price]', card);

    const selectedCountNode = $('[data-stylehint-selected-count]', card);
    const totalPriceNode = $('[data-stylehint-total]', card);
    const shippingBadge = $('[data-stylehint-shipping]', card);
    const submitButton = $('[data-stylehint-submit]', card);
    const submitLabel = $('[data-stylehint-submit-label]', card);
    const totalItems = Number.parseInt(card.dataset.totalItems ?? String(itemRows.length), 10) || itemRows.length;
    const freeShippingThreshold = Number.parseInt(card.dataset.freeShipping ?? '300000', 10) || 300000;
    let lastActivePinIndex = 0;

    function highlightTaggedItem(activeIndex) {
        pins.forEach((pin, index) => {
            const isActive = index === activeIndex;
            pin.classList.toggle('is-active', isActive);
            pin.setAttribute('aria-pressed', String(isActive));

            if (isActive) {
                if (popoverLink && pin.dataset.pinUrl) {
                    popoverLink.href = pin.dataset.pinUrl;
                }

                if (popoverImg && pin.dataset.pinImage) {
                    popoverImg.src = pin.dataset.pinImage;
                }

                if (popoverMeta) {
                    popoverMeta.textContent = `#${index + 1} · ${pin.dataset.pinRole ?? ''} · ${pin.dataset.pinColor ?? ''}`;
                }

                if (popoverName) {
                    popoverName.textContent = pin.dataset.pinName ?? '';
                }

                if (popoverPrice) {
                    popoverPrice.textContent = pin.dataset.pinPrice ?? '';
                }

                if (popoverLink && activeIndex !== lastActivePinIndex && !prefersReducedMotion) {
                    popoverLink.classList.remove('is-swapping');
                    void popoverLink.offsetWidth;
                    popoverLink.classList.add('is-swapping');
                }

                lastActivePinIndex = activeIndex;
            }
        });

        itemRows.forEach((row, index) => {
            row.classList.toggle('is-highlighted', index === activeIndex);
        });
    }

    function recalculateBundleSummary() {
        let selectedCount = 0;
        let bundleTotal = 0;

        itemRows.forEach((row) => {
            const checkbox = $('[data-stylehint-check]', row);
            const price = Number.parseInt(row.dataset.itemPrice ?? '0', 10) || 0;

            if (checkbox && checkbox.checked && !checkbox.disabled) {
                selectedCount += 1;
                bundleTotal += price;
            }
        });

        if (selectedCountNode) {
            selectedCountNode.textContent = String(selectedCount);
        }

        if (totalPriceNode) {
            const formatted = formatRupiah(bundleTotal);
            if (totalPriceNode.textContent.trim() !== formatted && !prefersReducedMotion) {
                totalPriceNode.classList.remove('is-updating');
                void totalPriceNode.offsetWidth;
                totalPriceNode.classList.add('is-updating');
            }
            totalPriceNode.textContent = formatted;
        }

        if (shippingBadge) {
            shippingBadge.classList.toggle('hidden', bundleTotal < freeShippingThreshold);
        }

        if (submitButton) {
            submitButton.disabled = selectedCount === 0;
        }

        if (submitLabel) {
            if (selectedCount === 0) {
                submitLabel.textContent = 'Pilih Produk Tersedia';
            } else if (selectedCount === totalItems) {
                submitLabel.textContent = `Beli Semua (${selectedCount} Produk)`;
            } else {
                submitLabel.textContent = `Tambah ${selectedCount} Produk ke Keranjang`;
            }
        }
    }

    pins.forEach((pin, index) => {
        pin.addEventListener('click', () => highlightTaggedItem(index));
    });

    itemRows.forEach((row, index) => {
        const checkbox = $('[data-stylehint-check]', row);
        const skuSelect = $('[data-stylehint-sku]', row);
        const sizeSelect = $('[data-stylehint-size]', row);
        const thumbImg = $('[data-stylehint-item-img]', row);
        const variantsNode = $('[data-item-variants]', row);
        const matchingPin = pins[index];
        let variantMap = {};

        if (variantsNode) {
            try {
                variantMap = JSON.parse(variantsNode.textContent);
            } catch {
                variantMap = {};
            }
        }

        row.addEventListener('click', () => highlightTaggedItem(index));
        row.addEventListener('focusin', () => highlightTaggedItem(index));

        checkbox?.addEventListener('change', recalculateBundleSummary);

        skuSelect?.addEventListener('change', () => {
            const sku = skuSelect.value;
            const variantInfo = variantMap[sku];
            const colorDot = $('[data-stylehint-color-dot]', row);
            const selectedOption = skuSelect.selectedOptions[0];

            if (colorDot && selectedOption?.dataset.hex) {
                colorDot.style.backgroundColor = selectedOption.dataset.hex;
            }

            if (!variantInfo) {
                return;
            }

            if (thumbImg && variantInfo.image_url) {
                thumbImg.src = variantInfo.image_url;
            }

            if (matchingPin) {
                matchingPin.dataset.pinColor = variantInfo.color ?? '';

                if (variantInfo.image_url) {
                    matchingPin.dataset.pinImage = variantInfo.image_url;
                }
            }

            let firstAvailableSize = null;

            if (sizeSelect) {
                Array.from(sizeSelect.options).forEach((option) => {
                    const sizeValue = option.value;
                    const stock = Number.parseInt(variantInfo.sizes?.[sizeValue] ?? 0, 10) || 0;

                    option.disabled = stock <= 0;
                    option.textContent = `Ukuran ${sizeValue}${stock <= 0 ? ' (Habis)' : ''}`;

                    if (stock > 0 && firstAvailableSize === null) {
                        firstAvailableSize = sizeValue;
                    }
                });

                const currentOption = sizeSelect.selectedOptions[0];

                if (currentOption?.disabled && firstAvailableSize !== null) {
                    sizeSelect.value = firstAvailableSize;
                }
            }

            const hasAnyStock = firstAvailableSize !== null;

            if (checkbox) {
                checkbox.disabled = !hasAnyStock;

                if (!hasAnyStock) {
                    checkbox.checked = false;
                }
            }

            highlightTaggedItem(index);
            recalculateBundleSummary();
        });
    });
});

/* -------------------------------------------------------------------------- */
/*  Header elevation + reveal-on-scroll + bottom nav active state             */
/* -------------------------------------------------------------------------- */

const siteHeader = $('[data-site-header]');
const catalogStickySpacer = $('[data-catalog-sticky-spacer]');
const catalogStickyBar = $('[data-catalog-sticky-bar]');
const catalogStickyInner = $('[data-catalog-sticky-inner]');

function updateHeaderState() {
    siteHeader?.classList.toggle('is-scrolled', window.scrollY > 12);

    if (catalogStickySpacer && catalogStickyBar && siteHeader) {
        const headerBottom = Math.round(siteHeader.getBoundingClientRect().bottom);
        const spacerTop = catalogStickySpacer.getBoundingClientRect().top;
        const shouldStick = spacerTop <= headerBottom;

        if (shouldStick) {
            catalogStickySpacer.style.height = `${catalogStickyBar.offsetHeight}px`;
            catalogStickyBar.style.top = `${headerBottom}px`;
        } else {
            catalogStickySpacer.style.height = '';
            catalogStickyBar.style.top = '';
        }

        catalogStickyBar.classList.toggle('is-stuck', shouldStick);

        if (catalogStickyInner) {
            catalogStickyInner.classList.toggle('mx-auto', shouldStick);
            catalogStickyInner.classList.toggle('max-w-[1400px]', shouldStick);
            catalogStickyInner.classList.toggle('px-4', shouldStick);
            catalogStickyInner.classList.toggle('sm:px-6', shouldStick);
            catalogStickyInner.classList.toggle('lg:px-10', shouldStick);
        }
    }
}

updateHeaderState();
window.addEventListener('scroll', updateHeaderState, { passive: true });
window.addEventListener('resize', updateHeaderState, { passive: true });

const revealElements = $$('.reveal');

if (prefersReducedMotion || !('IntersectionObserver' in window)) {
    revealElements.forEach((element) => element.classList.add('is-visible'));
} else {
    const revealObserver = new IntersectionObserver(
        (entries, observer) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) {
                    return;
                }

                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            });
        },
        {
            threshold: 0.08,
            rootMargin: '0px 0px -6% 0px',
        },
    );

    revealElements.forEach((element) => revealObserver.observe(element));
}

const navLinks = $$('[data-nav-link]');
const navSections = ['top', 'kategori', 'baru', 'lookbook', 'tentang']
    .map((id) => document.getElementById(id))
    .filter(Boolean);

function setActiveNav(id) {
    navLinks.forEach((link) => {
        const key = link.dataset.navLink;
        const isMobileShortcut = link.closest('.mobile-bottom-nav') !== null;
        // The bottom nav keeps "Koleksi" active while browsing the Lookbook section.
        const isActive = key === id || (id === 'lookbook' && key === 'baru' && isMobileShortcut);

        link.classList.toggle('is-active', isActive);

        if (isActive) {
            link.setAttribute('aria-current', 'location');
        } else {
            link.removeAttribute('aria-current');
        }
    });
}

navLinks.forEach((link) => {
    link.addEventListener('click', () => setActiveNav(link.dataset.navLink));
});

let navTicking = false;

function updateActiveNav() {
    if (!navSections.length) {
        return;
    }

    const probe = window.scrollY + window.innerHeight * 0.35;
    let activeSection = navSections[0];

    navSections.forEach((section) => {
        const sectionTop = section.id === 'top' ? 0 : section.getBoundingClientRect().top + window.scrollY;

        if (sectionTop <= probe) {
            activeSection = section;
        }
    });

    setActiveNav(activeSection.id);
}

window.addEventListener(
    'scroll',
    () => {
        if (navTicking) {
            return;
        }

        navTicking = true;
        window.requestAnimationFrame(() => {
            updateActiveNav();
            navTicking = false;
        });
    },
    { passive: true },
);
window.addEventListener('resize', updateActiveNav);
updateActiveNav();

/* -------------------------------------------------------------------------- */
/*  Outfit Finder (Padu Padan)                                                */
/* -------------------------------------------------------------------------- */

$$('[data-stylist-root]').forEach((root) => {
    const endpoint = root.dataset.endpoint;
    const cartEndpoint = root.dataset.cartEndpoint;
    const csrf =
        root.dataset.csrf ||
        document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
        '';

    const toggleBtn = $('[data-stylist-toggle]', root);
    const closeBtn = $('[data-stylist-close]', root);
    const drawer = $('[data-stylist-drawer]', root);
    const messages = $('[data-stylist-messages]', root);
    const form = $('[data-stylist-form]', root);
    const input = $('[data-stylist-input]', root);
    const submitBtn = $('[data-stylist-submit]', root);

    const setDrawer = (open) => {
        if (!drawer || !toggleBtn) return;
        drawer.hidden = !open;
        toggleBtn.setAttribute('aria-expanded', String(open));
        if (open) {
            window.setTimeout(() => input?.focus(), 50);
        }
    };

    toggleBtn?.addEventListener('click', () => setDrawer(drawer?.hidden ?? true));
    closeBtn?.addEventListener('click', () => setDrawer(false));

    const appendUserBubble = (text) => {
        if (!messages) return;
        const wrap = document.createElement('div');
        wrap.className = 'flex justify-end';
        const bubble = document.createElement('div');
        bubble.className =
            'max-w-[85%] rounded-2xl rounded-br-sm bg-ink px-4 py-2.5 text-[13px] text-paper shadow-xs';
        bubble.textContent = text;
        wrap.appendChild(bubble);
        messages.appendChild(wrap);
        messages.scrollTop = messages.scrollHeight;
    };

    const appendAssistantResponse = (data) => {
        if (!messages) return;
        const card = document.createElement('div');
        card.className =
            'space-y-3 rounded-2xl border border-line bg-white p-3.5 text-ink shadow-xs';

        if (Array.isArray(data.intent_tags) && data.intent_tags.length > 0) {
            const tagsRow = document.createElement('div');
            tagsRow.className = 'flex flex-wrap gap-1.5';
            data.intent_tags.forEach((tag) => {
                const badge = document.createElement('span');
                badge.className =
                    'rounded-full bg-ecru px-2.5 py-0.5 text-[10.5px] font-semibold text-ink';
                badge.textContent = tag;
                tagsRow.appendChild(badge);
            });
            card.appendChild(tagsRow);
        }

        const replyP = document.createElement('p');
        replyP.className = 'text-[13px] leading-relaxed text-ink';
        replyP.textContent = data.reply || '';
        card.appendChild(replyP);

        if (Array.isArray(data.products) && data.products.length > 0) {
            const list = document.createElement('div');
            list.className = 'space-y-2';

            data.products.forEach((prod) => {
                const row = document.createElement('div');
                row.className =
                    'flex items-center gap-3 rounded-xl border border-line bg-paper/60 p-2.5';

                const img = document.createElement('img');
                img.src = prod.image_url;
                img.alt = prod.name;
                img.className = 'h-14 w-11 shrink-0 rounded-lg bg-mist object-cover';
                row.appendChild(img);

                const info = document.createElement('div');
                info.className = 'min-w-0 flex-1';

                const titleLink = document.createElement('a');
                titleLink.href = prod.url;
                titleLink.className =
                    'block truncate text-[12.5px] font-semibold text-ink hover:text-wine';
                titleLink.textContent = prod.name;
                info.appendChild(titleLink);

                const meta = document.createElement('p');
                meta.className = 'mt-0.5 text-[11px] text-stone';
                meta.textContent = `${prod.color} · Ukuran ${prod.size} (${prod.size_source})`;
                info.appendChild(meta);

                const priceLine = document.createElement('p');
                priceLine.className = 'mt-0.5 text-[12px] font-semibold text-wine tabular-nums';
                priceLine.textContent = prod.price_formatted;
                info.appendChild(priceLine);

                row.appendChild(info);

                if (cartEndpoint) {
                    const addForm = document.createElement('form');
                    addForm.method = 'POST';
                    addForm.action = cartEndpoint;

                    const fields = {
                        _token: csrf,
                        slug: prod.slug,
                        sku: prod.sku,
                        size: prod.size,
                        quantity: '1',
                    };

                    Object.entries(fields).forEach(([k, v]) => {
                        const hidden = document.createElement('input');
                        hidden.type = 'hidden';
                        hidden.name = k;
                        hidden.value = v;
                        addForm.appendChild(hidden);
                    });

                    const addBtn = document.createElement('button');
                    addBtn.type = 'submit';
                    addBtn.className =
                        'shrink-0 rounded-full bg-ink px-3 py-1.5 text-[11px] font-semibold text-paper transition hover:bg-wine';
                    addBtn.textContent = '+ Keranjang';
                    addForm.appendChild(addBtn);

                    row.appendChild(addForm);
                }

                list.appendChild(row);
            });

            card.appendChild(list);
        }

        if (Array.isArray(data.looks) && data.looks.length > 0) {
            const lookBox = document.createElement('div');
            lookBox.className = 'space-y-1.5 border-t border-line pt-2.5';

            const lookHeading = document.createElement('p');
            lookHeading.className =
                'text-[10.5px] font-semibold uppercase tracking-label text-stone';
            lookHeading.textContent = 'Inspirasi StyleHint Terkait';
            lookBox.appendChild(lookHeading);

            data.looks.forEach((look) => {
                const lookLink = document.createElement('a');
                lookLink.href = look.url;
                lookLink.className =
                    'flex items-center justify-between gap-2 rounded-xl bg-ecru/70 px-3 py-2 text-[12px] font-medium text-ink transition hover:bg-ecru';

                const left = document.createElement('span');
                left.className = 'truncate';
                left.textContent = `${look.title} (${look.item_count} item · ${look.total_price_formatted})`;

                const right = document.createElement('span');
                right.className = 'shrink-0 font-semibold text-wine';
                right.textContent = 'Lihat ↗';

                lookLink.appendChild(left);
                lookLink.appendChild(right);
                lookBox.appendChild(lookLink);
            });

            card.appendChild(lookBox);
        }

        if (Array.isArray(data.quick_prompts) && data.quick_prompts.length > 0) {
            const promptRow = document.createElement('div');
            promptRow.className = 'flex flex-wrap gap-1.5 pt-1';
            data.quick_prompts.forEach((qp) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.dataset.stylistPrompt = qp;
                btn.className =
                    'rounded-full border border-line bg-paper px-2.5 py-1 text-[11px] font-medium text-ink transition hover:border-ink';
                btn.textContent = qp;
                promptRow.appendChild(btn);
            });
            card.appendChild(promptRow);
        }

        messages.appendChild(card);
        messages.scrollTop = messages.scrollHeight;
    };

    const sendPrompt = async (promptText) => {
        const clean = (promptText || '').trim();
        if (!clean || !endpoint) return;

        appendUserBubble(clean);
        if (input) input.value = '';
        if (submitBtn) submitBtn.disabled = true;

        try {
            const res = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({ prompt: clean }),
            });

            const payload = await res.json();
            if (!res.ok) {
                appendAssistantResponse({
                    reply:
                        payload.message ||
                        'Maaf, pertanyaan belum bisa diproses. Coba kalimat lain ya.',
                    products: [],
                    looks: [],
                });
            } else {
                appendAssistantResponse(payload);
            }
        } catch {
            appendAssistantResponse({
                reply: 'Koneksi terganggu. Silakan coba lagi beberapa saat.',
                products: [],
                looks: [],
            });
        } finally {
            if (submitBtn) submitBtn.disabled = false;
        }
    };

    form?.addEventListener('submit', (e) => {
        e.preventDefault();
        sendPrompt(input?.value || '');
    });

    root.addEventListener('click', (e) => {
        const target = e.target.closest('[data-stylist-prompt]');
        if (!target) return;
        sendPrompt(target.getAttribute('data-stylist-prompt') || '');
    });
});

bootLookbookStudios();
bootCartDrawer();
bootCatalogPolish();
