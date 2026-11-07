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

    refreshSelection();
})();
