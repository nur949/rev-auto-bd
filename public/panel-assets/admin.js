(() => {
    'use strict';

    const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    const checkedRows = () => Array.from(document.querySelectorAll('.row-check:checked'));

    const refreshSelection = () => {
        const count = checkedRows().length;

        document.querySelectorAll('[data-selected-count]').forEach((el) => {
            el.textContent = count;
        });
        document.querySelectorAll('.bulk-bar').forEach((bar) => {
            bar.classList.toggle('is-visible', count > 0);
        });
    };

    document.addEventListener('change', (event) => {
        const target = event.target;

        if (target.matches('[data-check-all]')) {
            document.querySelectorAll('.row-check').forEach((box) => {
                box.checked = target.checked;
            });
        }

        if (target.matches('[data-check-all], .row-check')) {
            refreshSelection();
        }

        if (target.matches('select[data-navigate]')) {
            window.location.href = target.value;
        }

        if (target.matches('input[type="file"][data-preview]')) {
            const preview = document.querySelector(target.dataset.preview);
            const file = target.files?.[0];

            if (preview && file && file.type.startsWith('image/')) {
                preview.src = URL.createObjectURL(file);
                preview.hidden = false;
            }
        }
    });

    // Confirm prompts and bulk id collection happen on submit, so they also cover the Enter key.
    document.addEventListener('submit', (event) => {
        const form = event.target;

        if (form.matches('[data-bulk]')) {
            const rows = checkedRows();

            if (! rows.length) {
                event.preventDefault();
                window.alert('Select at least one row first.');

                return;
            }

            form.querySelectorAll('input[data-bulk-id]').forEach((input) => input.remove());
            rows.forEach((row) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'ids[]';
                input.value = row.value;
                input.dataset.bulkId = '';
                form.appendChild(input);
            });

            if (form.dataset.confirm && ! window.confirm(form.dataset.confirm.replace('{count}', rows.length))) {
                event.preventDefault();

                return;
            }
        } else if (form.dataset.confirm && ! window.confirm(form.dataset.confirm)) {
            event.preventDefault();

            return;
        }

        form.querySelectorAll('button[type="submit"]:not([formnovalidate])').forEach((button) => {
            window.setTimeout(() => {
                button.disabled = true;
            }, 0);
        });
    });

    document.addEventListener('click', (event) => {
        const toggle = event.target.closest('[data-password-toggle]');

        if (toggle) {
            const input = document.querySelector(toggle.dataset.passwordToggle);
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            toggle.setAttribute('aria-pressed', String(show));
            toggle.textContent = show ? 'Hide' : 'Show';
        }

        const themeButton = event.target.closest('[data-theme-set]');

        if (themeButton) {
            setTheme(themeButton.dataset.themeSet);
        }

        const commentsButton = event.target.closest('[data-comments-url]');

        if (commentsButton) {
            openComments(commentsButton);
        }

        const fraudButton = event.target.closest('[data-fraud-url]');

        if (fraudButton) {
            openFraudCheck(fraudButton);
        }

        const copyButton = event.target.closest('[data-copy]');

        if (copyButton) {
            navigator.clipboard?.writeText(copyButton.dataset.copy).then(() => {
                const label = copyButton.textContent;
                copyButton.textContent = 'Copied';
                window.setTimeout(() => {
                    copyButton.textContent = label;
                }, 1200);
            });
        }
    });

    /* Theme: light, dark or follow the system. The head script applies it before first paint. */
    const media = window.matchMedia('(prefers-color-scheme: dark)');

    const applyTheme = (choice) => {
        const dark = choice === 'dark' || (choice === 'system' && media.matches);
        document.documentElement.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
        document.querySelectorAll('[data-theme-set]').forEach((button) => {
            button.classList.toggle('active', button.dataset.themeSet === choice);
        });
    };

    const storedTheme = () => {
        try {
            return window.localStorage.getItem('admin-theme') || 'system';
        } catch {
            return 'system';
        }
    };

    const setTheme = (choice) => {
        try {
            window.localStorage.setItem('admin-theme', choice);
        } catch {
            /* Private mode: the choice lasts for this page only. */
        }
        applyTheme(choice);
    };

    media.addEventListener('change', () => {
        if (storedTheme() === 'system') {
            applyTheme('system');
        }
    });
    applyTheme(storedTheme());

    /* Order comments. Every value from the server goes in through textContent. */
    const modalEl = document.getElementById('commentModal');
    let commentsUrl = null;

    const commentNode = (comment) => {
        const item = document.createElement('div');
        item.className = 'border-start border-2 ps-3 py-2 mb-2';
        const head = document.createElement('div');
        head.className = 'd-flex justify-content-between flex-wrap gap-1 small';
        const author = document.createElement('strong');
        author.textContent = comment.author;
        const time = document.createElement('span');
        time.className = 'text-secondary';
        time.textContent = `${comment.time} (${comment.ago})`;
        head.append(author, time);
        const body = document.createElement('div');
        body.className = 'text-break-all';
        body.textContent = comment.body;
        item.append(head, body);

        return item;
    };

    const setListMessage = (list, text) => {
        list.replaceChildren();
        const empty = document.createElement('div');
        empty.className = 'text-secondary text-center py-3';
        empty.dataset.empty = '';
        empty.textContent = text;
        list.append(empty);
    };

    const openComments = (button) => {
        if (! modalEl) {
            return;
        }

        commentsUrl = button.dataset.commentsUrl;
        modalEl.querySelector('[data-comment-title]').textContent = button.dataset.commentsTitle ?? '';
        modalEl.querySelector('[data-comment-error]').textContent = '';
        modalEl.querySelector('textarea').value = '';
        modalEl.dataset.counter = button.dataset.commentsCounter ?? '';
        const list = modalEl.querySelector('[data-comment-list]');
        setListMessage(list, 'Loading...');
        window.bootstrap.Modal.getOrCreateInstance(modalEl).show();

        fetch(commentsUrl, { headers: { Accept: 'application/json' } })
            .then((response) => response.ok ? response.json() : Promise.reject(response))
            .then((data) => {
                if (! data.comments.length) {
                    setListMessage(list, 'No comments yet.');

                    return;
                }
                list.replaceChildren(...data.comments.map(commentNode));
            })
            .catch(() => setListMessage(list, 'Could not load comments.'));
    };

    modalEl?.querySelector('form').addEventListener('submit', (event) => {
        event.preventDefault();
        event.stopImmediatePropagation();

        const form = event.target;
        const textarea = form.querySelector('textarea');
        const button = form.querySelector('button');
        const error = form.querySelector('[data-comment-error]');
        const body = textarea.value.trim();

        if (! body || ! commentsUrl) {
            return;
        }

        button.disabled = true;
        error.textContent = '';

        fetch(commentsUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ body }),
        })
            .then((response) => response.json().then((data) => ({ ok: response.ok, data })))
            .then(({ ok, data }) => {
                if (! ok) {
                    error.textContent = data.message ?? 'Could not save the comment.';

                    return;
                }

                textarea.value = '';
                const list = modalEl.querySelector('[data-comment-list]');
                list.querySelector('[data-empty]')?.remove();
                list.prepend(commentNode(data.comment));

                const counter = document.getElementById(modalEl.dataset.counter);
                if (counter) {
                    counter.textContent = data.count;
                }
            })
            .catch(() => {
                error.textContent = 'Network error. Try again.';
            })
            .finally(() => {
                button.disabled = false;
            });
    }, true);

    /* Fraud check. Server values only reach the page through textContent and a fixed logo whitelist. */
    const fraudModalEl = document.getElementById('fraudModal');
    const knownLogos = ['steadfast', 'pathao', 'redx', 'paperfly', 'parceldex', 'courierfast'];

    const logoSrc = (slug) => {
        const base = fraudModalEl.dataset.logoBase;
        const key = String(slug ?? '').toLowerCase();

        return knownLogos.includes(key) ? `${base}/${key}.png` : `${base}/generic.svg`;
    };

    const fraudMessage = (body, text, tone) => {
        const box = document.createElement('div');
        box.className = tone ? `alert alert-${tone} mb-0` : 'text-secondary text-center py-4';
        box.textContent = text;
        body.replaceChildren(box);
    };

    const cell = (tag, text, className) => {
        const node = document.createElement(tag);
        node.textContent = text;
        if (className) {
            node.className = className;
        }

        return node;
    };

    const fraudRow = (row, isSummary) => {
        const tr = document.createElement('tr');
        const logoCell = document.createElement('td');

        if (isSummary) {
            tr.className = 'fw-bold';
        } else {
            const img = document.createElement('img');
            img.src = logoSrc(row.slug);
            img.alt = '';
            img.height = 24;
            img.loading = 'lazy';
            logoCell.append(img);
        }

        tr.append(
            logoCell,
            cell('td', isSummary ? 'All couriers' : String(row.name ?? '')),
            cell('td', String(Number(row.total) || 0), 'num'),
            cell('td', String(Number(row.success) || 0), 'num text-success'),
            cell('td', String(Number(row.cancelled) || 0), 'num text-danger'),
            cell('td', `${Number(row.ratio) || 0}%`, 'num'),
        );

        return tr;
    };

    const fraudTable = (data) => {
        const table = document.createElement('table');
        table.className = 'table table-vcenter card-table mb-0';
        const headRow = document.createElement('tr');
        headRow.append(
            cell('th', '', 'w-1'),
            cell('th', 'Courier'),
            cell('th', 'Total', 'num'),
            cell('th', 'Delivered', 'num'),
            cell('th', 'Cancelled', 'num'),
            cell('th', 'Success', 'num'),
        );
        const thead = document.createElement('thead');
        thead.append(headRow);
        const tbody = document.createElement('tbody');
        data.rows.forEach((row) => tbody.append(fraudRow(row, false)));
        if (data.summary) {
            tbody.append(fraudRow(data.summary, true));
        }
        table.append(thead, tbody);
        const wrap = document.createElement('div');
        wrap.className = 'table-responsive';
        wrap.append(table);

        return wrap;
    };

    const openFraudCheck = (button) => {
        if (! fraudModalEl) {
            return;
        }

        const body = fraudModalEl.querySelector('[data-fraud-body]');
        fraudModalEl.querySelector('[data-fraud-phone]').textContent = button.dataset.fraudPhone ?? '';
        fraudMessage(body, 'Checking courier history...');
        window.bootstrap.Modal.getOrCreateInstance(fraudModalEl).show();

        fetch(button.dataset.fraudUrl, { headers: { Accept: 'application/json' } })
            .then((response) => {
                if (response.status === 429) {
                    return { ok: false, message: 'Too many checks. Wait a minute and try again.' };
                }

                return response.ok ? response.json() : Promise.reject(response);
            })
            .then((data) => {
                if (! data.ok) {
                    fraudMessage(body, String(data.message ?? 'The check failed.'), 'danger');

                    return;
                }

                const rows = Array.isArray(data.rows) ? data.rows : [];

                if (! rows.length && ! data.summary) {
                    fraudMessage(body, 'No courier history for this number yet.', 'info');

                    return;
                }

                body.replaceChildren(fraudTable({ rows, summary: data.summary }));
            })
            .catch(() => fraudMessage(body, 'Could not run the check. Try again.', 'danger'));
    };

    refreshSelection();
})();
