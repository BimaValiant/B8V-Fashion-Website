const getCsrfToken = () =>
    document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

const prefersReducedMotion = () =>
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function initStaggeredProductGrid() {
    const cards = Array.from(document.querySelectorAll('[data-catalog-grid] [data-product-card]'));
    if (cards.length === 0) {
        return;
    }

    if (prefersReducedMotion() || typeof IntersectionObserver === 'undefined') {
        cards.forEach((card) => card.classList.add('is-revealed'));
        return;
    }

    let visibleBatch = 0;
    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                const card = entry.target;
                const delay = Math.min((visibleBatch % 4) * 55, 165);
                visibleBatch++;
                card.style.transitionDelay = `${delay}ms`;
                card.classList.add('is-revealed');
                observer.unobserve(card);
                window.setTimeout(() => {
                    card.style.transitionDelay = '';
                }, delay + 600);
            });
        },
        { threshold: 0.08, rootMargin: '0px 0px -24px 0px' },
    );

    cards.forEach((card) => {
        card.classList.add('catalog-card-reveal');
        observer.observe(card);
    });
}

function initSectionScrollReveals() {
    const blocks = Array.from(document.querySelectorAll('[data-reveal-block]'));
    const staggerGroups = Array.from(document.querySelectorAll('[data-reveal-stagger]'));

    if (prefersReducedMotion() || typeof IntersectionObserver === 'undefined') {
        blocks.forEach((el) => el.classList.add('is-revealed'));
        staggerGroups.forEach((group) => {
            group.querySelectorAll('[data-stagger-item]').forEach((item) => item.classList.add('is-revealed'));
        });
        return;
    }

    const blockObserver = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-revealed');
                blockObserver.unobserve(entry.target);
            });
        },
        { threshold: 0.08, rootMargin: '0px 0px -20px 0px' },
    );

    blocks.forEach((el) => {
        el.classList.add('bv-reveal-block');
        blockObserver.observe(el);
    });

    const staggerObserver = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                const items = Array.from(entry.target.querySelectorAll('[data-stagger-item]'));
                items.forEach((item, idx) => {
                    const delay = Math.min(idx * 70, 280);
                    item.style.transitionDelay = `${delay}ms`;
                    item.classList.add('is-revealed');
                    window.setTimeout(() => {
                        item.style.transitionDelay = '';
                    }, delay + 600);
                });
                staggerObserver.unobserve(entry.target);
            });
        },
        { threshold: 0.08, rootMargin: '0px 0px -20px 0px' },
    );

    staggerGroups.forEach((group) => {
        group.querySelectorAll('[data-stagger-item]').forEach((item) => {
            item.classList.add('catalog-card-reveal');
        });
        staggerObserver.observe(group);
    });
}

function syncHeaderWishlistBadge(count) {
    const wishlistLink = document.querySelector('[data-wishlist-link]');
    if (!wishlistLink) return;

    let badge = wishlistLink.querySelector('[data-wishlist-badge]');
    if (count > 0) {
        if (!badge) {
            badge = document.createElement('span');
            badge.dataset.wishlistBadge = '';
            badge.className =
                'absolute right-0 top-0 flex h-4 min-w-4 items-center justify-center rounded-full bg-wine px-1 text-[9px] font-semibold leading-none text-paper tabular-nums';
            badge.setAttribute('aria-hidden', 'true');
            wishlistLink.append(badge);
        }
        badge.textContent = count > 9 ? '9+' : String(count);
        badge.classList.remove('hidden');
        wishlistLink.setAttribute('aria-label', `Daftar favorit, ${count} produk`);
    } else if (badge) {
        badge.classList.add('hidden');
        wishlistLink.setAttribute('aria-label', 'Daftar favorit');
    }
}

function initWishlistHeartPop() {
    document.addEventListener('submit', async (e) => {
        const form = e.target.closest('[data-wishlist-form]');
        if (!form) return;

        e.preventDefault();
        const slug = form.dataset.wishlistSlug;
        const productName = form.dataset.productName || 'produk';
        const btn = form.querySelector('.wishlist-btn');
        if (!slug || !btn) return;

        btn.disabled = true;

        try {
            const res = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify({ slug }),
            });
            const data = await res.json();
            if (!res.ok) {
                form.submit();
                return;
            }

            const added = Boolean(data.added);
            syncHeaderWishlistBadge(Number(data.count || 0));

            document
                .querySelectorAll(`[data-wishlist-form][data-wishlist-slug="${CSS.escape(slug)}"] .wishlist-btn`)
                .forEach((targetBtn) => {
                    targetBtn.classList.toggle('is-active', added);
                    targetBtn.setAttribute('aria-pressed', String(added));
                    const label = added
                        ? `Hapus ${productName} dari favorit`
                        : `Tambah ${productName} ke favorit`;
                    targetBtn.setAttribute('aria-label', label);
                    targetBtn.setAttribute('title', label);
                    const svg = targetBtn.querySelector('svg');
                    if (svg) svg.setAttribute('fill', added ? 'currentColor' : 'none');

                    if (!prefersReducedMotion()) {
                        targetBtn.classList.remove('is-popping');
                        void targetBtn.offsetWidth;
                        targetBtn.classList.add('is-popping');
                    }
                });
        } catch {
            form.submit();
        } finally {
            btn.disabled = false;
        }
    });
}

function initAnnouncementTicker() {
    const ticker = document.querySelector('[data-announcement-ticker]');
    if (!ticker || prefersReducedMotion()) return;

    const messages = [
        'Gratis ongkir untuk pembelian di atas Rp 300.000',
        'Tukar ukuran mudah langsung dari halaman akun',
        'Kurasi Try the Look — padu padan siap pakai dari stylist B&V',
    ];
    let idx = 0;

    window.setInterval(() => {
        idx = (idx + 1) % messages.length;
        ticker.style.opacity = '0';
        window.setTimeout(() => {
            ticker.textContent = messages[idx];
            ticker.style.opacity = '1';
        }, 260);
    }, 4500);
}

function initProductCardQuickAdd() {
    const cards = Array.from(document.querySelectorAll('[data-product-card]'));
    if (cards.length === 0) {
        return;
    }

    cards.forEach((card) => {
        const quickBox = card.querySelector('[data-card-quick-add]');
        if (!quickBox) return;

        const statusEl = quickBox.querySelector('[data-quick-add-status]');
        const sizeButtons = Array.from(quickBox.querySelectorAll('[data-quick-size-btn]'));
        const swatches = Array.from(card.querySelectorAll('[data-swatch]'));

        function syncQuickAddForSwatch(swatchBtn) {
            if (!swatchBtn) return;
            if (statusEl) statusEl.textContent = swatchBtn.dataset.color || '';

            let stockMap = {};
            try {
                stockMap = JSON.parse(swatchBtn.dataset.sizeStock || '{}');
            } catch {
                stockMap = {};
            }

            sizeButtons.forEach((btn) => {
                const size = btn.dataset.quickSizeBtn;
                const stock = Number(stockMap[size] ?? 0);
                btn.disabled = stock <= 0;
                btn.className = `inline-flex h-7 items-center justify-center rounded-md border px-1 text-[10.5px] font-semibold tabular-nums transition duration-150 ${
                    stock <= 0
                        ? 'cursor-not-allowed border-dashed border-line bg-paper text-stone/45 line-through'
                        : 'border-line bg-paper/70 text-ink hover:border-ink hover:bg-ink hover:text-paper'
                }`;
            });
        }

        swatches.forEach((swatchBtn) => {
            swatchBtn.addEventListener('click', () => {
                syncQuickAddForSwatch(swatchBtn);
            });
        });

        sizeButtons.forEach((btn) => {
            btn.addEventListener('click', async (e) => {
                e.preventDefault();
                e.stopPropagation();
                if (btn.disabled) return;

                const activeSwatch = card.querySelector('[data-swatch].is-active') || swatches[0];
                const sku = activeSwatch?.dataset.sku || '';
                const size = btn.dataset.quickSizeBtn;
                const slug = card.dataset.slug;
                const addUrl = card.dataset.cartAddUrl;
                if (!slug || !size || !addUrl) return;

                const originalText = btn.textContent;
                btn.disabled = true;
                btn.textContent = '···';

                try {
                    const res = await fetch(addUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': getCsrfToken(),
                        },
                        body: JSON.stringify({
                            slug,
                            sku,
                            size,
                            quantity: 1,
                        }),
                    });
                    const data = await res.json();
                    if (res.ok) {
                        btn.textContent = '✓';
                        if (statusEl) statusEl.textContent = 'Ditambahkan';
                        window.__bvCartDrawer?.openWith(data.cart, data.message);
                        window.setTimeout(() => {
                            btn.textContent = originalText;
                            if (statusEl && activeSwatch) {
                                statusEl.textContent = activeSwatch.dataset.color || '';
                            }
                        }, 1100);
                    } else {
                        btn.textContent = originalText;
                        if (statusEl) statusEl.textContent = data.message || 'Stok habis';
                    }
                } catch {
                    btn.textContent = originalText;
                } finally {
                    btn.disabled = false;
                }
            });
        });
    });
}

function initCategoryHighlightTabs() {
    const root = document.querySelector('[data-category-highlights]');
    if (!root) return;

    const tabs = Array.from(root.querySelectorAll('[data-highlight-tab]'));
    const panels = Array.from(root.querySelectorAll('[data-highlight-panel]'));
    const moreLink = root.querySelector('[data-highlight-more-link]');

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            const targetKey = tab.dataset.highlightTab;

            tabs.forEach((btn) => {
                const active = btn === tab;
                btn.setAttribute('aria-selected', String(active));
                btn.classList.toggle('is-active', active);
                btn.classList.toggle('bg-ink', active);
                btn.classList.toggle('text-paper', active);
                btn.classList.toggle('border-ink', active);
                btn.classList.toggle('bg-white', !active);
                btn.classList.toggle('border-line', !active);
            });

            if (moreLink) {
                moreLink.href = tab.dataset.highlightLink || moreLink.href;
                moreLink.textContent = tab.dataset.highlightLinkLabel || moreLink.textContent;
            }

            panels.forEach((panel) => {
                const match = panel.dataset.highlightPanel === targetKey;
                panel.hidden = !match;
                panel.classList.toggle('hidden', !match);
                panel.classList.toggle('grid', match);

                if (match && !prefersReducedMotion()) {
                    panel.animate(
                        [
                            { opacity: 0, transform: 'translate3d(0, 10px, 0)' },
                            { opacity: 1, transform: 'translate3d(0, 0, 0)' },
                        ],
                        { duration: 280, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' },
                    );
                }
            });
        });
    });
}

function initProductStickyBar() {
    const bar = document.querySelector('[data-product-sticky-bar]');
    const mainBtn = document.querySelector('[data-add-to-cart-button]');
    const triggerBtn = bar?.querySelector('[data-sticky-add-trigger]');
    const form = document.querySelector('[data-ajax-cart-form]');
    if (!bar || !mainBtn || !triggerBtn || !form || typeof IntersectionObserver === 'undefined') {
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            const entry = entries[0];
            const show = !entry.isIntersecting && entry.boundingClientRect.top < 0;
            bar.classList.toggle('translate-y-full', !show);
            bar.classList.toggle('pointer-events-none', !show);
            bar.setAttribute('aria-hidden', String(!show));
        },
        { threshold: 0 },
    );
    observer.observe(mainBtn);

    triggerBtn.addEventListener('click', () => {
        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
        } else {
            mainBtn.click();
        }
    });
}

function initCartPageLiveUpdates() {
    const root = document.querySelector('[data-cart-page]');
    if (!root) return;

    const updateUrl = root.dataset.updateUrl;
    const removeUrl = root.dataset.removeUrl;
    const shippingBox = root.querySelector('[data-cart-page-shipping-box]');
    const subtotalEl = root.querySelector('[data-cart-page-subtotal]');
    const shippingEl = root.querySelector('[data-cart-page-shipping]');
    const totalEl = root.querySelector('[data-cart-page-total]');

    function syncCartBadge(count) {
        const cartLink = document.querySelector('[data-cart-link]');
        if (!cartLink) return;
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
        } else if (badge) {
            badge.classList.add('hidden');
        }
    }

    function applyCartSummary(cart) {
        if (!cart) return;
        syncCartBadge(cart.count);

        if (cart.count === 0) {
            window.location.reload();
            return;
        }

        if (subtotalEl) subtotalEl.textContent = cart.subtotal_formatted;
        if (shippingEl) {
            shippingEl.textContent = cart.shipping_formatted;
            shippingEl.classList.toggle('text-wine', cart.shipping === 0);
            shippingEl.classList.toggle('text-ink', cart.shipping !== 0);
        }
        if (totalEl) totalEl.textContent = cart.total_formatted;

        if (shippingBox) {
            shippingBox.replaceChildren();
            const wrap = document.createElement('div');
            if (cart.free_shipping_remaining <= 0) {
                wrap.className = 'rounded-md border border-line bg-white px-4 py-3.5 text-[13px] font-medium text-ink';
                wrap.textContent = 'Pesanan ini sudah dapat gratis ongkir.';
            } else {
                wrap.className = 'rounded-md border border-line bg-white p-4';
                const p = document.createElement('p');
                p.className = 'text-[13px] text-stone';
                p.textContent = `Tambah ${cart.free_shipping_remaining_formatted} lagi untuk mendapatkan gratis ongkir.`;
                const barBg = document.createElement('div');
                barBg.className = 'mt-2.5 h-1.5 overflow-hidden rounded-full bg-ecru';
                const barFill = document.createElement('div');
                barFill.className = 'h-full rounded-full bg-ink transition-[width] duration-500';
                barFill.style.width = `${cart.free_shipping_progress}%`;
                barBg.append(barFill);
                wrap.append(p, barBg);
            }
            shippingBox.append(wrap);
        }

        const itemMap = new Map((cart.items || []).map((it) => [it.key, it]));
        root.querySelectorAll('[data-cart-item]').forEach((row) => {
            const key = row.dataset.cartItem;
            const item = itemMap.get(key);
            if (!item) {
                row.remove();
                return;
            }
            const lineEl = row.querySelector('[data-cart-line-total]');
            if (lineEl) lineEl.textContent = item.line_total_formatted;
            const input = row.querySelector('input[name="quantity"]');
            if (input) input.value = String(item.quantity);
        });
    }

    async function sendUpdate(key, quantity) {
        const res = await fetch(updateUrl, {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
            body: JSON.stringify({ key, quantity }),
        });
        if (res.ok) {
            const data = await res.json();
            applyCartSummary(data.cart);
        }
    }

    root.querySelectorAll('[data-cart-page-update]').forEach((form) => {
        const keyInput = form.querySelector('input[name="key"]');
        const qtyInput = form.querySelector('input[name="quantity"]');
        const max = Number(qtyInput?.getAttribute('max') || 99);

        form.querySelectorAll('[data-cart-step]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const delta = Number(btn.dataset.cartStep || 0);
                const nextQty = Math.max(0, Math.min(max, Number(qtyInput.value || 1) + delta));
                qtyInput.value = String(nextQty);
                sendUpdate(keyInput.value, nextQty);
            });
        });

        form.addEventListener('submit', (e) => {
            e.preventDefault();
            sendUpdate(keyInput.value, Number(qtyInput.value || 1));
        });
    });

    root.querySelectorAll('[data-cart-page-remove]').forEach((form) => {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const key = form.querySelector('input[name="key"]')?.value;
            const res = await fetch(removeUrl, {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify({ key }),
            });
            if (res.ok) {
                const data = await res.json();
                applyCartSummary(data.cart);
            }
        });
    });
}

export function bootCatalogPolish() {
    initStaggeredProductGrid();
    initSectionScrollReveals();
    initCategoryHighlightTabs();
    initProductCardQuickAdd();
    initWishlistHeartPop();
    initAnnouncementTicker();
    initProductStickyBar();
    initCartPageLiveUpdates();
}
