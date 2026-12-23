const getCsrfToken = () =>
    document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

function syncHeaderCartBadge(count) {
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

export function bootCartDrawer() {
    const drawer = document.querySelector('[data-cart-drawer]');
    if (!drawer) {
        return;
    }

    const summaryUrl = drawer.dataset.summaryUrl;
    const updateUrl = drawer.dataset.updateUrl;
    const removeUrl = drawer.dataset.removeUrl;

    const countEl = drawer.querySelector('[data-cart-drawer-count]');
    const shippingWrap = drawer.querySelector('[data-cart-drawer-shipping-wrap]');
    const shippingText = drawer.querySelector('[data-cart-drawer-shipping-text]');
    const shippingPct = drawer.querySelector('[data-cart-drawer-shipping-pct]');
    const shippingBar = drawer.querySelector('[data-cart-drawer-shipping-bar]');
    const noticeEl = drawer.querySelector('[data-cart-drawer-notice]');
    const itemsEl = drawer.querySelector('[data-cart-drawer-items]');
    const emptyEl = drawer.querySelector('[data-cart-drawer-empty]');
    const footerEl = drawer.querySelector('[data-cart-drawer-footer]');
    const subtotalEl = drawer.querySelector('[data-cart-drawer-subtotal]');
    const shippingEl = drawer.querySelector('[data-cart-drawer-shipping]');
    const totalEl = drawer.querySelector('[data-cart-drawer-total]');
    const closeButtons = Array.from(drawer.querySelectorAll('[data-cart-drawer-close]'));

    let isOpen = false;
    let lastFocused = null;
    let cartData = null;

    try {
        const initialNode = drawer.querySelector('[data-cart-drawer-initial]');
        cartData = initialNode ? JSON.parse(initialNode.textContent || 'null') : null;
    } catch {
        cartData = null;
    }

    function setNotice(message = '', ok = true) {
        if (!noticeEl) return;
        if (!message) {
            noticeEl.classList.add('hidden');
            noticeEl.textContent = '';
            return;
        }
        noticeEl.className = `mx-5 mt-4 rounded-lg border px-3.5 py-2.5 text-[12.5px] font-medium ${
            ok
                ? 'border-ink/15 bg-white text-ink shadow-xs'
                : 'border-wine/25 bg-wine/10 text-wine'
        }`;
        noticeEl.textContent = message;
        noticeEl.classList.remove('hidden');
    }

    async function mutateItem(url, method, payload) {
        try {
            const res = await fetch(url, {
                method,
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify(payload),
            });
            const data = await res.json();
            if (!res.ok) {
                setNotice(data.message || 'Gagal memperbarui keranjang.', false);
                return;
            }
            if (data.cart) {
                render(data.cart);
            }
            if (data.message) {
                setNotice(data.message, true);
            }
        } catch {
            setNotice('Koneksi terganggu. Silakan coba lagi.', false);
        }
    }

    function render(cart) {
        if (!cart) return;
        cartData = cart;
        syncHeaderCartBadge(cart.count);

        if (countEl) {
            countEl.textContent = `${cart.count} item`;
        }

        const hasItems = Array.isArray(cart.items) && cart.items.length > 0;
        emptyEl?.classList.toggle('hidden', hasItems);
        itemsEl?.classList.toggle('hidden', !hasItems);
        footerEl?.classList.toggle('hidden', !hasItems);
        shippingWrap?.classList.toggle('hidden', !hasItems);

        if (hasItems && shippingText && shippingPct && shippingBar) {
            const unlocked = cart.free_shipping_remaining <= 0;
            shippingText.replaceChildren();

            if (unlocked) {
                const strong = document.createElement('strong');
                strong.className = 'text-wine';
                strong.textContent = 'Gratis Ongkir aktif!';
                shippingText.append(strong, document.createTextNode(' Pesanan bebas ongkos kirim.'));
            } else {
                const amt = document.createElement('strong');
                amt.className = 'text-ink tabular-nums';
                amt.textContent = cart.free_shipping_remaining_formatted;
                shippingText.append(
                    document.createTextNode('Tambah '),
                    amt,
                    document.createTextNode(' lagi untuk Gratis Ongkir'),
                );
            }

            shippingPct.textContent = `${cart.free_shipping_progress}%`;
            shippingBar.style.width = `${cart.free_shipping_progress}%`;
            shippingBar.classList.toggle('bg-wine', unlocked);
            shippingBar.classList.toggle('bg-ink', !unlocked);
        }

        if (subtotalEl) subtotalEl.textContent = cart.subtotal_formatted;
        if (shippingEl) shippingEl.textContent = cart.shipping_formatted;
        if (totalEl) totalEl.textContent = cart.total_formatted;

        if (!itemsEl) return;
        itemsEl.replaceChildren();

        cart.items.forEach((item) => {
            const row = document.createElement('article');
            row.className = 'flex gap-3.5 py-4';
            row.dataset.cartDrawerItem = item.key;

            const imgLink = document.createElement('a');
            imgLink.href = item.url;
            imgLink.className = 'block h-24 w-[76px] shrink-0 overflow-hidden rounded-lg bg-ecru';
            const img = document.createElement('img');
            img.src = item.image_url;
            img.alt = item.name;
            img.className = 'h-full w-full object-cover';
            imgLink.append(img);

            const body = document.createElement('div');
            body.className = 'flex min-w-0 flex-1 flex-col justify-between';

            const top = document.createElement('div');
            top.className = 'flex items-start justify-between gap-2';

            const metaCol = document.createElement('div');
            metaCol.className = 'min-w-0';

            const catLine = document.createElement('p');
            catLine.className = 'text-[10px] font-semibold uppercase tracking-label text-stone';
            catLine.textContent = `${item.category_label} · ${item.color}`;

            const nameLink = document.createElement('a');
            nameLink.href = item.url;
            nameLink.className = 'mt-0.5 block truncate text-[13.5px] font-semibold text-ink hover:text-wine';
            nameLink.textContent = item.name;

            const sizeLine = document.createElement('p');
            sizeLine.className = 'mt-0.5 text-[11.5px] text-stone';
            sizeLine.textContent = `Size ${item.size} · ${item.unit_price_formatted}`;

            metaCol.append(catLine, nameLink, sizeLine);

            const lineTotal = document.createElement('span');
            lineTotal.className = 'shrink-0 text-[13px] font-semibold text-ink tabular-nums';
            lineTotal.textContent = item.line_total_formatted;

            top.append(metaCol, lineTotal);

            const actions = document.createElement('div');
            actions.className = 'mt-2.5 flex items-center justify-between gap-3';

            const stepper = document.createElement('div');
            stepper.className = 'inline-flex items-center rounded-md border border-line bg-white';

            const decBtn = document.createElement('button');
            decBtn.type = 'button';
            decBtn.className = 'flex h-7 w-7 items-center justify-center text-[13px] font-semibold text-ink transition hover:bg-ecru';
            decBtn.setAttribute('aria-label', `Kurangi jumlah ${item.name}`);
            decBtn.textContent = '−';
            decBtn.addEventListener('click', () => {
                decBtn.disabled = true;
                mutateItem(updateUrl, 'PATCH', {
                    key: item.key,
                    quantity: item.quantity - 1,
                });
            });

            const qtyVal = document.createElement('span');
            qtyVal.className = 'min-w-7 text-center text-[12px] font-semibold text-ink tabular-nums';
            qtyVal.textContent = String(item.quantity);

            const incBtn = document.createElement('button');
            incBtn.type = 'button';
            incBtn.disabled = item.quantity >= item.max_stock;
            incBtn.className =
                'flex h-7 w-7 items-center justify-center text-[13px] font-semibold text-ink transition hover:bg-ecru disabled:cursor-not-allowed disabled:opacity-40';
            incBtn.setAttribute('aria-label', `Tambah jumlah ${item.name}`);
            incBtn.textContent = '+';
            incBtn.addEventListener('click', () => {
                incBtn.disabled = true;
                mutateItem(updateUrl, 'PATCH', {
                    key: item.key,
                    quantity: item.quantity + 1,
                });
            });

            stepper.append(decBtn, qtyVal, incBtn);

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className =
                'text-[11.5px] font-medium text-stone underline decoration-line underline-offset-4 transition hover:text-wine';
            removeBtn.textContent = 'Hapus';
            removeBtn.addEventListener('click', () => {
                removeBtn.disabled = true;
                mutateItem(removeUrl, 'DELETE', { key: item.key });
            });

            actions.append(stepper, removeBtn);
            body.append(top, actions);
            row.append(imgLink, body);
            itemsEl.append(row);
        });
    }

    function open(notice = '') {
        lastFocused = document.activeElement;
        isOpen = true;
        drawer.hidden = false;
        drawer.classList.remove('hidden');
        document.documentElement.classList.add('no-scroll');
        setNotice(notice, true);

        if (cartData) {
            render(cartData);
        }

        window.setTimeout(() => {
            drawer.querySelector('button[data-cart-drawer-close]:not([tabindex="-1"])')?.focus({
                preventScroll: true,
            });
        }, 60);
    }

    function close() {
        if (!isOpen) return;
        isOpen = false;
        drawer.classList.add('hidden');
        drawer.hidden = true;
        document.documentElement.classList.remove('no-scroll');
        setNotice('');

        if (lastFocused && typeof lastFocused.focus === 'function') {
            lastFocused.focus({ preventScroll: true });
        }
    }

    async function refreshAndOpen(notice = '') {
        open(notice);
        if (!summaryUrl) return;
        try {
            const res = await fetch(summaryUrl, {
                headers: { Accept: 'application/json' },
            });
            if (res.ok) {
                const data = await res.json();
                if (data.cart) render(data.cart);
            }
        } catch {
            // Keep existing cached payload on transient error
        }
    }

    closeButtons.forEach((btn) => btn.addEventListener('click', close));

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && isOpen) {
            close();
        }
    });

    // Header cart icon opens the drawer directly (unless user already on /keranjang or /checkout)
    const cartLink = document.querySelector('[data-cart-link]');
    cartLink?.addEventListener('click', (e) => {
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) {
            return;
        }
        const path = window.location.pathname;
        if (path.startsWith('/keranjang') || path.startsWith('/checkout')) {
            return;
        }
        e.preventDefault();
        refreshAndOpen();
    });

    // Enhance product page add-to-cart form with instant drawer open
    document.querySelectorAll('[data-ajax-cart-form]').forEach((form) => {
        form.addEventListener('submit', async (e) => {
            const ctaGroup = form.querySelector('[data-cart-cta-group]');
            if (ctaGroup && ctaGroup.hidden) {
                return;
            }
            e.preventDefault();
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;

            try {
                const formData = new FormData(form);
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                    body: formData,
                });
                const data = await res.json();
                if (!res.ok) {
                    open('');
                    setNotice(data.message || 'Gagal menambahkan produk ke keranjang.', false);
                    return;
                }
                if (data.cart) {
                    render(data.cart);
                    open(data.message || '');
                } else {
                    await refreshAndOpen(data.message || '');
                }
            } catch {
                form.submit();
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    });

    if (cartData) {
        render(cartData);
    }

    window.__bvCartDrawer = {
        openWith(cart, message = '') {
            if (cart) {
                render(cart);
                open(message);
            } else {
                refreshAndOpen(message);
            }
        },
        refresh: refreshAndOpen,
        close,
    };
}
