(function () {
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // ===== Otkrivanje elemenata kad udju u vidljivi deo ekrana =====
    function revealAll(targets) {
        for (var i = 0; i < targets.length; i++) {
            targets[i].classList.add('is-visible');
        }
    }

    function setupReveal() {
        var targets = document.querySelectorAll('[data-reveal], [data-reveal-group]');

        if (reduceMotion || !('IntersectionObserver' in window)) {
            revealAll(targets);
            return;
        }

        var observer = new IntersectionObserver(function (entries) {
            for (var i = 0; i < entries.length; i++) {
                if (!entries[i].isIntersecting) {
                    continue;
                }

                entries[i].target.classList.add('is-visible');
                observer.unobserve(entries[i].target);
            }
        }, { threshold: 0.15, rootMargin: '0px 0px -8% 0px' });

        for (var j = 0; j < targets.length; j++) {
            observer.observe(targets[j]);
        }
    }

    // ===== Nasi radovi: dugmad levo/desno, jedna slika po kliku =====
    function setupWorksCarousel() {
        var track = document.getElementById('works-track');
        var previousButton = document.getElementById('works-prev');
        var nextButton = document.getElementById('works-next');
        var items = [];
        var isUpdateScheduled = false;

        if (track === null || previousButton === null || nextButton === null) {
            return;
        }

        items = track.querySelectorAll('.works__item');

        // Razmak izmedju pocetaka dve susedne slike (sirina slike minus preklop)
        function getStep() {
            if (items.length < 2) {
                return track.clientWidth;
            }

            return items[1].offsetLeft - items[0].offsetLeft;
        }

        function getCurrentIndex() {
            return Math.round(track.scrollLeft / getStep());
        }

        function goToIndex(index) {
            var lastIndex = items.length - 1;
            var behavior = 'smooth';

            if (index < 0) {
                index = 0;
            }

            if (index > lastIndex) {
                index = lastIndex;
            }

            if (reduceMotion) {
                behavior = 'auto';
            }

            track.scrollTo({ left: index * getStep(), behavior: behavior });
        }

        function updateButtons() {
            var maxScroll = track.scrollWidth - track.clientWidth;

            previousButton.disabled = track.scrollLeft <= 4;
            nextButton.disabled = track.scrollLeft >= maxScroll - 4;
        }

        previousButton.addEventListener('click', function () {
            goToIndex(getCurrentIndex() - 1);
        });

        nextButton.addEventListener('click', function () {
            goToIndex(getCurrentIndex() + 1);
        });

        track.addEventListener('scroll', function () {
            if (isUpdateScheduled) {
                return;
            }

            isUpdateScheduled = true;

            window.requestAnimationFrame(function () {
                updateButtons();
                isUpdateScheduled = false;
            });
        }, { passive: true });

        window.addEventListener('resize', updateButtons);
        updateButtons();
    }

    // ===== Korpa: dugme "Rezervisi", dropdown opcija, pop-up i ikonica korpe =====
    function setupCart() {
        var widget = document.getElementById('cart-widget');
        var fab = document.getElementById('cart-fab');
        var fabCount = document.getElementById('cart-fab-count');
        var toast = document.getElementById('cart-toast');
        var toastName = document.getElementById('cart-toast-name');
        var toastClose = document.getElementById('cart-toast-close');
        var announcer = document.getElementById('cart-announcer');
        var csrfMeta = document.querySelector('meta[name="csrf-token"]');
        var csrfToken = '';
        var storeUrl = '';
        var stateUrl = '';
        var genericError = '';
        var toastTimer = null;

        // Na stranici korpe nema widgeta (ni dugmadi za dodavanje)
        if (widget === null) {
            return;
        }

        if (csrfMeta !== null) {
            csrfToken = csrfMeta.getAttribute('content');
        }

        storeUrl = widget.getAttribute('data-store-url');
        stateUrl = widget.getAttribute('data-state-url');
        genericError = widget.getAttribute('data-error-message');

        // ----- Ikonica korpe -----
        function updateFab(count) {
            if (count > 0) {
                fab.classList.add('is-visible');
            } else {
                fab.classList.remove('is-visible');
            }

            fabCount.textContent = count;
            fab.setAttribute('aria-label', 'Korpa, broj usluga: ' + count);
        }

        function bumpFabCount() {
            fabCount.classList.remove('is-bump');
            void fabCount.offsetWidth;
            fabCount.classList.add('is-bump');
        }

        // ----- Pop-up "Dodali ste ... u korpu" -----
        function hideToast() {
            toast.classList.remove('is-open');
            toast.setAttribute('aria-hidden', 'true');

            if (toastTimer !== null) {
                window.clearTimeout(toastTimer);
                toastTimer = null;
            }
        }

        function showToast(serviceName, message) {
            toastName.textContent = serviceName;
            toast.classList.add('is-open');
            toast.setAttribute('aria-hidden', 'false');

            // Citaci ekrana: prvo prazno pa tekst, da se isti tekst procita i drugi put
            announcer.textContent = '';
            window.setTimeout(function () {
                announcer.textContent = message;
            }, 50);

            if (toastTimer !== null) {
                window.clearTimeout(toastTimer);
            }

            toastTimer = window.setTimeout(hideToast, 6500);
        }

        toastClose.addEventListener('click', hideToast);

        // ----- Slanje na server -----
        function extractError(data) {
            var key = '';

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

        // onDone(uspeh, poruka) se zove kad server odgovori
        function addToCart(serviceId, optionIds, onDone) {
            fetch(storeUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    service_id: parseInt(serviceId, 10),
                    options: optionIds
                })
            }).then(function (response) {
                return response.json().then(function (data) {
                    return { ok: response.ok, data: data };
                });
            }).then(function (result) {
                if (result.ok) {
                    updateFab(result.data.count);
                    bumpFabCount();
                    showToast(result.data.name, result.data.message);
                    onDone(true, '');
                    return;
                }

                onDone(false, extractError(result.data));
            }).catch(function () {
                onDone(false, genericError);
            });
        }

        // ----- Dropdown sa opcijama -----
        function findButtonForPanel(panel) {
            return document.querySelector('[aria-controls="' + panel.id + '"]');
        }

        function openPanel(panel) {
            var button = findButtonForPanel(panel);

            panel.classList.add('is-open');

            if (button !== null) {
                button.setAttribute('aria-expanded', 'true');
            }
        }

        function closePanel(panel) {
            var button = findButtonForPanel(panel);

            panel.classList.remove('is-open');

            if (button !== null) {
                button.setAttribute('aria-expanded', 'false');
            }
        }

        function closeOtherPanels(exceptPanel) {
            var openPanels = document.querySelectorAll('.option-panel.is-open');

            for (var i = 0; i < openPanels.length; i++) {
                if (openPanels[i] !== exceptPanel) {
                    closePanel(openPanels[i]);
                }
            }
        }

        // Vraca izbor u pocetno stanje (obavezne grupe bez izbora, opcione na "Bez izbora")
        function resetPanel(panel) {
            var radios = panel.querySelectorAll('input[type="radio"]');
            var errorBox = panel.querySelector('.option-panel__error');

            for (var i = 0; i < radios.length; i++) {
                radios[i].checked = radios[i].defaultChecked;
            }

            errorBox.textContent = '';
        }

        function setPanelBusy(panel, isBusy) {
            var controls = panel.querySelectorAll('input, button');

            for (var i = 0; i < controls.length; i++) {
                controls[i].disabled = isBusy;
            }
        }

        // Skuplja izabrane opcije i proverava obavezne grupe
        function collectSelection(panel) {
            var optionIds = [];
            var errorMessage = '';
            var groups = panel.querySelectorAll('.pick-group');

            for (var i = 0; i < groups.length; i++) {
                var checked = groups[i].querySelector('input[type="radio"]:checked');

                if (checked === null || checked.value === '') {
                    if (groups[i].getAttribute('data-required') === '1' && errorMessage === '') {
                        errorMessage = groups[i].getAttribute('data-missing-message');
                    }

                    continue;
                }

                optionIds.push(parseInt(checked.value, 10));
            }

            return { optionIds: optionIds, errorMessage: errorMessage };
        }

        function submitPanel(panel) {
            var selection = collectSelection(panel);
            var errorBox = panel.querySelector('.option-panel__error');
            var serviceId = panel.getAttribute('data-service-id');

            errorBox.textContent = '';

            if (selection.errorMessage !== '') {
                errorBox.textContent = selection.errorMessage;
                return;
            }

            setPanelBusy(panel, true);

            addToCart(serviceId, selection.optionIds, function (isSuccess, message) {
                setPanelBusy(panel, false);

                if (isSuccess) {
                    resetPanel(panel);
                    closePanel(panel);
                } else {
                    errorBox.textContent = message;
                }
            });
        }

        // ----- Klikovi -----
        document.addEventListener('click', function (event) {
            var reserveButton = event.target.closest('[data-reserve]');
            var confirmButton = event.target.closest('[data-option-confirm]');
            var panel = null;
            var isOpen = false;

            if (reserveButton !== null) {
                // Usluga bez opcija: odmah u korpu
                if (reserveButton.getAttribute('data-has-options') !== '1') {
                    reserveButton.disabled = true;

                    addToCart(reserveButton.getAttribute('data-service-id'), [], function (isSuccess, message) {
                        reserveButton.disabled = false;

                        if (!isSuccess) {
                            window.alert(message);
                        }
                    });

                    return;
                }

                // Usluga sa opcijama: otvori ili zatvori dropdown
                panel = document.getElementById(reserveButton.getAttribute('aria-controls'));
                isOpen = panel.classList.contains('is-open');

                closeOtherPanels(panel);

                if (isOpen) {
                    closePanel(panel);
                } else {
                    openPanel(panel);
                }

                return;
            }

            if (confirmButton !== null) {
                submitPanel(confirmButton.closest('.option-panel'));
            }
        });

        // Jedna obavezna grupa: dodaje se cim se izabere opcija
        document.addEventListener('change', function (event) {
            var input = event.target;
            var panel = null;

            if (!input.classList || !input.classList.contains('option-choice__input')) {
                return;
            }

            panel = input.closest('.option-panel');

            if (panel.getAttribute('data-auto-add') === '1' && input.value !== '') {
                submitPanel(panel);
            }
        });

        // Escape zatvara dropdown-e i pop-up
        document.addEventListener('keydown', function (event) {
            var openPanels = [];

            if (event.key !== 'Escape') {
                return;
            }

            openPanels = document.querySelectorAll('.option-panel.is-open');

            for (var i = 0; i < openPanels.length; i++) {
                closePanel(openPanels[i]);
            }

            hideToast();
        });

        // Vracanje na stranicu iz kesa browsera (dugme nazad): osvezi broj u korpi
        window.addEventListener('pageshow', function (event) {
            if (!event.persisted) {
                return;
            }

            hideToast();

            fetch(stateUrl, {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' }
            }).then(function (response) {
                return response.json();
            }).then(function (data) {
                updateFab(data.count);
            }).catch(function () {
                // Ako ne uspe, ostaje stanje koje je stranica imala
            });
        });
    }

    setupReveal();
    setupWorksCarousel();
    setupCart();
})();
