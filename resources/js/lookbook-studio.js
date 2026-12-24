const prefersReducedMotion = () =>
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const rupiah = (value) => `Rp ${Number(value || 0).toLocaleString('id-ID')}`;

/**
 * Shared-element FLIP morph for transitioning a product or look image cleanly
 * between carousel/arc stage and detail stage without layout clipping.
 */
function morphWithFlip({ getSourceEl, getTargetEl, switchDOM, getRevealEl }) {
    const sourceEl = getSourceEl?.();
    const fromRect = sourceEl?.getBoundingClientRect();
    const fromRadius = sourceEl ? getComputedStyle(sourceEl).borderRadius : '12px';
    const fromSrc = sourceEl?.currentSrc || sourceEl?.getAttribute('src') || '';

    switchDOM();

    if (prefersReducedMotion() || !fromRect || fromRect.width === 0 || fromRect.height === 0) {
        return;
    }

    const targetEl = getTargetEl?.();
    if (!targetEl) {
        return;
    }

    const toRect = targetEl.getBoundingClientRect();
    if (toRect.width === 0 || toRect.height === 0) {
        return;
    }

    const targetStyle = getComputedStyle(targetEl);
    const toRadius = targetStyle.borderRadius || '12px';
    const clone = document.createElement('img');
    clone.src = fromSrc || targetEl.currentSrc || targetEl.getAttribute('src') || '';
    clone.alt = '';
    clone.setAttribute('aria-hidden', 'true');
    Object.assign(clone.style, {
        position: 'fixed',
        left: `${toRect.left}px`,
        top: `${toRect.top}px`,
        width: `${toRect.width}px`,
        height: `${toRect.height}px`,
        margin: '0',
        padding: '0',
        zIndex: '90',
        pointerEvents: 'none',
        objectFit: targetStyle.objectFit || 'cover',
        objectPosition: targetStyle.objectPosition || '50% 50%',
        transformOrigin: 'top left',
        borderRadius: toRadius,
        willChange: 'transform, border-radius',
    });

    const dx = fromRect.left - toRect.left;
    const dy = fromRect.top - toRect.top;
    const sx = fromRect.width / toRect.width;
    const sy = fromRect.height / toRect.height;

    targetEl.style.visibility = 'hidden';
    document.body.append(clone);

    const anim = clone.animate(
        [
            {
                transform: `translate3d(${dx}px, ${dy}px, 0) scale(${sx}, ${sy})`,
                borderRadius: fromRadius,
            },
            {
                transform: 'translate3d(0, 0, 0) scale(1, 1)',
                borderRadius: toRadius,
            },
        ],
        {
            duration: 500,
            easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
            fill: 'forwards',
        },
    );

    const revealEl = getRevealEl?.();
    if (revealEl) {
        revealEl.animate(
            [
                { opacity: 0, transform: 'translate3d(0, 14px, 0)' },
                { opacity: 1, transform: 'translate3d(0, 0, 0)' },
            ],
            {
                duration: 420,
                delay: 70,
                easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
                fill: 'backwards',
            },
        );
    }

    const cleanup = () => {
        targetEl.style.visibility = '';
        clone.remove();
    };
    anim.addEventListener('finish', cleanup, { once: true });
    anim.addEventListener('cancel', cleanup, { once: true });
}

/**
 * Unified trackpad horizontal wheel scrubbing + pointer drag gesture handler.
 */
function attachTrackScrub({ track, isActive, onStep, onDragOffset }) {
    if (!track) {
        return;
    }

    let wheelAccum = 0;
    let wheelResetTimer = null;
    let lastWheelStepAt = 0;

    track.addEventListener(
        'wheel',
        (e) => {
            if (!isActive()) return;
            const absX = Math.abs(e.deltaX);
            const absY = Math.abs(e.deltaY);
            const isHorizontal = (absX > 2 && absX >= absY * 0.75) || (e.shiftKey && absY > 2);
            if (!isHorizontal) return;

            e.preventDefault();

            const now = performance.now();
            if (now - lastWheelStepAt < 210) {
                return;
            }

            const delta = absX >= absY ? e.deltaX : e.deltaY;
            wheelAccum += delta;

            window.clearTimeout(wheelResetTimer);
            wheelResetTimer = window.setTimeout(() => {
                wheelAccum = 0;
            }, 180);

            if (Math.abs(wheelAccum) >= 48) {
                const dir = wheelAccum > 0 ? 1 : -1;
                wheelAccum = 0;
                lastWheelStepAt = now;
                onStep(dir);
            }
        },
        { passive: false },
    );

    let pointerId = null;
    let startX = 0;
    let startY = 0;
    let lastDx = 0;
    let lockedAxis = null;
    let suppressClick = false;

    track.addEventListener(
        'click',
        (e) => {
            if (suppressClick) {
                e.preventDefault();
                e.stopPropagation();
                suppressClick = false;
            }
        },
        true,
    );

    track.addEventListener('pointerdown', (e) => {
        if (!isActive() || (e.pointerType === 'mouse' && e.button !== 0)) {
            return;
        }
        pointerId = e.pointerId;
        startX = e.clientX;
        startY = e.clientY;
        lastDx = 0;
        lockedAxis = null;
    });

    track.addEventListener('pointermove', (e) => {
        if (pointerId !== e.pointerId) return;
        const dx = e.clientX - startX;
        const dy = e.clientY - startY;

        if (!lockedAxis && (Math.abs(dx) > 6 || Math.abs(dy) > 6)) {
            lockedAxis = Math.abs(dx) >= Math.abs(dy) ? 'x' : 'y';
            if (lockedAxis === 'x') {
                track.classList.add('is-dragging');
            }
        }

        if (lockedAxis === 'x') {
            lastDx = dx;
            onDragOffset?.(Math.max(-110, Math.min(110, dx * 0.45)));
        }
    });

    const endDrag = (e) => {
        if (pointerId !== e.pointerId) return;
        const wasHorizontal = lockedAxis === 'x';
        const dx = lastDx;
        pointerId = null;
        lockedAxis = null;
        lastDx = 0;
        track.classList.remove('is-dragging');
        onDragOffset?.(0);

        if (wasHorizontal && Math.abs(dx) > 8) {
            suppressClick = true;
            window.setTimeout(() => {
                suppressClick = false;
            }, 60);
            if (Math.abs(dx) > 42) {
                onStep(dx < 0 ? 1 : -1);
            }
        }
    };

    track.addEventListener('pointerup', endDrag);
    track.addEventListener('pointercancel', endDrag);
}

const getCsrfToken = () =>
    document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

function updateHeaderCartBadge(count) {
    const cartLink = document.querySelector('[data-cart-link]');
    if (!cartLink) {
        return;
    }

    let badge = cartLink.querySelector('[data-cart-badge]');
    if (count > 0) {
        if (!badge) {
            badge = document.createElement('span');
            badge.dataset.cartBadge = '';
            badge.className =
                'absolute right-0 top-0 flex h-4 min-w-4 items-center justify-center rounded-full bg-wine px-1 text-[9px] font-semibold leading-none text-paper tabular-nums';
            badge.setAttribute('aria-hidden', 'true');
            cartLink.append(badge);
        }
        badge.textContent = count > 9 ? '9+' : String(count);
        badge.classList.remove('hidden');
        cartLink.setAttribute('aria-label', `Keranjang belanja, ${count} item`);
    } else if (badge) {
        badge.classList.add('hidden');
        cartLink.setAttribute('aria-label', 'Keranjang belanja');
    }
}

function showFeedbackBanner(el, ok, message, cartUrl) {
    if (!el) {
        return;
    }
    el.className = `mt-3 rounded-lg border px-3.5 py-2.5 text-[12.5px] font-medium ${
        ok
            ? 'border-ink/20 bg-ecru/70 text-ink'
            : 'border-wine/25 bg-wine/10 text-wine'
    }`;
    el.replaceChildren();

    const text = document.createElement('span');
    text.textContent = message;
    el.append(text);

    if (ok && cartUrl) {
        const spacer = document.createTextNode(' ');
        const link = document.createElement('a');
        link.href = cartUrl;
        link.className = 'ml-1 font-semibold text-wine underline underline-offset-4 hover:text-ink';
        link.textContent = 'Lihat Keranjang →';
        el.append(spacer, link);
    }

    el.classList.remove('hidden');
}

function wrapOffset(index, activeIndex, total) {
    let diff = index - activeIndex;
    const half = Math.floor(total / 2);
    if (diff > half) diff -= total;
    if (diff < -half) diff += total;
    return diff;
}

/**
 * Smooth 3D mouse-tilt parallax + dynamic floor shadow tracking.
 */
function attach3dTilt({
    container,
    getTargets,
    isActive = () => true,
    maxTiltDeg = 14,
    rxProp = '--arc-rx',
    ryProp = '--arc-ry',
}) {
    if (!container || prefersReducedMotion() || !window.matchMedia('(pointer: fine)').matches) {
        return;
    }

    let targetX = 0;
    let targetY = 0;
    let currentX = 0;
    let currentY = 0;
    let rafId = null;

    function tick() {
        currentX += (targetX - currentX) * 0.16;
        currentY += (targetY - currentY) * 0.16;

        const { inner, shadow } = getTargets();
        if (inner) {
            inner.style.setProperty(rxProp, `${(-currentY * maxTiltDeg).toFixed(2)}deg`);
            inner.style.setProperty(ryProp, `${(currentX * maxTiltDeg).toFixed(2)}deg`);
        }
        if (shadow) {
            shadow.style.setProperty('--arc-sx', `${(-currentX * 22).toFixed(1)}px`);
            const stretch = 1 + (Math.abs(currentX) + Math.abs(currentY)) * 0.09;
            shadow.style.setProperty('--arc-ss', stretch.toFixed(3));
        }

        if (Math.abs(targetX - currentX) > 0.002 || Math.abs(targetY - currentY) > 0.002) {
            rafId = window.requestAnimationFrame(tick);
        } else {
            rafId = null;
        }
    }

    function schedule() {
        if (rafId === null) {
            rafId = window.requestAnimationFrame(tick);
        }
    }

    container.addEventListener('pointermove', (e) => {
        if (!isActive()) return;
        const rect = container.getBoundingClientRect();
        if (!rect.width || !rect.height) return;
        targetX = Math.max(-1, Math.min(1, ((e.clientX - rect.left) / rect.width) * 2 - 1));
        targetY = Math.max(-1, Math.min(1, ((e.clientY - rect.top) / rect.height) * 2 - 1));
        schedule();
    });

    container.addEventListener('pointerleave', () => {
        targetX = 0;
        targetY = 0;
        schedule();
    });
}

/* -------------------------------------------------------------------------- */
/*  1. "Try the Look." Interactive Depth-Blur Carousel + Hotspot Detail Mode  */
/* -------------------------------------------------------------------------- */

function initTryLookStudio(root) {
    const dataNode = root.querySelector('[data-try-look-data]');
    if (!dataNode) {
        return;
    }

    let looks = [];
    try {
        looks = JSON.parse(dataNode.textContent || '[]');
    } catch {
        looks = [];
    }
    if (!Array.isArray(looks) || looks.length === 0) {
        return;
    }

    let activeIndex = Math.min(
        Math.max(0, Number(root.dataset.initialIndex || 0)),
        looks.length - 1,
    );
    let mode = 'carousel'; // 'carousel' | 'detail'
    let activePinIndex = 0;

    // Per-look item selections so user choices persist when browsing
    const lookState = looks.map((look) =>
        look.items.map((item) => ({
            selected: Boolean(item.is_available),
            sku: item.default_sku,
            size: item.default_size,
        })),
    );

    const carouselHeader = root.querySelector('[data-tl-carousel-header]');
    const carouselStage = root.querySelector('[data-tl-carousel-stage]');
    const detailStage = root.querySelector('[data-tl-detail-stage]');
    const track = root.querySelector('[data-tl-track]');
    const slides = Array.from(root.querySelectorAll('[data-tl-slide]'));
    const viewCursor = root.querySelector('[data-tl-view-cursor]');
    const dots = Array.from(root.querySelectorAll('[data-tl-dot]'));
    const prevBtn = root.querySelector('[data-tl-prev]');
    const nextBtn = root.querySelector('[data-tl-next]');
    const openActiveBtn = root.querySelector('[data-tl-open-active]');
    const closeDetailBtn = root.querySelector('[data-tl-close-detail]');
    const activeNumberEl = root.querySelector('[data-tl-active-number]');
    const footerTitleEl = root.querySelector('[data-tl-footer-title]');
    const footerMetaEl = root.querySelector('[data-tl-footer-meta]');

    // Detail nodes
    const detailEyebrow = root.querySelector('[data-tl-detail-eyebrow]');
    const detailTitle = root.querySelector('[data-tl-detail-title]');
    const detailImg = root.querySelector('[data-tl-detail-img]');
    const detailModel = root.querySelector('[data-tl-detail-model]');
    const detailPins = root.querySelector('[data-tl-pins]');
    const detailCount = root.querySelector('[data-tl-detail-count]');
    const detailDesc = root.querySelector('[data-tl-detail-desc]');
    const detailItemsList = root.querySelector('[data-tl-items-list]');
    const detailTotal = root.querySelector('[data-tl-detail-total]');
    const detailAddAllPrice = root.querySelector('[data-tl-add-all-price]');
    const detailPageLink = root.querySelector('[data-tl-detail-page-link]');
    const detailAddAllBtn = root.querySelector('[data-tl-add-all]');
    const detailFeedback = root.querySelector('[data-tl-feedback]');

    function layoutCarousel(dragOffset = 0) {
        const width = track?.clientWidth || 1000;
        const step = width >= 1100 ? 275 : width >= 768 ? 215 : 155;
        const dragProgress = dragOffset / step;

        slides.forEach((slide, idx) => {
            const offset = wrapOffset(idx, activeIndex, looks.length);
            const abs = Math.abs(offset);
            const continuousOffset = offset + dragProgress;
            const x = offset * step + dragOffset;
            const y = Math.pow(continuousOffset, 2) * 14;
            const z = offset === 0 && dragOffset === 0 ? 95 : -Math.abs(continuousOffset) * 220;
            const rotateY = Math.max(-54, Math.min(54, continuousOffset * -32));
            const scale = offset === 0 ? 1.04 : abs === 1 ? 0.86 : abs === 2 ? 0.72 : 0.56;
            const opacity = abs > 2 ? 0 : offset === 0 ? 1 : abs === 1 ? 0.84 : 0.52;
            const zIndex = 20 - abs;
            const isCenter = offset === 0;

            slide.style.transitionDuration = dragOffset !== 0 ? '0ms' : '';
            slide.style.transform = `translate3d(calc(-50% + ${x}px), calc(-50% + ${y}px), ${z}px) rotateY(${rotateY}deg) scale(${scale})`;
            slide.style.opacity = String(opacity);
            slide.style.zIndex = String(zIndex);
            slide.style.pointerEvents = abs > 2 ? 'none' : 'auto';
            slide.classList.toggle('is-center', isCenter);

            const inner = slide.querySelector('[data-tl-3d-inner]');
            const media = slide.querySelector('.tl-slide-3d-media');
            const shadow = slide.querySelector('[data-tl-shadow]');
            if (media) {
                media.style.filter = isCenter ? '' : `blur(${abs === 1 ? 1.8 : 3.6}px)`;
            }
            if (!isCenter) {
                if (inner) {
                    inner.style.setProperty('--arc-rx', '0deg');
                    inner.style.setProperty('--arc-ry', '0deg');
                }
                if (shadow) {
                    shadow.style.setProperty('--arc-sx', '0px');
                    shadow.style.setProperty('--arc-ss', '1');
                }
            }
        });
    }

    function syncFooterAndHeader() {
        const look = looks[activeIndex];
        if (activeNumberEl) activeNumberEl.textContent = look.number;
        if (footerTitleEl) footerTitleEl.textContent = `${look.number} · ${look.title}`;
        if (footerMetaEl) {
            footerMetaEl.textContent = `${look.stylist_name} · ${look.total_price_formatted}`;
        }

        dots.forEach((dot, idx) => {
            const isActive = idx === activeIndex;
            dot.setAttribute('aria-selected', String(isActive));
            dot.classList.toggle('bg-ink', isActive);
            dot.classList.toggle('text-paper', isActive);
            dot.classList.toggle('text-stone', !isActive);
        });
    }

    function updateLookTotals() {
        const look = looks[activeIndex];
        const selections = lookState[activeIndex];
        let total = 0;
        let selectedCount = 0;

        look.items.forEach((item, idx) => {
            if (selections[idx]?.selected) {
                total += Number(item.price || 0);
                selectedCount++;
            }
        });

        const formatted = rupiah(total);
        if (detailTotal) detailTotal.textContent = formatted;
        if (detailAddAllPrice) detailAddAllPrice.textContent = formatted;
        if (detailAddAllBtn) {
            detailAddAllBtn.disabled = selectedCount === 0;
            const labelEl = detailAddAllBtn.querySelector('span:first-child');
            if (labelEl) {
                labelEl.textContent =
                    selectedCount > 0 ? `Add ${selectedCount} to Bag` : 'Pilih Minimal 1 Item';
            }
        }
    }

    function highlightPin(pinIdx) {
        activePinIndex = pinIdx;
        if (detailPins) {
            detailPins.querySelectorAll('[data-tl-pin]').forEach((pin, idx) => {
                pin.classList.toggle('is-active', idx === pinIdx);
                pin.setAttribute('aria-pressed', String(idx === pinIdx));
            });
        }
        if (detailItemsList) {
            detailItemsList.querySelectorAll('[data-tl-item-card]').forEach((card, idx) => {
                card.classList.toggle('is-highlighted', idx === pinIdx);
            });
        }
    }

    function renderDetail() {
        const look = looks[activeIndex];
        const selections = lookState[activeIndex];
        activePinIndex = 0;

        if (detailEyebrow) detailEyebrow.textContent = `LOOK ${look.number} · ${look.occasion || look.category_label}`;
        if (detailTitle) detailTitle.textContent = look.title;
        if (detailImg) {
            detailImg.src = look.image_url;
            detailImg.alt = look.title;
            detailImg.className = `h-full w-full object-cover transition duration-500 ${look.image_position || ''}`;
        }
        if (detailModel) {
            detailModel.textContent = look.model_height
                ? `${look.stylist_name} · ${look.model_height}`
                : look.stylist_name;
        }
        if (detailCount) detailCount.textContent = `${look.items.length} items`;
        if (detailDesc) detailDesc.textContent = look.description;
        if (detailPageLink) detailPageLink.href = look.show_url;
        if (detailFeedback) detailFeedback.classList.add('hidden');

        // Render hotspot pins
        if (detailPins) {
            detailPins.replaceChildren();
            look.items.forEach((item, idx) => {
                const pin = document.createElement('button');
                pin.type = 'button';
                pin.dataset.tlPin = String(idx);
                pin.style.left = `${item.x}%`;
                pin.style.top = `${item.y}%`;
                pin.setAttribute('aria-label', `${idx + 1}. ${item.role}: ${item.name}`);
                pin.setAttribute('aria-pressed', String(idx === 0));
                pin.className = `stylehint-pin ${idx === 0 ? 'is-active' : ''}`;
                const numSpan = document.createElement('span');
                numSpan.textContent = String(idx + 1);
                pin.append(numSpan);
                pin.addEventListener('click', () => {
                    highlightPin(idx);
                    const card = detailItemsList?.querySelector(`[data-tl-item-card="${idx}"]`);
                    card?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                });
                detailPins.append(pin);
            });
        }

        // Render "In this look" sidebar cards
        if (detailItemsList) {
            detailItemsList.replaceChildren();

            look.items.forEach((item, idx) => {
                const state = selections[idx];
                const variantData = item.variant_map[state.sku] || Object.values(item.variant_map)[0];

                const card = document.createElement('div');
                card.dataset.tlItemCard = String(idx);
                card.className = `stylehint-item-row rounded-xl border p-3 transition ${
                    idx === 0 ? 'is-highlighted' : ''
                }`;

                const topRow = document.createElement('div');
                topRow.className = 'flex items-start gap-3';

                const checkbox = document.createElement('input');
                checkbox.type = 'checkbox';
                checkbox.checked = state.selected;
                checkbox.className = 'mt-1 h-4 w-4 cursor-pointer rounded border-line accent-ink';
                checkbox.setAttribute('aria-label', `Sertakan ${item.name}`);
                checkbox.addEventListener('change', () => {
                    state.selected = checkbox.checked;
                    updateLookTotals();
                });

                const thumb = document.createElement('img');
                thumb.src = variantData?.image_url || item.default_image_url;
                thumb.alt = item.name;
                thumb.className = 'h-16 w-12 shrink-0 rounded-lg bg-ecru object-cover';

                const info = document.createElement('div');
                info.className = 'min-w-0 flex-1';

                const roleRow = document.createElement('div');
                roleRow.className = 'flex items-center justify-between gap-2';

                const roleBadge = document.createElement('span');
                roleBadge.className = 'text-[10px] font-semibold uppercase tracking-label text-wine';
                roleBadge.textContent = `#${idx + 1} · ${item.role}`;

                const priceEl = document.createElement('span');
                priceEl.className = 'text-[12.5px] font-semibold text-ink tabular-nums';
                priceEl.textContent = item.price_formatted;
                roleRow.append(roleBadge, priceEl);

                const nameLink = document.createElement('a');
                nameLink.href = item.product_url;
                nameLink.className = 'mt-0.5 block truncate text-[13.5px] font-semibold text-ink hover:text-wine';
                nameLink.textContent = item.name;

                // Variant color pills + size select row
                const controls = document.createElement('div');
                controls.className = 'mt-2 flex flex-wrap items-center gap-2';

                const skus = Object.keys(item.variant_map);
                if (skus.length > 1) {
                    const colorSelect = document.createElement('select');
                    colorSelect.className =
                        'rounded-md border border-line bg-white px-2 py-1 text-[11.5px] font-medium text-ink focus:border-ink focus:outline-none';
                    colorSelect.setAttribute('aria-label', `Warna ${item.name}`);

                    skus.forEach((skuKey) => {
                        const opt = document.createElement('option');
                        opt.value = skuKey;
                        opt.textContent = item.variant_map[skuKey].color;
                        if (skuKey === state.sku) opt.selected = true;
                        colorSelect.append(opt);
                    });

                    colorSelect.addEventListener('change', () => {
                        state.sku = colorSelect.value;
                        const nextVariant = item.variant_map[state.sku];
                        if (nextVariant) {
                            thumb.src = nextVariant.image_url;
                        }
                        renderDetailSizeOptions(sizeSelect, item, state);
                    });
                    controls.append(colorSelect);
                } else {
                    const colorText = document.createElement('span');
                    colorText.className = 'text-[11px] text-stone';
                    colorText.textContent = variantData?.color || item.default_color;
                    controls.append(colorText);
                }

                const sizeSelect = document.createElement('select');
                sizeSelect.className =
                    'rounded-md border border-line bg-white px-2 py-1 text-[11.5px] font-semibold text-ink focus:border-ink focus:outline-none';
                sizeSelect.setAttribute('aria-label', `Ukuran ${item.name}`);
                renderDetailSizeOptions(sizeSelect, item, state);
                sizeSelect.addEventListener('change', () => {
                    state.size = sizeSelect.value;
                });
                controls.append(sizeSelect);

                info.append(roleRow, nameLink, controls);
                topRow.append(checkbox, thumb, info);
                card.append(topRow);

                card.addEventListener('click', (e) => {
                    if (e.target.closest('select, input, a')) return;
                    highlightPin(idx);
                });

                detailItemsList.append(card);
            });
        }

        updateLookTotals();
    }

    function renderDetailSizeOptions(selectEl, item, state) {
        const variantData = item.variant_map[state.sku] || Object.values(item.variant_map)[0];
        const sizeStock = variantData?.sizes || {};
        selectEl.replaceChildren();

        item.sizes.forEach((size) => {
            const stock = Number(sizeStock[size] ?? 0);
            const opt = document.createElement('option');
            opt.value = size;
            opt.textContent = stock > 0 ? `Size ${size}` : `Size ${size} (Habis)`;
            opt.disabled = stock <= 0;
            if (size === state.size) opt.selected = true;
            selectEl.append(opt);
        });
    }

    function applyModeDom(nextMode) {
        mode = nextMode;
        const isDetail = mode === 'detail';

        carouselHeader?.classList.toggle('hidden', isDetail);
        carouselStage?.classList.toggle('hidden', isDetail);
        if (detailStage) {
            detailStage.hidden = !isDetail;
            detailStage.classList.toggle('hidden', !isDetail);
            detailStage.classList.remove('tl-detail-enter');
        }

        if (isDetail) {
            renderDetail();
        } else {
            layoutCarousel();
        }
    }

    function setMode(nextMode) {
        if (nextMode === mode) return;
        const goingToDetail = nextMode === 'detail';

        morphWithFlip({
            getSourceEl: () =>
                goingToDetail
                    ? slides[activeIndex]?.querySelector('.tl-slide-frame img')
                    : detailImg,
            getTargetEl: () =>
                goingToDetail
                    ? detailImg
                    : slides[activeIndex]?.querySelector('.tl-slide-frame img'),
            switchDOM: () => applyModeDom(nextMode),
            getRevealEl: () => (goingToDetail ? detailItemsList : carouselStage),
        });
    }

    function goTo(index) {
        activeIndex = (index + looks.length) % looks.length;
        syncFooterAndHeader();
        layoutCarousel();
        if (mode === 'detail') {
            renderDetail();
        }
    }

    slides.forEach((slide, idx) => {
        slide.addEventListener('click', () => {
            if (idx === activeIndex) {
                setMode('detail');
            } else {
                goTo(idx);
            }
        });
    });

    dots.forEach((dot, idx) => {
        dot.addEventListener('click', () => goTo(idx));
    });

    prevBtn?.addEventListener('click', () => goTo(activeIndex - 1));
    nextBtn?.addEventListener('click', () => goTo(activeIndex + 1));
    openActiveBtn?.addEventListener('click', () => setMode('detail'));
    closeDetailBtn?.addEventListener('click', () => setMode('carousel'));

    // Floating VIEW pill tracks cursor on track
    if (track && viewCursor) {
        track.addEventListener('pointermove', (e) => {
            if (e.pointerType !== 'mouse' || mode !== 'carousel') return;
            const rect = track.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            const nearCenter = Math.abs(x - rect.width / 2) < 170;
            viewCursor.style.opacity = nearCenter ? '1' : '0.45';
            viewCursor.style.left = `${x}px`;
            viewCursor.style.top = `${y}px`;
        });
        track.addEventListener('pointerleave', () => {
            viewCursor.style.left = '50%';
            viewCursor.style.top = '50%';
            viewCursor.style.opacity = '1';
        });
    }

    attachTrackScrub({
        track,
        isActive: () => mode === 'carousel',
        onStep: (dir) => goTo(activeIndex + dir),
        onDragOffset: (dx) => layoutCarousel(dx),
    });

    attach3dTilt({
        container: track,
        isActive: () => mode === 'carousel',
        maxTiltDeg: 15,
        getTargets: () => {
            const centerSlide = slides[activeIndex];
            return {
                inner: centerSlide?.querySelector('[data-tl-3d-inner]') || null,
                shadow: centerSlide?.querySelector('[data-tl-shadow]') || null,
            };
        },
    });

    const tlDetail3dStage = root.querySelector('[data-tl-detail-3d-stage]');
    const tlDetail3dCard = root.querySelector('[data-tl-detail-3d-card]');

    attach3dTilt({
        container: tlDetail3dStage,
        isActive: () => mode === 'detail',
        maxTiltDeg: 10,
        rxProp: '--arc-drx',
        ryProp: '--arc-dry',
        getTargets: () => ({
            inner: tlDetail3dCard,
            shadow: null,
        }),
    });

    // Add All to Bag via JSON fetch
    detailAddAllBtn?.addEventListener('click', async () => {
        const look = looks[activeIndex];
        const selections = lookState[activeIndex];
        const itemsPayload = look.items.map((item, idx) => ({
            slug: item.slug,
            sku: selections[idx].sku,
            size: selections[idx].size,
            selected: selections[idx].selected ? '1' : '',
        }));

        detailAddAllBtn.disabled = true;
        try {
            const res = await fetch(look.cart_url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify({
                    redirect_to: 'back',
                    items: itemsPayload,
                }),
            });
            const data = await res.json();
            if (!res.ok) {
                showFeedbackBanner(
                    detailFeedback,
                    false,
                    data.message || 'Gagal menambahkan produk ke keranjang.',
                );
            } else {
                updateHeaderCartBadge(data.count);
                showFeedbackBanner(
                    detailFeedback,
                    true,
                    data.message,
                    data.cart_url || root.dataset.cartShowUrl,
                );
                window.__bvCartDrawer?.openWith(data.cart, data.message);
            }
        } catch {
            showFeedbackBanner(
                detailFeedback,
                false,
                'Koneksi terganggu. Silakan coba lagi.',
            );
        } finally {
            updateLookTotals();
        }
    });

    // Keyboard support when studio is visible
    root.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowLeft') goTo(activeIndex - 1);
        if (e.key === 'ArrowRight') goTo(activeIndex + 1);
        if (e.key === 'Escape' && mode === 'detail') setMode('carousel');
    });

    window.addEventListener('resize', () => {
        if (mode === 'carousel') layoutCarousel();
    });

    syncFooterAndHeader();
    layoutCarousel();
}

/* -------------------------------------------------------------------------- */
/*  2. Curved Arc Piece Showcase & Quick-Buy Detail Morph                     */
/* -------------------------------------------------------------------------- */

function initArcShowcase(root) {
    const dataNode = root.querySelector('[data-arc-data]');
    if (!dataNode) {
        return;
    }

    let items = [];
    try {
        items = JSON.parse(dataNode.textContent || '[]');
    } catch {
        items = [];
    }
    if (!Array.isArray(items) || items.length === 0) {
        return;
    }

    let activeIndex = Math.min(
        Math.max(0, Number(root.dataset.initialIndex || 0)),
        items.length - 1,
    );
    let mode = 'arc'; // 'arc' | 'detail'
    let selectedSku = items[activeIndex].variants[0]?.sku || '';
    let selectedSize = '';

    const arcStage = root.querySelector('[data-arc-stage]');
    const detailStage = root.querySelector('[data-arc-detail-stage]');
    const track = root.querySelector('[data-arc-track]');
    const cards = Array.from(root.querySelectorAll('[data-arc-card]'));
    const tabs = Array.from(root.querySelectorAll('[data-arc-tab]'));
    const thumbs = Array.from(root.querySelectorAll('[data-arc-thumb]'));
    const counter = root.querySelector('[data-arc-counter]');
    const modeToggleBtn = root.querySelector('[data-arc-mode-toggle]');
    const modeLabel = root.querySelector('[data-arc-mode-label]');
    const openDetailBtn = root.querySelector('[data-arc-open-detail]');
    const prevBtn = root.querySelector('[data-arc-prev]');
    const nextBtn = root.querySelector('[data-arc-next]');

    // Arc info nodes
    const arcCat = root.querySelector('[data-arc-category]');
    const arcTitle = root.querySelector('[data-arc-title]');
    const arcPrice = root.querySelector('[data-arc-price]');
    const arcDesc = root.querySelector('[data-arc-desc]');
    const arcLink = root.querySelector('[data-arc-product-link]');
    const arcSwatches = root.querySelector('[data-arc-swatches]');
    const arcSizes = root.querySelector('[data-arc-sizes]');
    const arcAddBtn = root.querySelector('[data-arc-add-btn]');
    const arcFeedback = root.querySelector('[data-arc-feedback]');

    // Detail nodes
    const detImg = root.querySelector('[data-arc-detail-img]');
    const detCat = root.querySelector('[data-arc-detail-category]');
    const detTitle = root.querySelector('[data-arc-detail-title]');
    const detPrice = root.querySelector('[data-arc-detail-price]');
    const detDesc = root.querySelector('[data-arc-detail-desc]');
    const detColorLabel = root.querySelector('[data-arc-detail-color-label]');
    const detSwatches = root.querySelector('[data-arc-detail-swatches]');
    const detSizes = root.querySelector('[data-arc-detail-sizes]');
    const detAddBtn = root.querySelector('[data-arc-detail-add-btn]');
    const detLink = root.querySelector('[data-arc-detail-link]');
    const detFeedback = root.querySelector('[data-arc-detail-feedback]');

    function currentItem() {
        return items[activeIndex];
    }

    function currentVariant() {
        const item = currentItem();
        return item.variants.find((v) => v.sku === selectedSku) || item.variants[0];
    }

    function layoutArc(dragOffset = 0) {
        const width = track?.clientWidth || 900;
        const stepX = width >= 1100 ? 215 : width >= 768 ? 160 : 112;
        const stepY = width >= 768 ? 44 : 30;
        const baseY = width >= 1024 ? -28 : -14;
        const dragStepProgress = dragOffset / stepX;

        cards.forEach((card, idx) => {
            const diff = wrapOffset(idx, activeIndex, items.length);
            const abs = Math.abs(diff);
            const continuousOffset = diff + dragStepProgress;
            const x = diff * stepX + dragOffset;
            const y = baseY - diff * stepY + Math.pow(continuousOffset, 2) * 14 - dragOffset * 0.16;
            const z = diff === 0 && dragOffset === 0 ? 85 : -Math.abs(continuousOffset) * 215;
            const scale = diff === 0 ? 1.08 : abs === 1 ? 0.85 : abs === 2 ? 0.65 : 0.48;
            const rotateY = Math.max(-52, Math.min(52, continuousOffset * -32));
            const rotateZ = continuousOffset * -2.6;
            const opacity = abs > 2 ? 0 : diff === 0 ? 1 : abs === 1 ? 0.88 : 0.6;
            const zIndex = 20 - abs;
            const isCenter = diff === 0;

            card.classList.toggle('is-center', isCenter);
            card.style.transitionDuration = dragOffset !== 0 ? '0ms' : '';
            card.style.transform = `translate3d(calc(-50% + ${x}px), calc(-50% + ${y}px), ${z}px) rotateY(${rotateY}deg) rotateZ(${rotateZ}deg) scale(${scale})`;
            card.style.opacity = String(opacity);
            card.style.zIndex = String(zIndex);
            card.style.pointerEvents = abs > 2 ? 'none' : 'auto';

            const inner = card.querySelector('[data-arc-3d-inner]');
            const media = card.querySelector('.arc-card-3d-media');
            const shadow = card.querySelector('[data-arc-shadow]');
            if (media) {
                media.style.filter = isCenter ? '' : `blur(${abs === 1 ? 1.2 : 3}px)`;
            }
            if (!isCenter) {
                if (inner) {
                    inner.style.setProperty('--arc-rx', '0deg');
                    inner.style.setProperty('--arc-ry', '0deg');
                }
                if (shadow) {
                    shadow.style.setProperty('--arc-sx', '0px');
                    shadow.style.setProperty('--arc-ss', '1');
                }
            }
        });
    }

    function renderSelectors() {
        const item = currentItem();
        const variant = currentVariant();

        if (detColorLabel && variant) {
            detColorLabel.textContent = variant.color;
        }
        if (detImg && variant) {
            detImg.src = variant.image_url;
            detImg.alt = item.name;
            detImg.className = variant.is_cutout
                ? 'h-full w-full object-contain drop-shadow-[0_26px_28px_rgba(20,19,18,0.24)] transition duration-500'
                : 'h-full w-full rounded-xl object-cover transition duration-500';
        }
        const activeArcImg = cards[activeIndex]?.querySelector('img');
        if (activeArcImg && variant) {
            activeArcImg.src = variant.image_url;
        }

        // Render color swatches in both Arc and Detail
        [arcSwatches, detSwatches].forEach((container) => {
            if (!container) return;
            container.replaceChildren();
            item.variants.forEach((v) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.title = v.color;
                btn.setAttribute('aria-label', `Warna ${v.color}`);
                btn.style.setProperty('--swatch-color', v.hex);
                btn.className = `swatch-button ${v.sku === variant.sku ? 'is-active' : ''}`;
                btn.addEventListener('click', () => {
                    selectedSku = v.sku;
                    if (variant.size_stock?.[selectedSize] <= 0) {
                        selectedSize = '';
                    }
                    renderSelectors();
                });
                container.append(btn);
            });
        });

        // Render size buttons in both Arc and Detail
        [arcSizes, detSizes].forEach((container) => {
            if (!container) return;
            container.replaceChildren();
            item.sizes.forEach((size) => {
                const stock = Number(variant?.size_stock?.[size] ?? 0);
                const isSelected = selectedSize === size;
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.textContent = size;
                btn.disabled = stock <= 0;
                btn.className = `min-h-10 rounded-md border px-2 text-[12px] font-semibold transition ${
                    stock <= 0
                        ? 'cursor-not-allowed border-dashed border-line bg-paper text-stone/50 line-through'
                        : isSelected
                          ? 'border-ink bg-ink text-paper'
                          : 'border-line bg-white text-ink hover:border-ink'
                }`;
                btn.addEventListener('click', () => {
                    selectedSize = size;
                    renderSelectors();
                });
                container.append(btn);
            });
        });

        const addLabel = selectedSize ? `Add to bag · Size ${selectedSize}` : 'Select a size';
        if (arcAddBtn) arcAddBtn.textContent = addLabel;
        if (detAddBtn) detAddBtn.textContent = addLabel;
    }

    function syncContent() {
        const item = currentItem();
        const totalStr = String(items.length).padStart(2, '0');
        const currentStr = String(activeIndex + 1).padStart(2, '0');

        if (counter) counter.textContent = `${currentStr} / ${totalStr}`;
        if (arcCat) arcCat.textContent = item.category_label;
        if (arcTitle) {
            arcTitle.textContent = item.name;
            if (!prefersReducedMotion()) {
                arcTitle.classList.remove('arc-info-pop');
                void arcTitle.offsetWidth;
                arcTitle.classList.add('arc-info-pop');
            }
        }
        if (arcPrice) arcPrice.textContent = item.price_formatted;
        if (arcDesc) arcDesc.textContent = item.description;
        if (arcLink) arcLink.href = item.url;

        if (detCat) detCat.textContent = item.category_label;
        if (detTitle) detTitle.textContent = item.name;
        if (detPrice) detPrice.textContent = item.price_formatted;
        if (detDesc) detDesc.textContent = item.description;
        if (detLink) detLink.href = item.url;

        arcFeedback?.classList.add('hidden');
        detFeedback?.classList.add('hidden');

        tabs.forEach((tab, idx) => {
            const active = idx === activeIndex;
            tab.classList.toggle('bg-ink', active);
            tab.classList.toggle('text-paper', active);
            tab.classList.toggle('text-stone', !active);
            const nameSpan = tab.querySelector('.arc-tab-name');
            if (nameSpan) {
                nameSpan.classList.toggle('sm:inline', active);
            }
        });

        thumbs.forEach((thumb, idx) => {
            const active = idx === activeIndex;
            thumb.classList.toggle('border-ink', active);
            thumb.classList.toggle('ring-2', active);
            thumb.classList.toggle('ring-ink', active);
            thumb.classList.toggle('ring-offset-2', active);
            thumb.classList.toggle('border-line', !active);
            thumb.classList.toggle('opacity-65', !active);
        });

        renderSelectors();
    }

    function applyArcModeDom(nextMode) {
        mode = nextMode;
        const isDetail = mode === 'detail';
        arcStage?.classList.toggle('hidden', isDetail);
        if (detailStage) {
            detailStage.hidden = !isDetail;
            detailStage.classList.toggle('hidden', !isDetail);
            detailStage.classList.remove('tl-detail-enter');
        }
        if (modeLabel) {
            modeLabel.textContent = isDetail ? 'Arc Showcase' : 'Quick-Buy View';
        }
        if (!isDetail) {
            layoutArc();
        }
    }

    function setMode(nextMode) {
        if (nextMode === mode) return;
        const goingToDetail = nextMode === 'detail';

        morphWithFlip({
            getSourceEl: () =>
                goingToDetail ? cards[activeIndex]?.querySelector('img') : detImg,
            getTargetEl: () =>
                goingToDetail ? detImg : cards[activeIndex]?.querySelector('img'),
            switchDOM: () => applyArcModeDom(nextMode),
            getRevealEl: () => (goingToDetail ? detTitle?.parentElement : arcStage),
        });
    }

    function goTo(index) {
        activeIndex = (index + items.length) % items.length;
        selectedSku = items[activeIndex].variants[0]?.sku || '';
        selectedSize = '';
        syncContent();
        layoutArc();
    }

    async function handleAddToBag(feedbackEl, buttonEl) {
        const item = currentItem();
        if (!selectedSize) {
            showFeedbackBanner(feedbackEl, false, 'Pilih ukuran terlebih dahulu sebelum menambahkan ke keranjang.');
            return;
        }

        const originalLabel = buttonEl.textContent;
        buttonEl.disabled = true;
        buttonEl.textContent = 'Menambahkan...';

        try {
            const res = await fetch(root.dataset.cartAddUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify({
                    slug: item.slug,
                    sku: selectedSku,
                    size: selectedSize,
                    quantity: 1,
                }),
            });
            const data = await res.json();
            if (!res.ok) {
                showFeedbackBanner(feedbackEl, false, data.message || 'Gagal menambahkan produk.');
            } else {
                updateHeaderCartBadge(data.count);
                showFeedbackBanner(
                    feedbackEl,
                    true,
                    data.message,
                    data.cart_url || root.dataset.cartShowUrl,
                );
                window.__bvCartDrawer?.openWith(data.cart, data.message);
            }
        } catch {
            showFeedbackBanner(feedbackEl, false, 'Koneksi terganggu. Silakan coba lagi.');
        } finally {
            buttonEl.disabled = false;
            buttonEl.textContent = originalLabel;
        }
    }

    cards.forEach((card, idx) => {
        card.addEventListener('click', () => {
            if (idx === activeIndex) {
                setMode('detail');
            } else {
                goTo(idx);
            }
        });
    });

    tabs.forEach((tab, idx) => tab.addEventListener('click', () => goTo(idx)));
    thumbs.forEach((thumb, idx) => thumb.addEventListener('click', () => goTo(idx)));
    prevBtn?.addEventListener('click', () => goTo(activeIndex - 1));
    nextBtn?.addEventListener('click', () => goTo(activeIndex + 1));
    openDetailBtn?.addEventListener('click', () => setMode('detail'));
    modeToggleBtn?.addEventListener('click', () =>
        setMode(mode === 'arc' ? 'detail' : 'arc'),
    );

    arcAddBtn?.addEventListener('click', () => handleAddToBag(arcFeedback, arcAddBtn));
    detAddBtn?.addEventListener('click', () => handleAddToBag(detFeedback, detAddBtn));

    attachTrackScrub({
        track,
        isActive: () => mode === 'arc',
        onStep: (dir) => goTo(activeIndex + dir),
        onDragOffset: (dx) => layoutArc(dx),
    });

    // Smooth 3D mouse-tilt parallax + dynamic shadow tracking for Arc & Detail stages
    attach3dTilt({
        container: track,
        isActive: () => mode === 'arc',
        maxTiltDeg: 20,
        getTargets: () => {
            const centerCard = cards[activeIndex];
            return {
                inner: centerCard?.querySelector('[data-arc-3d-inner]') || null,
                shadow: centerCard?.querySelector('[data-arc-shadow]') || null,
            };
        },
    });

    const detail3dStage = root.querySelector('[data-arc-detail-3d-stage]');
    const detail3dCard = root.querySelector('[data-arc-detail-3d-card]');
    const detail3dShadow = root.querySelector('[data-arc-detail-shadow]');

    attach3dTilt({
        container: detail3dStage,
        isActive: () => mode === 'detail',
        maxTiltDeg: 14,
        rxProp: '--arc-drx',
        ryProp: '--arc-dry',
        getTargets: () => ({
            inner: detail3dCard,
            shadow: detail3dShadow,
        }),
    });

    window.addEventListener('resize', () => {
        if (mode === 'arc') layoutArc();
    });

    syncContent();
    layoutArc();
}

/* -------------------------------------------------------------------------- */
/*  3. Dark Editorial "Lumina Slider"                                         */
/* -------------------------------------------------------------------------- */

function initLuminaSlider(root) {
    const slides = Array.from(root.querySelectorAll('[data-lumina-slide]'));
    if (slides.length <= 1) {
        return;
    }

    let current = 0;
    const prevBtn = root.querySelector('[data-lumina-prev]');
    const nextBtn = root.querySelector('[data-lumina-next]');

    function show(idx) {
        current = (idx + slides.length) % slides.length;
        slides.forEach((slide, i) => {
            const active = i === current;
            slide.classList.toggle('opacity-100', active);
            slide.classList.toggle('scale-100', active);
            slide.classList.toggle('z-10', active);
            slide.classList.toggle('opacity-0', !active);
            slide.classList.toggle('scale-105', !active);
            slide.classList.toggle('pointer-events-none', !active);
            slide.classList.toggle('z-0', !active);
        });
    }

    prevBtn?.addEventListener('click', () => show(current - 1));
    nextBtn?.addEventListener('click', () => show(current + 1));
}

export function bootLookbookStudios() {
    document.querySelectorAll('[data-try-look-studio]').forEach(initTryLookStudio);
    document.querySelectorAll('[data-arc-showcase]').forEach(initArcShowcase);
    document.querySelectorAll('[data-lumina-slider]').forEach(initLuminaSlider);
}
