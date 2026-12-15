(() => {
    const pad2 = (value) => String(value).padStart(2, '0');

    const formatClockParts = (date, timezone, locale) => {
        try {
            const dateText = new Intl.DateTimeFormat(locale || undefined, {
                weekday: 'short',
                day: 'numeric',
                month: 'short',
                year: 'numeric',
                timeZone: timezone,
            }).format(date);

            const parts = new Intl.DateTimeFormat('en-GB', {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false,
                timeZone: timezone,
            }).formatToParts(date);

            const read = (type) => parts.find((part) => part.type === type)?.value || '00';

            return {
                dateText,
                timeText: `${read('hour')}:${read('minute')}:${read('second')}`,
            };
        } catch (error) {
            return {
                dateText: date.toDateString(),
                timeText: `${pad2(date.getHours())}:${pad2(date.getMinutes())}:${pad2(date.getSeconds())}`,
            };
        }
    };

    const tickClocks = () => {
        document.querySelectorAll('[data-emca-clock]').forEach((clock) => {
            const timezone = clock.dataset.timezone || 'Africa/Dar_es_Salaam';
            const locale = clock.dataset.locale || undefined;
            const now = new Date();
            const { dateText, timeText } = formatClockParts(now, timezone, locale);

            clock.setAttribute('datetime', now.toISOString());

            const dateNode = clock.querySelector('[data-emca-clock-date]');
            const timeNode = clock.querySelector('[data-emca-clock-time]');

            if (dateNode) {
                dateNode.textContent = dateText;
            }

            if (timeNode) {
                timeNode.textContent = timeText;
            }
        });
    };

    const setupClocks = () => {
        if (window.emcaHeaderClockTimer) {
            return;
        }

        tickClocks();
        window.emcaHeaderClockTimer = window.setInterval(tickClocks, 1000);
    };

    const escapeHtml = (value) => String(value)
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#39;');

    const setupQuickSearch = () => {
        document.querySelectorAll('[data-emca-quick-search]').forEach((root) => {
            if (root.dataset.ready === '1') {
                return;
            }

            root.dataset.ready = '1';

            const input = root.querySelector('[data-emca-quick-search-input]');
            const results = root.querySelector('[data-emca-quick-search-results]');
            const dataNode = root.querySelector('[data-emca-quick-search-data]');

            if (!input || !results || !dataNode) {
                return;
            }

            let items = [];

            try {
                items = JSON.parse(dataNode.textContent || '[]');
            } catch (error) {
                items = [];
            }

            if (!Array.isArray(items)) {
                items = [];
            }

            let activeIndex = -1;
            const recordSearchUrl = input.dataset.recordSearchUrl || '';
            const emptyLabel = input.getAttribute('data-empty-label') || 'No matching modules or actions.';
            const recordsLabel = input.getAttribute('data-records-label') || 'Search records for “:q”';

            const closeResults = () => {
                results.hidden = true;
                results.innerHTML = '';
                input.setAttribute('aria-expanded', 'false');
                activeIndex = -1;
            };

            const visibleLinks = () => [...results.querySelectorAll('[data-emca-quick-search-link]')];

            const setActive = (index) => {
                const links = visibleLinks();
                activeIndex = index;

                links.forEach((link, i) => {
                    link.classList.toggle('is-active', i === activeIndex);
                });
            };

            const matches = (item, needle) => {
                const haystack = `${item.label || ''} ${item.group || ''} ${item.keywords || ''}`.toLowerCase();

                return needle.split(/\s+/).filter(Boolean).every((part) => haystack.includes(part));
            };

            const render = (query) => {
                const needle = query.trim().toLowerCase();
                const matched = needle === ''
                    ? items.slice(0, 10)
                    : items.filter((item) => matches(item, needle)).slice(0, 12);

                if (matched.length === 0 && !(recordSearchUrl && needle.length >= 2)) {
                    results.innerHTML = `<div class="emca-header-search__empty">${escapeHtml(emptyLabel)}</div>`;
                    results.hidden = false;
                    input.setAttribute('aria-expanded', 'true');
                    activeIndex = -1;

                    return;
                }

                const groups = new Map();

                matched.forEach((item) => {
                    const group = item.group || '';

                    if (!groups.has(group)) {
                        groups.set(group, []);
                    }

                    groups.get(group).push(item);
                });

                let html = '';

                groups.forEach((groupItems, group) => {
                    if (group) {
                        html += `<div class="emca-header-search__group">${escapeHtml(group)}</div>`;
                    }

                    groupItems.forEach((item) => {
                        html += `<a class="emca-header-search__item" role="option" href="${escapeHtml(item.href)}" data-emca-quick-search-link>
                            <i class="fi ${escapeHtml(item.icon || 'fi-rr-apps')}" aria-hidden="true"></i>
                            <span>${escapeHtml(item.label)}</span>
                        </a>`;
                    });
                });

                if (recordSearchUrl && needle.length >= 2) {
                    const href = `${recordSearchUrl}${recordSearchUrl.includes('?') ? '&' : '?'}q=${encodeURIComponent(query.trim())}`;
                    html += `<a class="emca-header-search__item" role="option" href="${escapeHtml(href)}" data-emca-quick-search-link data-emca-record-search>
                        <i class="fi fi-rr-search" aria-hidden="true"></i>
                        <span>${escapeHtml(recordsLabel.replace(':q', query.trim()))}</span>
                    </a>`;
                }

                results.innerHTML = html;
                results.hidden = false;
                input.setAttribute('aria-expanded', 'true');
                setActive(matched.length > 0 ? 0 : (recordSearchUrl && needle.length >= 2 ? 0 : -1));
            };

            input.addEventListener('focus', () => {
                window.setTimeout(() => render(input.value), 0);
            });
            input.addEventListener('input', () => render(input.value));
            input.addEventListener('click', () => render(input.value));

            input.addEventListener('keydown', (event) => {
                const links = visibleLinks();

                if (event.key === 'Escape') {
                    closeResults();
                    input.blur();

                    return;
                }

                if (event.key === 'ArrowDown' && links.length > 0) {
                    event.preventDefault();
                    setActive((activeIndex + 1) % links.length);

                    return;
                }

                if (event.key === 'ArrowUp' && links.length > 0) {
                    event.preventDefault();
                    setActive((activeIndex - 1 + links.length) % links.length);

                    return;
                }

                if (event.key === 'Enter') {
                    const target = links[activeIndex] || links[0];

                    if (target) {
                        event.preventDefault();
                        window.location.assign(target.href);
                    } else if (recordSearchUrl && input.value.trim().length >= 2) {
                        event.preventDefault();
                        window.location.assign(`${recordSearchUrl}${recordSearchUrl.includes('?') ? '&' : '?'}q=${encodeURIComponent(input.value.trim())}`);
                    }
                }
            });

            document.addEventListener('pointerdown', (event) => {
                if (!root.contains(event.target)) {
                    closeResults();
                }
            });
        });
    };

    const boot = () => {
        setupClocks();
        setupQuickSearch();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }

    document.addEventListener('emca:page-load', () => {
        document.querySelectorAll('[data-emca-quick-search]').forEach((root) => {
            delete root.dataset.ready;
        });
        boot();
    });
})();
