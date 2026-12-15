import Toastify from 'toastify-js';
import 'toastify-js/src/toastify.css';

const THEME_KEY = 'bina-amal-theme';

/**
 * @param {'success'|'error'|'warning'|'info'} type
 * @param {string} text
 */
function showToast(type, text) {
    const colors = {
        success: '#0f6e56',
        error: '#b42318',
        warning: '#b54708',
        info: '#175cd3',
    };

    Toastify({
        text,
        duration: type === 'error' || type === 'warning' ? 6500 : 4000,
        gravity: 'top',
        position: 'right',
        close: true,
        stopOnFocus: true,
        style: {
            background: colors[type] || colors.info,
            borderRadius: '0.5rem',
            boxShadow: '0 10px 30px rgba(15, 23, 42, 0.18)',
            maxWidth: '28rem',
            whiteSpace: 'pre-wrap',
        },
    }).showToast();
}

function bootFlashToasts() {
    const raw = document.body?.dataset?.toasts;

    if (! raw) {
        return;
    }

    try {
        const toasts = JSON.parse(raw);

        if (! Array.isArray(toasts)) {
            return;
        }

        toasts.forEach((toast, index) => {
            if (! toast?.text) {
                return;
            }

            window.setTimeout(() => {
                showToast(toast.type || 'info', String(toast.text));
            }, index * 180);
        });
    } catch (error) {
        // Ignore malformed flash payload.
    }
}

function currentTheme() {
    return document.documentElement.classList.contains('dark') ? 'dark' : 'light';
}

function applyTheme(theme) {
    const next = theme === 'dark' ? 'dark' : 'light';
    document.documentElement.classList.toggle('dark', next === 'dark');
    localStorage.setItem(THEME_KEY, next);

    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.setAttribute('aria-pressed', next === 'dark' ? 'true' : 'false');
        const label = button.querySelector('[data-theme-label]');
        if (label) {
            label.textContent = next === 'dark' ? 'Gelap' : 'Terang';
        }
    });
}

function bootPasswordToggle() {
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        const inputId = button.getAttribute('aria-controls');
        const input = inputId ? document.getElementById(inputId) : null;

        if (! input) {
            return;
        }

        button.addEventListener('click', () => {
            const showing = input.type === 'text';
            input.type = showing ? 'password' : 'text';
            button.setAttribute('aria-pressed', showing ? 'false' : 'true');
            button.textContent = showing ? 'Tampilkan' : 'Sembunyikan';
        });
    });
}

function bootThemeToggle() {
    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            applyTheme(currentTheme() === 'dark' ? 'light' : 'dark');
        });
    });

    applyTheme(currentTheme());
}

function setGroupOpen(group, open) {
    group.classList.toggle('is-open', open);
    const toggle = group.querySelector('[data-side-toggle]');
    if (toggle) {
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
}

function bootSidebarAccordion() {
    const nav = document.querySelector('[data-side-nav]');
    if (! nav) {
        return;
    }

    const storageKey = 'bina-amal-side-groups';
    const groups = Array.from(nav.querySelectorAll('[data-side-group]'));
    let saved = {};

    try {
        saved = JSON.parse(sessionStorage.getItem(storageKey) || '{}') || {};
    } catch (error) {
        saved = {};
    }

    groups.forEach((group) => {
        const key = group.getAttribute('data-side-group-key');
        const toggle = group.querySelector('[data-side-toggle]');
        if (! toggle) {
            return;
        }

        if (key && Object.prototype.hasOwnProperty.call(saved, key) && ! group.classList.contains('has-active')) {
            setGroupOpen(group, Boolean(saved[key]));
        }

        toggle.addEventListener('click', () => {
            const willOpen = ! group.classList.contains('is-open');
            setGroupOpen(group, willOpen);

            if (! key) {
                return;
            }

            saved[key] = willOpen;

            try {
                sessionStorage.setItem(storageKey, JSON.stringify(saved));
            } catch (error) {
                // Ignore storage quota / private mode errors.
            }
        });
    });
}

function bootMobileSidebar() {
    const sidebar = document.querySelector('[data-sidebar]');
    const backdrop = document.querySelector('[data-sidebar-backdrop]');
    const openButtons = Array.from(document.querySelectorAll('[data-sidebar-open]'));
    const closeButtons = Array.from(document.querySelectorAll('[data-sidebar-close]'));

    if (! sidebar || openButtons.length === 0) {
        return;
    }

    const desktopQuery = window.matchMedia('(min-width: 1024px)');

    const syncButtons = (open) => {
        openButtons.forEach((button) => {
            button.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    };

    const setOpen = (open) => {
        const next = Boolean(open) && ! desktopQuery.matches;

        sidebar.classList.toggle('is-open', next);
        backdrop?.classList.toggle('is-open', next);
        document.body.classList.toggle('sidebar-open', next);
        sidebar.setAttribute('aria-hidden', desktopQuery.matches ? 'false' : (next ? 'false' : 'true'));
        syncButtons(next);

        if (backdrop) {
            backdrop.setAttribute('aria-hidden', next ? 'false' : 'true');
        }
    };

    openButtons.forEach((button) => {
        button.addEventListener('click', () => setOpen(true));
    });

    closeButtons.forEach((button) => {
        button.addEventListener('click', () => setOpen(false));
    });

    backdrop?.addEventListener('click', () => setOpen(false));

    sidebar.querySelectorAll('a[href]').forEach((link) => {
        link.addEventListener('click', () => setOpen(false));
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            setOpen(false);
        }
    });

    const handleViewportChange = () => setOpen(false);

    if (typeof desktopQuery.addEventListener === 'function') {
        desktopQuery.addEventListener('change', handleViewportChange);
    } else if (typeof desktopQuery.addListener === 'function') {
        desktopQuery.addListener(handleViewportChange);
    }

    setOpen(false);
}

function rowMatches(row, query) {
    const haystack = (row.dataset.filterText || row.textContent || '').toLowerCase();

    return query === '' || haystack.includes(query);
}

function renumberRowsInContainer(container) {
    let number = 0;

    container.querySelectorAll('[data-filter-row]').forEach((row) => {
        if (row.classList.contains('hidden')) {
            return;
        }

        const cell = row.querySelector('[data-row-number]');
        if (! cell) {
            return;
        }

        number += 1;
        cell.textContent = String(number);
    });
}

function renumberVisibleRows(table) {
    const groups = Array.from(table.querySelectorAll('[data-table-group]'));

    if (groups.length > 0) {
        groups.forEach((group) => renumberRowsInContainer(group));

        return;
    }

    renumberRowsInContainer(table);
}

function bootTableFilter() {
    const input = document.querySelector('[data-table-filter]');
    const table = document.querySelector('[data-filter-table]');
    const empty = document.querySelector('[data-filter-empty]');

    if (! input || ! table) {
        return;
    }

    const applyFilter = () => {
        const query = input.value.trim().toLowerCase();
        const groups = Array.from(table.querySelectorAll('[data-table-group]'));
        let visible = 0;

        if (groups.length > 0) {
            groups.forEach((group) => {
                let groupVisible = 0;

                group.querySelectorAll('[data-filter-row]').forEach((row) => {
                    const match = rowMatches(row, query);
                    row.classList.toggle('hidden', ! match);
                    if (match) {
                        groupVisible += 1;
                        visible += 1;
                    }
                });

                group.classList.toggle('hidden', groupVisible === 0);
            });
        } else {
            table.querySelectorAll('[data-filter-row]').forEach((row) => {
                const match = rowMatches(row, query);
                row.classList.toggle('hidden', ! match);
                if (match) {
                    visible += 1;
                }
            });
        }

        if (empty) {
            empty.classList.toggle('hidden', visible > 0);
        }

        renumberVisibleRows(table);
    };

    input.addEventListener('input', applyFilter);
}

function bootGlobalFilterBridge() {
    const globalInput = document.querySelector('[data-global-filter]');
    const tableInput = document.querySelector('[data-table-filter]');

    if (! globalInput || ! tableInput) {
        return;
    }

    globalInput.addEventListener('input', () => {
        tableInput.value = globalInput.value;
        tableInput.dispatchEvent(new Event('input', { bubbles: true }));
    });
}

function bootTableGrouping() {
    document.querySelectorAll('[data-group-table]').forEach((table) => {
        const select = table.closest('.panel')?.querySelector('[data-group-by]');
        if (! select) {
            return;
        }

        const rebuild = () => {
            const key = select.value;
            const rows = Array.from(table.querySelectorAll('[data-filter-row]'));
            const emptyRow = table.querySelector('[data-filter-empty]');
            const colCount = Number(table.dataset.cols || rows[0]?.children.length || 1);

            table.querySelectorAll('[data-table-group]').forEach((group) => group.remove());

            if (key === 'none' || rows.length === 0) {
                let body = table.querySelector('tbody[data-flat-body]');
                if (! body) {
                    body = document.createElement('tbody');
                    body.dataset.flatBody = '';
                    table.appendChild(body);
                }
                rows.forEach((row) => body.appendChild(row));
                if (emptyRow) {
                    body.appendChild(emptyRow);
                }
                renumberVisibleRows(table);
                return;
            }

            table.querySelector('tbody[data-flat-body]')?.remove();

            const buckets = new Map();
            const datasetKey = `group${key.charAt(0).toUpperCase()}${key.slice(1)}`;

            rows.forEach((row) => {
                const label = String(row.dataset[datasetKey] || 'Lainnya').trim() || 'Lainnya';
                if (! buckets.has(label)) {
                    buckets.set(label, []);
                }
                buckets.get(label).push(row);
            });

            const sorted = Array.from(buckets.entries()).sort((a, b) => a[0].localeCompare(b[0], 'id'));

            sorted.forEach(([label, groupRows]) => {
                const body = document.createElement('tbody');
                body.dataset.tableGroup = '';

                const header = document.createElement('tr');
                header.className = 'table-group-row';
                const safeLabel = label.replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;');
                header.innerHTML = `<td colspan="${colCount}"><span>${safeLabel}</span><span class="ml-2 font-medium normal-case tracking-normal opacity-70">${groupRows.length} data</span></td>`;
                body.appendChild(header);

                groupRows.forEach((row) => body.appendChild(row));
                table.appendChild(body);
            });

            if (emptyRow) {
                const emptyBody = document.createElement('tbody');
                emptyBody.dataset.flatBody = '';
                emptyBody.appendChild(emptyRow);
                table.appendChild(emptyBody);
            }

            const filterInput = table.closest('.panel')?.querySelector('[data-table-filter]');
            if (filterInput) {
                filterInput.dispatchEvent(new Event('input', { bubbles: true }));
            }

            renumberVisibleRows(table);
        };

        select.addEventListener('change', rebuild);
        rebuild();
    });
}

function bootDetailToggle() {
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-detail-toggle]');
        if (! button) {
            return;
        }

        const targetId = button.getAttribute('data-detail-target');
        const row = targetId ? document.getElementById(targetId) : null;
        if (! row) {
            return;
        }

        const willOpen = row.classList.contains('hidden');
        row.classList.toggle('hidden', ! willOpen);
        button.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        button.textContent = willOpen ? 'Tutup' : 'Detail';
    });
}

function bootTopLoadingBar() {
    const bar = document.getElementById('top-loading-bar');
    if (! bar) {
        return;
    }

    let progress = 0;
    let trickleTimer = null;
    let hideTimer = null;

    const setProgress = (value) => {
        progress = Math.max(0, Math.min(value, 0.95));
        bar.style.transform = `scaleX(${progress})`;
    };

    const start = () => {
        if (hideTimer) {
            window.clearTimeout(hideTimer);
            hideTimer = null;
        }

        bar.classList.remove('is-done');
        bar.classList.add('is-active');
        setProgress(0.12);

        if (trickleTimer) {
            window.clearInterval(trickleTimer);
        }

        trickleTimer = window.setInterval(() => {
            const remaining = 0.95 - progress;
            if (remaining <= 0.02) {
                return;
            }

            setProgress(progress + Math.max(remaining * 0.08, 0.01));
        }, 320);
    };

    const done = () => {
        if (trickleTimer) {
            window.clearInterval(trickleTimer);
            trickleTimer = null;
        }

        bar.classList.add('is-active');
        bar.style.transform = 'scaleX(1)';
        bar.classList.add('is-done');

        hideTimer = window.setTimeout(() => {
            bar.classList.remove('is-active', 'is-done');
            bar.style.transform = 'scaleX(0)';
            progress = 0;
        }, 380);
    };

    const shouldIgnoreLink = (anchor) => {
        if (! anchor || ! anchor.href) {
            return true;
        }

        if (anchor.target && anchor.target !== '_self') {
            return true;
        }

        if (anchor.hasAttribute('download')) {
            return true;
        }

        const href = anchor.getAttribute('href') || '';
        if (href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:') || href.startsWith('tel:')) {
            return true;
        }

        try {
            const url = new URL(anchor.href, window.location.href);
            if (url.origin !== window.location.origin) {
                return true;
            }
        } catch (error) {
            return true;
        }

        return false;
    };

    document.addEventListener('click', (event) => {
        const anchor = event.target.closest('a[href]');
        if (! anchor || event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        if (shouldIgnoreLink(anchor)) {
            return;
        }

        start();
    });

    document.addEventListener('submit', (event) => {
        if (event.defaultPrevented) {
            return;
        }

        start();
    });

    window.addEventListener('pageshow', () => {
        done();
    });

    // Finish bar if page was restored / already interactive.
    if (document.readyState === 'complete') {
        done();
    } else {
        window.addEventListener('load', done, { once: true });
    }
}

function bootSiswaSuggest() {
    const MIN_CHARS = 3;

    document.querySelectorAll('[data-siswa-suggest]').forEach((root) => {
        const input = root.querySelector('[data-siswa-suggest-input]');
        const list = root.querySelector('[data-siswa-suggest-list]');
        const url = root.getAttribute('data-siswa-suggest-url');
        const field = root.getAttribute('data-siswa-suggest-field') || 'id_keu';

        if (! input || ! list || ! url) {
            return;
        }

        if (list.parentElement !== document.body) {
            document.body.appendChild(list);
        }

        let debounceTimer = null;
        let abortController = null;
        let items = [];
        let activeIndex = -1;

        const placeList = () => {
            const rect = input.getBoundingClientRect();
            list.style.left = `${rect.left}px`;
            list.style.top = `${rect.bottom + 4}px`;
            list.style.width = `${rect.width}px`;
        };

        const showList = () => {
            list.hidden = false;
            list.classList.remove('hidden');
            placeList();
            input.setAttribute('aria-expanded', 'true');
        };

        const hideList = () => {
            list.hidden = true;
            list.classList.add('hidden');
            list.replaceChildren();
            input.setAttribute('aria-expanded', 'false');
            items = [];
            activeIndex = -1;
        };

        const showStatus = (text) => {
            list.replaceChildren();
            const status = document.createElement('li');
            status.className = 'px-3 py-2 text-[#64748b] dark:text-slate-400';
            status.textContent = text;
            list.appendChild(status);
            showList();
        };

        const highlight = () => {
            Array.from(list.children).forEach((child, index) => {
                child.classList.toggle('bg-sky-50', index === activeIndex);
                child.classList.toggle('dark:bg-slate-800', index === activeIndex);
            });
        };

        const fillFields = (item) => {
            const form = input.closest('form');
            const idKeuInput = form?.querySelector('[name="id_keu"], #id_keu');
            const namaInput = form?.querySelector('[name="nama"], #nama');
            const unitSelector = root.getAttribute('data-siswa-suggest-unit');
            const unitSelect = unitSelector
                ? form?.querySelector(unitSelector)
                : form?.querySelector('[name="unit"], [name="CODE01"], #unit, #CODE01');
            const kelasSelect = form?.querySelector('[name="kelas"], #kelas');

            if (idKeuInput) {
                idKeuInput.value = item.id_keu || '';
            }

            if (namaInput) {
                namaInput.value = item.nama || '';
            }

            if (unitSelect && item.unit) {
                const hasOption = Array.from(unitSelect.options || []).some((option) => option.value === item.unit);
                if (hasOption) {
                    unitSelect.value = item.unit;
                }
            }

            if (kelasSelect && item.kelas_value) {
                const hasKelas = Array.from(kelasSelect.options || []).some((option) => option.value === item.kelas_value);
                if (hasKelas) {
                    kelasSelect.value = item.kelas_value;
                }
            }

            hideList();
            input.dispatchEvent(new Event('change', { bubbles: true }));
        };

        const render = (rows) => {
            items = rows;
            activeIndex = rows.length > 0 ? 0 : -1;
            list.replaceChildren();

            if (rows.length === 0) {
                showStatus('Tidak ada siswa yang cocok.');
                return;
            }

            rows.forEach((item, index) => {
                const option = document.createElement('li');
                option.setAttribute('role', 'option');
                option.className = 'cursor-pointer px-3 py-2 text-left text-[#0f172a] hover:bg-sky-50 dark:text-slate-100 dark:hover:bg-slate-800';

                const title = document.createElement('div');
                title.className = 'font-medium';
                title.textContent = item.nama || '—';

                const meta = document.createElement('div');
                meta.className = 'muted-text mt-0.5 font-mono text-xs';
                const unitLabel = item.unit_nama || item.unit || '';
                meta.textContent = [item.id_keu, unitLabel, item.kelas].filter(Boolean).join(' · ');

                option.append(title, meta);
                option.addEventListener('mousedown', (event) => {
                    event.preventDefault();
                    fillFields(item);
                });

                if (index === 0) {
                    option.classList.add('bg-sky-50', 'dark:bg-slate-800');
                }

                list.appendChild(option);
            });

            showList();
        };

        const fetchSuggestions = () => {
            const query = input.value.trim();

            if (query.length < MIN_CHARS) {
                hideList();
                return;
            }

            if (abortController) {
                abortController.abort();
            }

            abortController = new AbortController();
            const params = new URLSearchParams({
                q: query,
                field,
            });

            const form = input.closest('form');
            const unitSelector = root.getAttribute('data-siswa-suggest-unit');
            const unitSelect = unitSelector
                ? form?.querySelector(unitSelector)
                : form?.querySelector('[name="unit"], [name="CODE01"]');

            if (unitSelect?.value) {
                params.set('unit', unitSelect.value);
            }

            showStatus('Mencari…');

            fetch(`${url}?${params.toString()}`, {
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal: abortController.signal,
            })
                .then((response) => (response.ok ? response.json() : Promise.reject()))
                .then((payload) => {
                    render(Array.isArray(payload?.data) ? payload.data : []);
                })
                .catch((error) => {
                    if (error?.name !== 'AbortError') {
                        showStatus('Gagal memuat pilihan. Coba ketik lagi.');
                    }
                });
        };

        input.addEventListener('input', () => {
            window.clearTimeout(debounceTimer);
            debounceTimer = window.setTimeout(fetchSuggestions, 120);
        });

        input.addEventListener('keydown', (event) => {
            if (list.hidden) {
                return;
            }

            if (event.key === 'ArrowDown' && items.length > 0) {
                event.preventDefault();
                activeIndex = (activeIndex + 1) % items.length;
                highlight();
            } else if (event.key === 'ArrowUp' && items.length > 0) {
                event.preventDefault();
                activeIndex = (activeIndex - 1 + items.length) % items.length;
                highlight();
            } else if (event.key === 'Enter' && activeIndex >= 0 && items[activeIndex]) {
                event.preventDefault();
                fillFields(items[activeIndex]);
            } else if (event.key === 'Escape') {
                hideList();
            }
        });

        input.addEventListener('blur', () => {
            window.setTimeout(hideList, 120);
        });

        window.addEventListener('resize', () => {
            if (! list.hidden) {
                placeList();
            }
        });

        window.addEventListener('scroll', () => {
            if (! list.hidden) {
                placeList();
            }
        }, true);
    });
}

document.addEventListener('DOMContentLoaded', () => {
    bootThemeToggle();
    bootPasswordToggle();
    bootSidebarAccordion();
    bootMobileSidebar();
    bootTableFilter();
    bootTableGrouping();
    bootGlobalFilterBridge();
    bootFlashToasts();
    bootDetailToggle();
    bootTopLoadingBar();
    bootSiswaSuggest();
});
