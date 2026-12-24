(function () {
    'use strict';

    // Cookie consent: Google tags stay in "denied" mode until the visitor allows them.
    const banner = document.getElementById('consentBanner');
    if (banner) {
        const read = function () { try { return localStorage.getItem('sf_consent'); } catch (e) { return null; } };
        const save = function (value) { try { localStorage.setItem('sf_consent', value); } catch (e) { /* private mode */ } };
        const state = function (value) { return { ad_storage: value, analytics_storage: value, ad_user_data: value, ad_personalization: value }; };
        if (!read()) banner.hidden = false;
        banner.addEventListener('click', function (event) {
            const choice = event.target.closest('[data-consent]');
            if (!choice) return;
            const value = choice.dataset.consent === 'granted' ? 'granted' : 'denied';
            save(value);
            if (window.gtag) window.gtag('consent', 'update', state(value));
            banner.hidden = true;
        });
        document.querySelectorAll('[data-consent-reset]').forEach(function (button) {
            button.addEventListener('click', function () {
                try { localStorage.removeItem('sf_consent'); } catch (e) { /* private mode */ }
                if (window.gtag) window.gtag('consent', 'update', state('denied'));
                banner.hidden = false;
                banner.querySelector('[data-consent="granted"]').focus();
            });
        });
    }

    // Brand profile tabs. Without script every panel stays visible and the tabs act as anchor links.
    const tabBar = document.querySelector('[data-tabs]');
    if (tabBar) {
        const tabs = Array.from(tabBar.querySelectorAll('[data-tab]'));
        const panels = tabs.map(function (tab) { return document.getElementById(tab.dataset.tab); });
        const show = function (index, focus) {
            tabs.forEach(function (tab, i) {
                const active = i === index;
                tab.setAttribute('aria-selected', active ? 'true' : 'false');
                tab.tabIndex = active ? 0 : -1;
                panels[i].hidden = !active;
            });
            if (focus) tabs[index].focus();
        };
        tabBar.setAttribute('role', 'tablist');
        tabs.forEach(function (tab, i) {
            tab.id = 'tab-' + tab.dataset.tab;
            tab.setAttribute('role', 'tab');
            tab.setAttribute('aria-controls', tab.dataset.tab);
            panels[i].setAttribute('role', 'tabpanel');
            panels[i].setAttribute('aria-labelledby', tab.id);
            tab.addEventListener('click', function (event) {
                event.preventDefault();
                show(i);
                history.replaceState(null, '', location.pathname + location.search + '#' + tab.dataset.tab);
            });
            tab.addEventListener('keydown', function (event) {
                const last = tabs.length - 1;
                const next = { ArrowRight: i === last ? 0 : i + 1, ArrowLeft: i === 0 ? last : i - 1, Home: 0, End: last }[event.key];
                if (next !== undefined) { event.preventDefault(); show(next, true); }
                else if (event.key === ' ') { event.preventDefault(); show(i); }
            });
        });
        const fromHash = tabs.findIndex(function (tab) { return '#' + tab.dataset.tab === location.hash; });
        const comparing = new URLSearchParams(location.search).has('banding') ? tabs.findIndex(function (tab) { return tab.dataset.tab === 'perbandingan'; }) : -1;
        show(fromHash >= 0 ? fromHash : (comparing >= 0 ? comparing : 0));
    }

    // Share: the native share sheet where the browser has one, otherwise copy the link and say so.
    document.querySelectorAll('[data-share]').forEach(function (button) {
        const label = button.querySelector('span');
        button.hidden = false;
        button.addEventListener('click', function () {
            const link = location.origin + location.pathname;
            if (navigator.share) {
                navigator.share({ title: document.title, url: link }).catch(function () { /* closed by the visitor */ });
                return;
            }
            const done = function (text) { label.textContent = text; setTimeout(function () { label.textContent = 'Bagikan'; }, 2200); };
            if (navigator.clipboard) navigator.clipboard.writeText(link).then(function () { done('Tautan disalin'); }, function () { done('Gagal menyalin'); });
            else done('Salin dari bilah alamat');
        });
    });

    // Catalog: fold cards past the first batch behind a button. Every card stays in the HTML, so crawlers and no-script visitors see all of them.
    const more = document.querySelector('[data-show-more]');
    if (more) {
        const step = parseInt(more.dataset.showMore, 10) || 12;
        const folded = function () { return Array.from(document.querySelectorAll('.brands-grid > [data-extra].is-folded')); };
        document.querySelectorAll('.brands-grid > [data-extra]').forEach(function (card) { card.classList.add('is-folded'); });
        const label = function () {
            const left = folded().length;
            more.hidden = left === 0;
            more.textContent = 'Tampilkan ' + Math.min(step, left) + ' brand lagi (' + left + ' tersisa)';
        };
        more.addEventListener('click', function () {
            const batch = folded().slice(0, step);
            batch.forEach(function (card) { card.classList.remove('is-folded'); });
            label();
            const link = batch.length ? batch[0].querySelector('a') : null;
            if (link) link.focus({ preventScroll: true });
        });
        label();
    }

    // Brand name suggestions: filter the embedded brand list as the visitor types, each row links to the profile.
    // Enter with no row picked still submits the form, which also searches taglines on the server.
    const suggestBox = document.querySelector('[data-suggest]');
    const suggestData = document.getElementById('brandSuggestData');
    if (suggestBox && suggestData) {
        const input = suggestBox.querySelector('input');
        const list = suggestBox.querySelector('[role="listbox"]');
        const status = document.getElementById('brandSuggestStatus');
        let brands = [];
        try { brands = JSON.parse(suggestData.textContent) || []; } catch (e) { brands = []; }
        const fold = function (s) { return s.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); };
        brands.forEach(function (b) { b.key = fold(b.n); b.catKey = fold(b.c || ''); });
        let active = -1;
        let rows = [];

        const close = function () {
            list.hidden = true;
            list.textContent = '';
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
            active = -1;
            rows = [];
        };
        const mark = function (option, i) {
            if (active >= 0 && rows[active]) rows[active].setAttribute('aria-selected', 'false');
            active = i;
            if (option) {
                option.setAttribute('aria-selected', 'true');
                input.setAttribute('aria-activedescendant', option.id);
                option.scrollIntoView({ block: 'nearest' });
            } else {
                input.removeAttribute('aria-activedescendant');
            }
        };
        const nameNode = function (name, at, len) {
            const span = document.createElement('span');
            span.className = 'suggest-name';
            if (at < 0) { span.textContent = name; return span; }
            const hit = document.createElement('mark');
            hit.textContent = name.slice(at, at + len);
            span.append(name.slice(0, at), hit, name.slice(at + len));
            return span;
        };
        const render = function () {
            const q = fold(input.value.trim());
            if (!q) { close(); status.textContent = ''; return; }
            // Name starts with the query first, then a word inside the name, then a category match.
            const scored = [];
            brands.forEach(function (b) {
                const at = b.key.indexOf(q);
                let score = -1;
                if (at === 0) score = 0;
                else if (at > 0 && /[\s\-&.]/.test(b.key.charAt(at - 1))) score = 1;
                else if (at > 0) score = 2;
                else if (b.catKey.indexOf(q) >= 0) score = 3;
                if (score >= 0) scored.push({ b: b, at: at, score: score });
            });
            scored.sort(function (x, y) { return x.score - y.score || x.b.n.localeCompare(y.b.n, 'id'); });
            const top = scored.slice(0, 8);
            list.textContent = '';
            rows = [];
            active = -1;
            input.removeAttribute('aria-activedescendant');
            if (!top.length) {
                const empty = document.createElement('li');
                empty.className = 'suggest-empty';
                empty.setAttribute('role', 'presentation');
                empty.textContent = 'Belum ada brand dengan nama itu. Tekan Cari franchise untuk mencari di deskripsi brand.';
                list.appendChild(empty);
            }
            top.forEach(function (hit, i) {
                const li = document.createElement('li');
                li.id = 'brandSuggest-' + i;
                li.setAttribute('role', 'option');
                li.setAttribute('aria-selected', 'false');
                const a = document.createElement('a');
                a.href = hit.b.u;
                a.tabIndex = -1;
                a.appendChild(nameNode(hit.b.n, hit.at, q.length));
                const cat = document.createElement('span');
                cat.className = 'suggest-cat';
                cat.textContent = hit.b.c;
                a.appendChild(cat);
                if (hit.b.m) {
                    const money = document.createElement('span');
                    money.className = 'suggest-money';
                    money.textContent = hit.b.m;
                    a.appendChild(money);
                }
                li.appendChild(a);
                list.appendChild(li);
                rows.push(li);
            });
            list.hidden = false;
            input.setAttribute('aria-expanded', 'true');
            status.textContent = top.length ? top.length + ' saran brand. Pakai panah atas dan bawah untuk memilih.' : 'Tidak ada saran brand.';
        };

        input.addEventListener('input', render);
        input.addEventListener('focus', function () { if (input.value.trim()) render(); });
        input.addEventListener('keydown', function (event) {
            if (list.hidden) {
                if (event.key === 'ArrowDown' && input.value.trim()) { render(); event.preventDefault(); }
                return;
            }
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                if (!rows.length) return;
                const next = event.key === 'ArrowDown' ? (active + 1) % rows.length : (active <= 0 ? rows.length - 1 : active - 1);
                mark(rows[next], next);
            } else if (event.key === 'Enter' && active >= 0 && rows[active]) {
                event.preventDefault();
                window.location.href = rows[active].querySelector('a').href;
            } else if (event.key === 'Escape') {
                event.preventDefault();
                close();
            }
        });
        // Keep focus in the input while a row is pressed, so the list does not close before the link opens.
        list.addEventListener('mousedown', function (event) { event.preventDefault(); });
        suggestBox.addEventListener('focusout', function (event) {
            if (!suggestBox.contains(event.relatedTarget)) close();
        });
        document.addEventListener('click', function (event) {
            if (!suggestBox.contains(event.target)) close();
        });
    }

    // Sorting applies as soon as an option is picked; the Apply button stays for no-script visitors.
    document.querySelectorAll('select[data-autosubmit]').forEach(function (select) {
        const apply = select.form && select.form.querySelector('button[type="submit"]');
        if (apply) apply.hidden = true;
        select.addEventListener('change', function () { select.form.submit(); });
    });

    // Floating WhatsApp: on the home page it waits until the catalog has scrolled past, and it steps aside whenever the footer is visible.
    const floatWa = document.querySelector('.wa-float');
    if (floatWa && 'IntersectionObserver' in window) {
        const catalog = document.getElementById('brands');
        const footer = document.querySelector('.site-footer');
        let catalogAhead = !!catalog;
        let footerShown = false;
        const sync = function () { floatWa.classList.toggle('is-away', catalogAhead || footerShown); };
        if (catalog) {
            new IntersectionObserver(function (entries) {
                catalogAhead = entries[0].boundingClientRect.bottom > 0;
                sync();
            }).observe(catalog);
        }
        if (footer) {
            new IntersectionObserver(function (entries) { footerShown = entries[0].isIntersecting; sync(); }).observe(footer);
        }
        sync();
    }

    const menu = document.querySelector('.mobile-nav');
    if (!menu) return;

    menu.addEventListener('click', function (event) {
        if (event.target.closest('a')) menu.open = false;
    });
    document.addEventListener('click', function (event) {
        if (menu.open && !menu.contains(event.target)) menu.open = false;
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && menu.open) {
            menu.open = false;
            menu.querySelector('summary').focus();
        }
    });
})();
