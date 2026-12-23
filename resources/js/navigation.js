// Navigasi tetap ditangani browser dan Laravel. Tidak ada fetch kedua atau jeda paksa.
export function installNavigationFeedback(closeMenu) {
    const main = document.querySelector('.workspace #main');
    const status = document.querySelector('#page-status');
    if (!main || !status) return;

    let delay, expiry, pendingTab;
    function clear() {
        pendingTab?.removeAttribute('data-pending');
        pendingTab = null;
        window.clearTimeout(delay);
        window.clearTimeout(expiry);
        document.body.classList.remove('page-pending');
        main.removeAttribute('aria-busy');
        status.textContent = '';
    }

    function start(message, tab) {
        clear();
        if (tab) {
            pendingTab = tab;
            tab.setAttribute('data-pending', '');
        }
        if (document.body.classList.contains('menu-open')) closeMenu(false);
        delay = window.setTimeout(() => {
            document.body.classList.add('page-pending');
            main.setAttribute('aria-busy', 'true');
            status.textContent = message;
        }, 250);

        // Pulihkan tampilan jika navigasi dibatalkan tanpa memuat dokumen baru.
        expiry = window.setTimeout(clear, 15000);
    }

    const menuLinks = '#sidebar nav a, .mobile-nav a';
    const internalLinks = menuLinks + ', .topbar a, #main a.link, #main a.button, #main a.stat, #main nav a';
    window.addEventListener('click', event => {
        if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey ||
            event.shiftKey || event.altKey) return;

        const link = event.target.closest?.(internalLinks);
        if (!link || !link.href || link.hasAttribute('download') || link.hasAttribute('data-no-loading') ||
            (link.target && link.target !== '_self') || link.origin !== location.origin ||
            (link.hash && link.pathname === location.pathname && link.search === location.search) ||
            link.getAttribute('href').startsWith('#') || link.href === location.href) return;

        const page = link.matches(menuLinks) ? link.textContent.trim() : 'halaman';
        start('Memuat ' + page + '…', link.matches('.mobile-nav a') ? link : null);
    });

    window.addEventListener('submit', event => {
        if (!event.defaultPrevented && event.target.matches('#main form.filter[method="get"]')) {
            start('Memperbarui hasil…');
        }
    });

    window.addEventListener('pageswap', clear);
    window.addEventListener('pagehide', clear);
    window.addEventListener('pageshow', event => { if (event.persisted) clear(); });
    window.addEventListener('keydown', event => { if (event.key === 'Escape') clear(); });
    window.navigation?.addEventListener('navigateerror', clear);
}

export async function loadDashboard() {
    const charts = document.querySelector('.charts');
    if (!charts || !charts.querySelector('#channels')) return;
    const timer = window.setTimeout(() => {
        charts.classList.add('charts-pending');
        charts.setAttribute('aria-busy', 'true');
    }, 180);

    try {
        await import('./pages/dashboard.js');
    } catch (error) {
        // Angka ringkasan dan tabel dari Blade tetap tersedia ketika modul grafik gagal.
        const note = document.createElement('p');
        note.setAttribute('role', 'status');
        note.className = 'notice';
        note.textContent = 'Grafik gagal dimuat. Ringkasan tetap tersedia. Muat ulang untuk mencoba lagi.';
        charts.replaceWith(note);
        console.error('Gagal memuat grafik dashboard', error);
    } finally {
        window.clearTimeout(timer);
        charts.classList.remove('charts-pending');
        charts.removeAttribute('aria-busy');
    }
}
