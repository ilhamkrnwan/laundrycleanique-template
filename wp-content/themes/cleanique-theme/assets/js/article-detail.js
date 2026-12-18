(function () {
    'use strict';
    const article = document.querySelector('.clq-article');
    if (!article) return;

    const body = article.querySelector('[data-article-body]');
    const progress = article.querySelector('[data-article-progress]');
    const status = article.querySelector('.clq-article-action-status');
    const share = article.querySelector('.clq-article-share');
    const copy = article.querySelector('[data-copy-article]');
    const bookmark = article.querySelector('[data-bookmark-article]');
    const print = article.querySelector('[data-print-article]');
    const toc = article.querySelector('.clq-article-toc');
    const mobile = window.matchMedia('(max-width: 760px)');
    const sections = [...article.querySelectorAll('.clq-article-toc a')].map((link) => ({
        link,
        target: document.getElementById(decodeURIComponent(link.hash.slice(1))),
    })).filter(({ target }) => target);

    const announce = (message) => {
        if (status) status.textContent = message;
    };

    if (share) {
        document.addEventListener('click', (event) => {
            if (share.open && !share.contains(event.target)) share.open = false;
        });
        share.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape' || !share.open) return;
            share.open = false;
            share.querySelector('summary').focus();
        });
    }

    if (copy) {
        copy.hidden = false;
        copy.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(copy.dataset.copyArticle);
                announce('Tautan artikel disalin.');
            } catch {
                announce('Salin tautan dari bilah alamat peramban.');
            }
        });
    }

    if (bookmark) {
        const key = 'cq_saved_articles';
        const id = bookmark.dataset.bookmarkArticle;
        const readBookmarks = () => {
            const stored = JSON.parse(localStorage.getItem(key) || '[]');
            return Array.isArray(stored) ? stored : [];
        };
        const syncBookmark = (saved) => {
            bookmark.setAttribute('aria-pressed', String(saved));
            bookmark.textContent = saved ? bookmark.dataset.savedLabel : bookmark.dataset.saveLabel;
        };
        try {
            syncBookmark(readBookmarks().includes(id));
            bookmark.hidden = false;
        } catch {
            // Browsers with storage blocked still expose share and print.
        }
        bookmark.addEventListener('click', () => {
            try {
                const saved = readBookmarks();
                const exists = saved.includes(id);
                localStorage.setItem(key, JSON.stringify(exists ? saved.filter((item) => item !== id) : [...saved, id]));
                syncBookmark(!exists);
                announce(exists ? 'Artikel dihapus dari simpanan.' : 'Artikel disimpan pada peramban ini.');
            } catch {
                announce('Simpanan tidak dapat diperbarui di peramban ini.');
            }
        });
    }

    if (print) {
        print.hidden = false;
        print.addEventListener('click', () => window.print());
    }

    if (toc && mobile.matches) toc.open = false;
    for (const { link } of sections) {
        link.addEventListener('click', () => {
            if (mobile.matches) toc.open = false;
        });
    }

    let scheduled = false;
    const update = () => {
        scheduled = false;
        const stickyHeader = document.querySelector('.cqlp-header');
        const offset = (stickyHeader ? stickyHeader.getBoundingClientRect().bottom : 0) + 28;
        const bounds = body.getBoundingClientRect();
        const fraction = Math.max(0, Math.min(1, (offset - bounds.top) / Math.max(1, bounds.height)));
        progress.style.transform = 'scaleX(' + fraction + ')';
        progress.hidden = fraction <= 0;

        let active;
        for (const { link, target } of sections) {
            if (target.getBoundingClientRect().top <= offset) active = link;
        }
        for (const { link } of sections) {
            if (link === active) link.setAttribute('aria-current', 'location');
            else link.removeAttribute('aria-current');
        }
    };
    const onScroll = () => {
        if (!scheduled) {
            scheduled = true;
            window.requestAnimationFrame(update);
        }
    };
    if (body && progress && body.textContent.trim()) {
        window.addEventListener('scroll', onScroll, { passive: true });
        window.addEventListener('resize', onScroll);
        window.addEventListener('pageshow', onScroll);
        update();
    }
})();
