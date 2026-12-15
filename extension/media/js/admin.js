/**
 * Behaviour for the Oh Dear admin pages. Each part looks for its own markup and does nothing when the page
 * has none of it. Loaded in the footer, so the markup is already in the page.
 */
(function () {
    'use strict';

    // Overview: close an open row menu when another opens, or on a click outside it or Escape.
    (function () {
        var menus = document.querySelectorAll('.ohdear-overview-menu');
        if (! menus.length) {
            return;
        }

        var closeAll = function (except) {
            menus.forEach(function (menu) { if (menu !== except) { menu.removeAttribute('open'); } });
        };
        menus.forEach(function (menu) {
            menu.addEventListener('toggle', function () { if (menu.open) { closeAll(menu); } });
        });
        document.addEventListener('click', function (event) {
            if (! event.target.closest('.ohdear-overview-menu')) { closeAll(null); }
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') { closeAll(null); }
        });
    })();

    // Check pages: ask Joomla every so often whether the check finished a new run, and reload when it has.
    (function () {
        var notice = document.querySelector('[data-ohdear-poll]');
        if (! notice || ! window.fetch) {
            return;
        }

        var startedAt = Date.now();
        var fast = notice.dataset.fast === '1';

        function nextDelay() {
            return fast && Date.now() - startedAt < 10 * 60 * 1000 ? 10000 : 30000;
        }

        function schedule() {
            if (Date.now() - startedAt < 30 * 60 * 1000) {
                window.setTimeout(poll, nextDelay());
            }
        }

        function userIsBusy() {
            var active = document.activeElement;
            if (active && /^(INPUT|TEXTAREA|SELECT)$/.test(active.tagName)) {
                return true;
            }

            // An open menu is busy; an open section, like the passed certificate checks, is just reading.
            return document.querySelector('dialog[open], details[open]:not(.ohdear-disclosure)') !== null;
        }

        function showNewResults() {
            var url = new URL(window.location.href);
            url.searchParams.delete('recheck');
            if (! userIsBusy()) {
                window.location.replace(url.toString());

                return;
            }
            notice.querySelector('[data-ohdear-poll-reload]').href = url.toString();
            notice.hidden = false;
        }

        function poll() {
            if (document.hidden) {
                schedule();

                return;
            }

            var url = notice.dataset.url
                + '&check_id=' + encodeURIComponent(notice.dataset.checkId)
                + '&ended_at=' + encodeURIComponent(notice.dataset.endedAt);

            window.fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
                .then(function (response) {
                    return response.ok ? response.json() : null;
                })
                .then(function (body) {
                    if (body && body.success && body.data && body.data.changed) {
                        showNewResults();

                        return;
                    }
                    schedule();
                })
                .catch(schedule);
        }

        schedule();
    })();

    // Buttons with data-ohdear-confirm ask in a dialog before they submit their form.
    (function () {
        var dialog = document.getElementById('ohdear-confirm-dialog');
        if (! dialog || typeof dialog.showModal !== 'function') {
            return;
        }

        var pending = null;
        var title = document.getElementById('ohdear-confirm-title');
        var text = document.getElementById('ohdear-confirm-text');
        var confirmButton = document.getElementById('ohdear-confirm-button');

        document.addEventListener('click', function (event) {
            var button = event.target.closest('[data-ohdear-confirm]');
            if (! button || button.disabled || ! button.form) {
                return;
            }

            event.preventDefault();
            pending = button;
            title.textContent = button.dataset.ohdearConfirm;
            text.textContent = button.dataset.ohdearConfirmText || '';
            text.hidden = ! button.dataset.ohdearConfirmText;
            confirmButton.textContent = button.dataset.ohdearConfirmButton || 'Confirm';

            // A row menu stays open behind the dialog otherwise.
            var menu = button.closest('details');
            if (menu) {
                menu.removeAttribute('open');
            }

            // Escape closes the dialog without setting a value, so clear the one from the last time it closed.
            dialog.returnValue = '';
            dialog.showModal();
        });

        // A click on the backdrop lands on the dialog element itself, outside its body.
        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) {
                dialog.close('cancel');
            }
        });

        dialog.addEventListener('close', function () {
            var button = pending;
            pending = null;
            if (button && dialog.returnValue === 'confirm') {
                // The button goes along as the submitter, so its name reaches the server.
                button.form.requestSubmit(button);
            }
        });
    })();

    // The result dialog after an action: show it, close it after a while, and take its params out of the URL.
    (function () {
        var dialog = document.getElementById('ohdear-recheck-dialog');
        if (! dialog) {
            return;
        }

        if (typeof dialog.showModal === 'function') {
            try { dialog.showModal(); } catch (e) { setTimeout(function () { dialog.showModal(); }, 0); }
            dialog.addEventListener('click', function (event) {
                var rect = dialog.getBoundingClientRect();
                var inDialog = rect.top <= event.clientY && event.clientY <= rect.top + rect.height
                    && rect.left <= event.clientX && event.clientX <= rect.left + rect.width;
                if (! inDialog) {
                    dialog.close();
                }
            });
            // Long enough to read the longer messages, like a refused run's.
            setTimeout(function () { if (dialog.open) { dialog.close(); } }, 10000);
        }

        dialog.querySelectorAll('[data-ohdear-dialog-close]').forEach(function (button) {
            button.addEventListener('click', function () { dialog.close(); });
        });

        if (window.history.replaceState) {
            var url = new URL(window.location.href);
            (dialog.dataset.cleanParams || '').split(',').forEach(function (param) {
                if (param) {
                    url.searchParams.delete(param);
                }
            });
            window.history.replaceState({}, document.title, url.pathname + url.search);
        }
    })();

    // Broken links: Edit asks for the new URL before its form submits.
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (! form.matches || ! form.matches('form[data-ohdear-edit-prompt]')) {
            return;
        }

        var value = window.prompt(form.dataset.ohdearEditPrompt, form.dataset.ohdearEditUrl || '');
        if (! value) {
            event.preventDefault();

            return;
        }
        form.elements.replacement_url.value = value;
    });
})();
