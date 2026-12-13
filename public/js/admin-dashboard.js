// Admin pocetna: potvrda i odbijanje zahteva, otkazivanje termina (bez ponovnog ucitavanja stranice)
(function () {
    'use strict';

    var root = document.getElementById('dash');

    if (root === null) {
        return;
    }

    var urls = {
        approve: root.getAttribute('data-approve-url'),
        reject: root.getAttribute('data-reject-url'),
        cancel: root.getAttribute('data-cancel-url')
    };
    var csrfToken = root.getAttribute('data-csrf');
    var genericError = root.getAttribute('data-error');
    var toast = document.getElementById('dash-toast');
    var notice = document.getElementById('dash-notice');
    var pendingList = document.getElementById('pending-list');
    var pendingEmpty = document.getElementById('pending-empty');
    var toastTimer = null;
    var hiddenAt = null;
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var agendaRoot = document.getElementById('agenda-days');
    var agendaPageSize = agendaRoot !== null ? parseInt(agendaRoot.getAttribute('data-page-size'), 10) || 5 : 5;
    var agendaShown = agendaPageSize;

    function urlFor(action, id) {
        return urls[action].replace('__ID__', encodeURIComponent(id));
    }

    // Slanje na server: onDone(uspeh, status, podaci)
    function sendJson(url, payload, onDone) {
        fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify(payload)
        }).then(function (response) {
            // Istekla prijava (401) ili istekao CSRF token (419): ponovno ucitavanje vodi na prijavu
            if (response.status === 401 || response.status === 419) {
                window.location.reload();
                return;
            }

            return response.json().catch(function () {
                return {};
            }).then(function (data) {
                onDone(response.ok, response.status, data);
            });
        }).catch(function () {
            onDone(false, 0, {});
        });
    }

    function extractError(data) {
        var key;

        if (data && data.errors) {
            for (key in data.errors) {
                if (Object.prototype.hasOwnProperty.call(data.errors, key) && data.errors[key].length > 0) {
                    return data.errors[key][0];
                }
            }
        }

        if (data && data.message) {
            return data.message;
        }

        return genericError;
    }

    function showToast(text, duration) {
        toast.textContent = text;
        toast.hidden = false;

        if (toastTimer !== null) {
            window.clearTimeout(toastTimer);
        }

        toastTimer = window.setTimeout(function () {
            toast.hidden = true;
        }, duration || 4000);
    }

    function showError(item, text) {
        var box = item.querySelector('[data-error]');

        if (box !== null) {
            box.textContent = text;
        }
    }

    // Prikazuje jedan deo kartice (main, reject, cancel, stale), ostale krije
    function setPanel(item, name) {
        var panels = item.querySelectorAll('[data-panel]');
        var i;
        var target = null;

        for (i = 0; i < panels.length; i++) {
            panels[i].hidden = panels[i].getAttribute('data-panel') !== name;

            if (!panels[i].hidden) {
                target = panels[i];
            }
        }

        item.setAttribute('data-state', name);
        showError(item, '');

        if (target !== null && name !== 'main') {
            // Na telefonu se ne fokusira polje za tekst, da tastatura ne iskoci sama
            var selector = window.matchMedia('(pointer: fine)').matches ? 'textarea, button' : 'button';
            var focusable = target.querySelector(selector);

            if (focusable !== null) {
                focusable.focus();
            }
        }
    }

    function setBusy(item, busy) {
        var controls = item.querySelectorAll('button, input, textarea');
        var i;

        item.classList.toggle('is-busy', busy);

        for (i = 0; i < controls.length; i++) {
            controls[i].disabled = busy;
        }
    }

    function updatePendingCounts() {
        var count = pendingList.querySelectorAll('.req').length;
        var counters = document.querySelectorAll('[data-count="pending"]');
        var badges = document.querySelectorAll('[data-pending-badge]');
        var stat = root.querySelector('[data-stat="pending"]');
        var i;

        for (i = 0; i < counters.length; i++) {
            counters[i].textContent = String(count);

            if (counters[i].classList.contains('dash-count')) {
                counters[i].toggleAttribute('data-zero', count === 0);
            }
        }

        for (i = 0; i < badges.length; i++) {
            badges[i].textContent = String(count);
            badges[i].setAttribute('aria-label', count + ' čeka potvrdu');
            badges[i].hidden = count === 0;
        }

        if (stat !== null) {
            stat.classList.toggle('has-items', count > 0);
        }

        pendingEmpty.hidden = count > 0;
    }

    function removeItem(item, onRemoved) {
        item.classList.add('is-done');

        window.setTimeout(function () {
            var list = item.parentNode;

            item.remove();

            if (onRemoved) {
                onRemoved(list);
            }
        }, reduceMotion ? 0 : 280);
    }

    // Posle izmene: sveze stanje termina i brojeva sa servera (zahtevi na cekanju se ne diraju,
    // da se ne izgubi cena koju je admin vec upisao u drugoj kartici)
    function refreshAgenda() {
        fetch(window.location.pathname, {
            credentials: 'same-origin',
            headers: { 'Accept': 'text/html' }
        }).then(function (response) {
            if (!response.ok || response.redirected) {
                return null;
            }

            return response.text();
        }).then(function (html) {
            if (!html) {
                return;
            }

            var doc = new DOMParser().parseFromString(html, 'text/html');
            var freshAgenda = doc.getElementById('agenda-days');
            var agenda = document.getElementById('agenda-days');
            var names = ['today', 'tomorrow'];
            var i;

            if (freshAgenda !== null && agenda !== null && !agenda.querySelector('[data-state="cancel"], .is-busy')) {
                agenda.replaceChildren.apply(agenda, Array.prototype.slice.call(freshAgenda.childNodes).map(function (node) {
                    return document.importNode(node, true);
                }));
                applyAgendaLimit();
            }

            for (i = 0; i < names.length; i++) {
                var fresh = doc.querySelector('.dash-stat [data-count="' + names[i] + '"]');
                var current = root.querySelector('.dash-stat [data-count="' + names[i] + '"]');

                if (fresh !== null && current !== null) {
                    current.textContent = fresh.textContent;
                }
            }

            // Novi zahtev je stigao u medjuvremenu: ponudi osvezavanje umesto da se lista sama menja
            var freshPending = doc.querySelectorAll('#pending-list .req').length;

            if (freshPending > pendingList.querySelectorAll('.req').length) {
                notice.hidden = false;
            }
        }).catch(function () {
            // Nije kriticno: stanje se vidi posle sledeceg ucitavanja
        });
    }

    // Potvrdjeni termini: vidi se prvih agendaShown, ostali su skriveni do "Pogledaj jos".
    // Dan se vidi ako mu je bar jedan termin vidljiv (danasnji dan uvek).
    function applyAgendaLimit() {
        var agenda = document.getElementById('agenda-days');

        if (agenda === null) {
            return;
        }

        var items = agenda.querySelectorAll('[data-agenda-item]');
        var dayBlocks = agenda.querySelectorAll('[data-agenda-day]');
        var moreButton = agenda.querySelector('[data-action="agenda-more"]');
        var left = agenda.querySelector('[data-agenda-left]');
        var i;

        for (i = 0; i < items.length; i++) {
            items[i].hidden = i >= agendaShown;
        }

        for (i = 0; i < dayBlocks.length; i++) {
            dayBlocks[i].hidden = !dayBlocks[i].classList.contains('is-today')
                && dayBlocks[i].querySelector('[data-agenda-item]:not([hidden])') === null;
        }

        if (moreButton !== null) {
            moreButton.hidden = agendaShown >= items.length;
        }

        if (left !== null) {
            left.textContent = '(' + Math.max(0, items.length - agendaShown) + ')';
        }
    }

    function showMoreAgenda() {
        var agenda = document.getElementById('agenda-days');
        var firstNew = agenda !== null ? agenda.querySelectorAll('[data-agenda-item]')[agendaShown] : null;

        agendaShown += agendaPageSize;
        applyAgendaLimit();

        // Fokus na prvi novi termin, da se sa tastature nastavlja odatle
        if (firstNew) {
            var summary = firstNew.querySelector('summary');

            if (summary !== null) {
                summary.focus({ preventScroll: true });
            }
        }
    }

    // "2.500", "2 500" ili "2500" -> "2500". Decimalni zarez ili slova nisu dozvoljeni.
    function normalizePrice(raw) {
        var value = raw.replace(/\s+/g, '');

        if (value === '') {
            return '';
        }

        if (/^\d{1,3}(\.\d{3})+$/.test(value)) {
            value = value.replace(/\./g, '');
        }

        if (!/^\d{1,7}$/.test(value)) {
            return null;
        }

        return String(parseInt(value, 10));
    }

    function approve(item) {
        var priceInput = item.querySelector('[data-price]');
        var payload = {};

        if (priceInput !== null) {
            var price = normalizePrice(priceInput.value);

            if (price === null) {
                showError(item, 'Upiši cenu u dinarima, samo cifre (npr. 2500).');
                priceInput.focus();
                return;
            }

            if (price !== '') {
                payload.price = price;
            }
        }

        setBusy(item, true);

        sendJson(urlFor('approve', item.getAttribute('data-id')), payload, function (ok, status, data) {
            if (ok) {
                showToast(data.message || 'Rezervacija je potvrđena.', data.mail_sent === false ? 10000 : 4000);
                removeItem(item, function () {
                    updatePendingCounts();
                    refreshAgenda();
                });
                return;
            }

            setBusy(item, false);
            handleFailure(item, status, data);
        });
    }

    // Poruka klijentu i izbor "Posalji klijentu mejl" iz otvorenog dela kartice
    function messagePayload(item) {
        var reasonInput = item.querySelector('[data-reason]');
        var notifyInput = item.querySelector('[data-notify]');
        var reason = reasonInput !== null ? reasonInput.value.trim() : '';

        return {
            reason: reason === '' ? null : reason,
            notify: notifyInput !== null && notifyInput.checked
        };
    }

    function reject(item) {
        var payload = messagePayload(item);

        setBusy(item, true);

        sendJson(urlFor('reject', item.getAttribute('data-id')), payload, function (ok, status, data) {
            if (ok) {
                // Neuspelo slanje mejla ostaje duze na ekranu, da admin stigne da procita
                showToast(data.message || 'Zahtev je uklonjen.', data.mail_sent === false ? 10000 : 4000);
                removeItem(item, function () {
                    updatePendingCounts();
                });
                return;
            }

            setBusy(item, false);
            handleFailure(item, status, data);
        });
    }

    function cancel(item) {
        var payload = messagePayload(item);

        setBusy(item, true);

        sendJson(urlFor('cancel', item.getAttribute('data-id')), payload, function (ok, status, data) {
            if (ok) {
                showToast(data.message || 'Termin je otkazan.', data.mail_sent === false ? 10000 : 4000);
                removeItem(item, function () {
                    refreshAgenda();
                });
                return;
            }

            setBusy(item, false);
            handleFailure(item, status, data);
        });
    }

    // Zahtev je vec obradjen (npr. u kalendaru ili na drugom uredjaju): ponudi osvezavanje
    function handleFailure(item, status, data) {
        if (status === 422 && data && data.errors && data.errors.reservation) {
            setPanel(item, 'stale');
        } else if (item.getAttribute('data-state') === 'reject') {
            setPanel(item, 'main');
        }

        showError(item, extractError(data));
    }

    root.addEventListener('click', function (event) {
        var button = event.target.closest('[data-action]');

        if (button === null || button.disabled) {
            return;
        }

        var action = button.getAttribute('data-action');
        var item = button.closest('[data-item]');

        if (action === 'reload') {
            window.location.reload();
            return;
        }

        if (action === 'agenda-more') {
            showMoreAgenda();
            return;
        }

        if (item === null) {
            return;
        }

        if (action === 'approve') {
            approve(item);
        } else if (action === 'reject-start') {
            setPanel(item, 'reject');
        } else if (action === 'reject') {
            reject(item);
        } else if (action === 'cancel-start') {
            setPanel(item, 'cancel');
        } else if (action === 'cancel') {
            cancel(item);
        } else if (action === 'back') {
            setPanel(item, 'main');

            var mainButton = item.querySelector('[data-panel="main"] button');

            if (mainButton !== null) {
                mainButton.focus();
            }
        }
    });

    // Enter u polju za cenu = Potvrdi
    root.addEventListener('keydown', function (event) {
        if (event.key === 'Enter' && event.target.hasAttribute('data-price')) {
            event.preventDefault();
            approve(event.target.closest('[data-item]'));
        }
    });

    // Admin se vraca na otvoren tab posle duzeg vremena: prikazi sveze stanje,
    // osim ako je usred unosa (upisana cena, otvoreno odbijanje ili otkazivanje)
    function isInteracting() {
        var prices = root.querySelectorAll('[data-price]');
        var i;

        for (i = 0; i < prices.length; i++) {
            if (prices[i].value.trim() !== '') {
                return true;
            }
        }

        return root.querySelector('.is-busy, [data-state="reject"], [data-state="cancel"]') !== null;
    }

    document.addEventListener('visibilitychange', function () {
        if (document.hidden) {
            hiddenAt = Date.now();
            return;
        }

        if (hiddenAt !== null && Date.now() - hiddenAt > 60000 && !isInteracting()) {
            window.location.reload();
        }
    });
})();
