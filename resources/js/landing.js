(function () {
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var rootElement = document.documentElement;
    var parallaxVisible = [];

    function pad(number) {
        if (number < 10) {
            return '0' + number;
        }

        return String(number);
    }

    function revealAll(targets) {
        for (var i = 0; i < targets.length; i++) {
            targets[i].classList.add('is-visible');
        }
    }

    function setupStagger() {
        var groups = document.querySelectorAll('[data-reveal-group]');
        var items = null;
        var i = 0;
        var j = 0;

        for (i = 0; i < groups.length; i++) {
            if (groups[i].classList.contains('service-row')) {
                continue;
            }

            items = groups[i].querySelectorAll('[data-reveal-item]');

            for (j = 0; j < items.length; j++) {
                if (items[j].style.getPropertyValue('--reveal-delay') === '') {
                    items[j].style.setProperty('--reveal-delay', (j * 110) + 'ms');
                }
            }
        }
    }

    function setupReveal() {
        var targets = document.querySelectorAll('[data-reveal], [data-reveal-group]');
        var observer = null;
        var maskObserver = null;
        var maskPairs = [];
        var j = 0;

        if (reduceMotion || !('IntersectionObserver' in window)) {
            revealAll(targets);
            return;
        }

        observer = new IntersectionObserver(function (entries) {
            for (var i = 0; i < entries.length; i++) {
                if (!entries[i].isIntersecting) {
                    continue;
                }

                entries[i].target.classList.add('is-visible');
                observer.unobserve(entries[i].target);
            }
        }, { threshold: 0.12, rootMargin: '0px 0px -8% 0px' });

        maskObserver = new IntersectionObserver(function (entries) {
            for (var i = 0; i < entries.length; i++) {
                if (!entries[i].isIntersecting) {
                    continue;
                }

                for (var k = 0; k < maskPairs.length; k++) {
                    if (maskPairs[k].parent === entries[i].target) {
                        maskPairs[k].element.classList.add('is-visible');
                    }
                }

                maskObserver.unobserve(entries[i].target);
            }
        }, { threshold: 0.1, rootMargin: '0px 0px -8% 0px' });

        for (j = 0; j < targets.length; j++) {
            if (targets[j].getAttribute('data-reveal') === 'mask' && targets[j].parentElement !== null) {
                maskPairs.push({ element: targets[j], parent: targets[j].parentElement });
                maskObserver.observe(targets[j].parentElement);
            } else {
                observer.observe(targets[j]);
            }
        }
    }

    function updateParallax() {
        var viewportHeight = window.innerHeight;
        var element = null;
        var rect = null;
        var speed = 0;
        var offset = 0;
        var limit = 0;
        var shift = 0;
        var i = 0;

        for (i = 0; i < parallaxVisible.length; i++) {
            element = parallaxVisible[i];
            rect = element.parentElement.getBoundingClientRect();
            speed = parseFloat(element.getAttribute('data-parallax'));
            offset = (rect.top + rect.height / 2) - viewportHeight / 2;
            shift = offset * speed * -1;
            limit = rect.height * 0.06;

            if (shift > limit) {
                shift = limit;
            }

            if (shift < -limit) {
                shift = -limit;
            }

            element.style.setProperty('--py', shift.toFixed(1) + 'px');
        }
    }

    function setupParallax() {
        var targets = document.querySelectorAll('[data-parallax]');
        var observer = null;
        var i = 0;

        if (reduceMotion || targets.length === 0 || !('IntersectionObserver' in window)) {
            return;
        }

        observer = new IntersectionObserver(function (entries) {
            var index = 0;

            for (var k = 0; k < entries.length; k++) {
                index = parallaxVisible.indexOf(entries[k].target);

                if (entries[k].isIntersecting) {
                    if (index === -1) {
                        parallaxVisible.push(entries[k].target);
                    }
                } else if (index !== -1) {
                    parallaxVisible.splice(index, 1);
                }
            }

            updateParallax();
        }, { rootMargin: '15% 0px 15% 0px' });

        for (i = 0; i < targets.length; i++) {
            observer.observe(targets[i]);
        }
    }

    function setupScrollSpy() {
        var links = document.querySelectorAll('.site-nav a[href*="#"]:not(.site-nav__cta)');
        var sections = [];
        var inView = {};
        var observer = null;
        var section = null;
        var i = 0;

        if (links.length === 0 || !('IntersectionObserver' in window)) {
            return;
        }

        for (i = 0; i < links.length; i++) {
            if (links[i].pathname !== window.location.pathname) {
                continue;
            }

            section = document.getElementById(links[i].hash.slice(1));

            if (section !== null) {
                sections.push(section);
            }
        }

        if (sections.length === 0) {
            return;
        }

        function applyActive() {
            var activeId = '';
            var k = 0;

            for (k = 0; k < sections.length; k++) {
                if (inView[sections[k].id]) {
                    activeId = sections[k].id;
                }
            }

            for (k = 0; k < links.length; k++) {
                if (activeId !== '' && links[k].hash === '#' + activeId) {
                    links[k].classList.add('is-active');
                } else {
                    links[k].classList.remove('is-active');
                }
            }
        }

        observer = new IntersectionObserver(function (entries) {
            for (var n = 0; n < entries.length; n++) {
                inView[entries[n].target.id] = entries[n].isIntersecting;
            }

            applyActive();
        }, { rootMargin: '-42% 0px -52% 0px' });

        for (i = 0; i < sections.length; i++) {
            observer.observe(sections[i]);
        }
    }

    function setupMenu() {
        var header = document.getElementById('site-header');
        var toggle = document.getElementById('site-menu-toggle');
        var nav = document.getElementById('site-nav');

        if (header === null || toggle === null || nav === null) {
            return;
        }

        function isOpen() {
            return header.classList.contains('is-menu-open');
        }

        function setOpen(shouldOpen) {
            if (shouldOpen) {
                header.classList.add('is-menu-open');
                toggle.setAttribute('aria-expanded', 'true');
                toggle.setAttribute('aria-label', 'Zatvori meni');
            } else {
                header.classList.remove('is-menu-open');
                toggle.setAttribute('aria-expanded', 'false');
                toggle.setAttribute('aria-label', 'Otvori meni');
            }
        }

        toggle.addEventListener('click', function () {
            setOpen(!isOpen());
        });

        nav.addEventListener('click', function (event) {
            if (event.target.closest('a') !== null) {
                setOpen(false);
            }
        });

        document.addEventListener('click', function (event) {
            if (isOpen() && !header.contains(event.target)) {
                setOpen(false);
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && isOpen()) {
                setOpen(false);
                toggle.focus();
            }
        });

        window.addEventListener('resize', function () {
            if (window.innerWidth >= 760) {
                setOpen(false);
            }
        });
    }

    function setupScroll() {
        var header = document.getElementById('site-header');
        var isTicking = false;

        function update() {
            var scrollTop = window.pageYOffset || rootElement.scrollTop;
            var maxScroll = rootElement.scrollHeight - window.innerHeight;
            var ratio = 0;

            if (maxScroll > 0) {
                ratio = scrollTop / maxScroll;
            }

            if (ratio > 1) {
                ratio = 1;
            }

            rootElement.style.setProperty('--scroll', ratio.toFixed(4));

            if (header !== null) {
                if (scrollTop > 8) {
                    header.classList.add('is-scrolled');
                } else {
                    header.classList.remove('is-scrolled');
                }
            }

            updateParallax();
            isTicking = false;
        }

        function requestUpdate() {
            if (isTicking) {
                return;
            }

            isTicking = true;
            window.requestAnimationFrame(update);
        }

        window.addEventListener('scroll', requestUpdate, { passive: true });
        window.addEventListener('resize', requestUpdate);
        update();
    }

    function setupWorksCarousel() {
        var track = document.getElementById('works-track');
        var previousButton = document.getElementById('works-prev');
        var nextButton = document.getElementById('works-next');
        var counter = document.getElementById('works-counter');
        var progress = document.getElementById('works-progress');
        var items = [];
        var isUpdateScheduled = false;
        var drag = { isDown: false, moved: false, startX: 0, startScroll: 0 };

        if (track === null || previousButton === null || nextButton === null) {
            return;
        }

        items = track.querySelectorAll('.works__item');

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
            var index = getCurrentIndex();
            var ratio = 0;

            previousButton.disabled = track.scrollLeft <= 4;
            nextButton.disabled = track.scrollLeft >= maxScroll - 4;

            if (maxScroll > 0) {
                ratio = track.scrollLeft / maxScroll;

                if (track.scrollLeft >= maxScroll - 4) {
                    index = items.length - 1;
                }
            }

            if (index > items.length - 1) {
                index = items.length - 1;
            }

            if (counter !== null) {
                counter.textContent = pad(index + 1) + ' / ' + pad(items.length);
            }

            if (progress !== null) {
                progress.style.transform = 'scaleX(' + (0.12 + ratio * 0.88).toFixed(3) + ')';
            }
        }

        function endDrag() {
            if (!drag.isDown) {
                return;
            }

            drag.isDown = false;

            if (drag.moved) {
                track.classList.remove('is-dragging');
                goToIndex(getCurrentIndex());
            }
        }

        previousButton.addEventListener('click', function () {
            goToIndex(getCurrentIndex() - 1);
        });

        nextButton.addEventListener('click', function () {
            goToIndex(getCurrentIndex() + 1);
        });

        track.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowRight') {
                event.preventDefault();
                goToIndex(getCurrentIndex() + 1);
            }

            if (event.key === 'ArrowLeft') {
                event.preventDefault();
                goToIndex(getCurrentIndex() - 1);
            }
        });

        track.addEventListener('pointerdown', function (event) {
            if (event.pointerType !== 'mouse' || event.button !== 0) {
                return;
            }

            drag.isDown = true;
            drag.moved = false;
            drag.startX = event.clientX;
            drag.startScroll = track.scrollLeft;
        });

        window.addEventListener('pointermove', function (event) {
            var distance = 0;

            if (!drag.isDown) {
                return;
            }

            distance = event.clientX - drag.startX;

            if (!drag.moved && Math.abs(distance) > 4) {
                drag.moved = true;
                track.classList.add('is-dragging');
            }

            if (drag.moved) {
                track.scrollLeft = drag.startScroll - distance;
            }
        });

        window.addEventListener('pointerup', endDrag);
        window.addEventListener('pointercancel', endDrag);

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

        if (widget === null) {
            return;
        }

        if (csrfMeta !== null) {
            csrfToken = csrfMeta.getAttribute('content');
        }

        storeUrl = widget.getAttribute('data-store-url');
        stateUrl = widget.getAttribute('data-state-url');
        genericError = widget.getAttribute('data-error-message');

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

        function hideToast() {
            toast.classList.remove('is-open');
            toast.setAttribute('aria-hidden', 'true');

            if (toastTimer !== null) {
                window.clearTimeout(toastTimer);
                toastTimer = null;
            }
        }

        function showToast(serviceName, message) {
            toast.classList.remove('is-open');
            void toast.offsetWidth;

            toastName.textContent = serviceName;
            toast.classList.add('is-open');
            toast.setAttribute('aria-hidden', 'false');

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

        document.addEventListener('click', function (event) {
            var reserveButton = event.target.closest('[data-reserve]');
            var confirmButton = event.target.closest('[data-option-confirm]');
            var panel = null;
            var isPanelOpen = false;

            if (reserveButton !== null) {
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

                panel = document.getElementById(reserveButton.getAttribute('aria-controls'));
                isPanelOpen = panel.classList.contains('is-open');

                closeOtherPanels(panel);

                if (isPanelOpen) {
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
                return null;
            });
        });
    }

    setupStagger();
    setupReveal();
    setupParallax();
    setupScrollSpy();
    setupMenu();
    setupScroll();
    setupWorksCarousel();
    setupCart();
})();
