(function () {
    var booking = document.getElementById('booking');

    if (booking === null) {
        return;
    }

    var slotsUrl = booking.getAttribute('data-slots-url');
    var rangeFrom = booking.getAttribute('data-from');
    var rangeTo = booking.getAttribute('data-to');
    var loadError = booking.getAttribute('data-error');
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    var monthNames = ['januar', 'februar', 'mart', 'april', 'maj', 'jun', 'jul',
        'avgust', 'septembar', 'oktobar', 'novembar', 'decembar'];
    var dayNames = ['nedelja', 'ponedeljak', 'utorak', 'sreda', 'četvrtak', 'petak', 'subota'];

    var grid = document.getElementById('booking-grid');
    var monthLabel = document.getElementById('booking-month-label');
    var previousButton = document.getElementById('booking-prev');
    var nextButton = document.getElementById('booking-next');
    var statusBox = document.getElementById('booking-status');
    var timesBox = document.getElementById('booking-times');
    var timesTitle = document.getElementById('booking-times-title');
    var timesGroups = document.getElementById('booking-times-groups');
    var summarySlot = document.getElementById('summary-slot');

    var form = document.getElementById('booking-form');
    var submitButton = document.getElementById('booking-submit');
    var submitHint = document.getElementById('booking-submit-hint');
    var formError = document.getElementById('booking-form-error');
    var storeUrl = form.getAttribute('data-store-url');
    var tooManyText = form.getAttribute('data-too-many');
    var expiredText = form.getAttribute('data-expired');
    var genericText = form.getAttribute('data-generic');
    var submitLabel = submitButton.textContent.trim();
    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
    var csrfToken = '';
    var isSubmitting = false;

    if (csrfMeta !== null) {
        csrfToken = csrfMeta.getAttribute('content');
    }

    var today = parseDate(rangeFrom);
    var lastBookable = parseDate(rangeTo);

    var viewYear = today.year;
    var viewMonth = today.month;
    var monthCache = {};
    var blockMinutes = 0;
    var selectedDate = '';
    var selectedTime = '';
    var loadCounter = 0;

    function pad(number) {
        if (number < 10) {
            return '0' + number;
        }

        return String(number);
    }

    function parseDate(text) {
        var parts = text.split('-');

        return {
            year: parseInt(parts[0], 10),
            month: parseInt(parts[1], 10),
            day: parseInt(parts[2], 10)
        };
    }

    function makeDateKey(year, month, day) {
        return year + '-' + pad(month) + '-' + pad(day);
    }

    function makeMonthKey(year, month) {
        return year + '-' + pad(month);
    }

    function monthIndex(year, month) {
        return year * 12 + (month - 1);
    }

    function capitalize(text) {
        return text.charAt(0).toUpperCase() + text.slice(1);
    }

    function timeToMinutes(time) {
        var parts = time.split(':');

        return parseInt(parts[0], 10) * 60 + parseInt(parts[1], 10);
    }

    function minutesToTime(totalMinutes) {
        return pad(Math.floor(totalMinutes / 60)) + ':' + pad(totalMinutes % 60);
    }

    function describeDate(year, month, day) {
        var weekday = new Date(year, month - 1, day).getDay();

        return dayNames[weekday] + ', ' + day + '. ' + monthNames[month - 1];
    }

    function loadMonth(year, month, onDone) {
        var key = makeMonthKey(year, month);

        if (monthCache[key]) {
            onDone(true, '');
            return;
        }

        fetch(slotsUrl + '?month=' + key, {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        }).then(function (response) {
            return response.json().then(function (data) {
                return { ok: response.ok, status: response.status, data: data };
            });
        }).then(function (result) {
            var message = loadError;

            if (!result.ok) {
                if (result.status === 422 && result.data && result.data.message) {
                    message = result.data.message;
                }

                onDone(false, message);
                return;
            }

            monthCache[key] = result.data.days;
            blockMinutes = result.data.block_minutes;
            onDone(true, '');
        }).catch(function () {
            onDone(false, loadError);
        });
    }

    function updateNav() {
        var index = monthIndex(viewYear, viewMonth);

        previousButton.disabled = (index <= monthIndex(today.year, today.month));
        nextButton.disabled = (index >= monthIndex(lastBookable.year, lastBookable.month));
    }

    function renderGrid() {
        var days = monthCache[makeMonthKey(viewYear, viewMonth)];
        var firstWeekday = (new Date(viewYear, viewMonth - 1, 1).getDay() + 6) % 7;
        var daysInMonth = new Date(viewYear, viewMonth, 0).getDate();
        var freeDayCount = 0;
        var blank = null;
        var button = null;
        var dayKey = '';
        var times = null;
        var count = 0;
        var label = '';
        var i = 0;
        var day = 0;

        grid.innerHTML = '';

        for (i = 0; i < firstWeekday; i++) {
            blank = document.createElement('span');
            blank.className = 'booking__blank';
            grid.appendChild(blank);
        }

        for (day = 1; day <= daysInMonth; day++) {
            dayKey = makeDateKey(viewYear, viewMonth, day);
            times = days[dayKey];
            count = 0;

            if (times) {
                count = times.length;
            }

            button = document.createElement('button');
            button.type = 'button';
            button.className = 'booking__day';
            button.textContent = String(day);
            button.setAttribute('data-date', dayKey);

            label = describeDate(viewYear, viewMonth, day);

            if (count > 0) {
                freeDayCount++;
                label = label + ', slobodnih termina: ' + count;
            } else {
                button.disabled = true;
                label = label + ', nema slobodnih termina';
            }

            if (dayKey === rangeFrom) {
                button.classList.add('is-today');
            }

            button.setAttribute('aria-label', label);
            grid.appendChild(button);
        }

        markSelectedDay();

        return freeDayCount;
    }

    function markSelectedDay() {
        var dayButtons = grid.querySelectorAll('.booking__day');

        for (var i = 0; i < dayButtons.length; i++) {
            if (dayButtons[i].getAttribute('data-date') === selectedDate) {
                dayButtons[i].classList.add('is-selected');
                dayButtons[i].setAttribute('aria-pressed', 'true');
            } else {
                dayButtons[i].classList.remove('is-selected');
                dayButtons[i].setAttribute('aria-pressed', 'false');
            }
        }
    }

    function showMonth(year, month) {
        var myCounter = 0;

        viewYear = year;
        viewMonth = month;

        loadCounter++;
        myCounter = loadCounter;

        monthLabel.textContent = capitalize(monthNames[month - 1]) + ' ' + year;
        updateNav();

        grid.innerHTML = '';
        grid.setAttribute('aria-busy', 'true');
        statusBox.textContent = 'Učitavam termine...';
        timesBox.hidden = true;

        loadMonth(year, month, function (isSuccess, message) {
            var freeDayCount = 0;

            if (myCounter !== loadCounter) {
                return;
            }

            grid.removeAttribute('aria-busy');

            if (!isSuccess) {
                statusBox.textContent = message;
                return;
            }

            freeDayCount = renderGrid();

            if (freeDayCount === 0) {
                statusBox.textContent = 'U ovom mesecu nema slobodnih termina.';
            } else {
                statusBox.textContent = '';
            }

            renderTimes();
        });
    }

    function renderTimes() {
        var parts = null;
        var times = null;
        var groups = [
            { title: 'Prepodne', times: [] },
            { title: 'Popodne', times: [] },
            { title: 'Veče', times: [] }
        ];
        var groupBox = null;
        var groupTitle = null;
        var timeList = null;
        var timeButton = null;
        var hour = 0;
        var i = 0;
        var j = 0;

        timesGroups.innerHTML = '';

        if (selectedDate === '') {
            timesBox.hidden = true;
            return;
        }

        parts = parseDate(selectedDate);

        if (parts.year !== viewYear || parts.month !== viewMonth) {
            timesBox.hidden = true;
            return;
        }

        times = monthCache[makeMonthKey(viewYear, viewMonth)][selectedDate];

        if (!times || times.length === 0) {
            timesBox.hidden = true;
            return;
        }

        timesTitle.textContent = 'Slobodna vremena: ' + describeDate(parts.year, parts.month, parts.day);

        for (i = 0; i < times.length; i++) {
            hour = parseInt(times[i].split(':')[0], 10);

            if (hour < 12) {
                groups[0].times.push(times[i]);
            } else if (hour < 18) {
                groups[1].times.push(times[i]);
            } else {
                groups[2].times.push(times[i]);
            }
        }

        for (i = 0; i < groups.length; i++) {
            if (groups[i].times.length === 0) {
                continue;
            }

            groupBox = document.createElement('div');
            groupBox.className = 'booking__group';

            groupTitle = document.createElement('h4');
            groupTitle.className = 'booking__group-title';
            groupTitle.textContent = groups[i].title;
            groupBox.appendChild(groupTitle);

            timeList = document.createElement('div');
            timeList.className = 'booking__time-list';

            for (j = 0; j < groups[i].times.length; j++) {
                timeButton = document.createElement('button');
                timeButton.type = 'button';
                timeButton.className = 'booking__time';
                timeButton.textContent = groups[i].times[j];
                timeButton.setAttribute('data-time', groups[i].times[j]);
                timeButton.setAttribute('aria-label', groups[i].times[j]
                    + ' do ' + minutesToTime(timeToMinutes(groups[i].times[j]) + blockMinutes));
                timeList.appendChild(timeButton);
            }

            groupBox.appendChild(timeList);
            timesGroups.appendChild(groupBox);
        }

        timesBox.hidden = false;
        markSelectedTime();
    }

    function markSelectedTime() {
        var timeButtons = timesGroups.querySelectorAll('.booking__time');

        for (var i = 0; i < timeButtons.length; i++) {
            if (timeButtons[i].getAttribute('data-time') === selectedTime) {
                timeButtons[i].classList.add('is-selected');
                timeButtons[i].setAttribute('aria-pressed', 'true');
            } else {
                timeButtons[i].classList.remove('is-selected');
                timeButtons[i].setAttribute('aria-pressed', 'false');
            }
        }
    }

    function updateSubmitState() {
        var isReady = (selectedDate !== '' && selectedTime !== '');

        submitButton.disabled = (!isReady || isSubmitting);
        submitHint.hidden = isReady;
    }

    function updateSummary() {
        var parts = null;
        var endTime = '';

        if (selectedDate === '' || selectedTime === '') {
            summarySlot.textContent = 'Nije izabran';
            updateSubmitState();
            return;
        }

        parts = parseDate(selectedDate);
        endTime = minutesToTime(timeToMinutes(selectedTime) + blockMinutes);

        summarySlot.textContent = capitalize(describeDate(parts.year, parts.month, parts.day))
            + ', ' + selectedTime + ' - ' + endTime;

        updateSubmitState();
    }

    function selectDate(dateText) {
        var scrollBehavior = 'smooth';

        if (reduceMotion) {
            scrollBehavior = 'auto';
        }

        selectedDate = dateText;
        selectedTime = '';

        updateSummary();
        markSelectedDay();
        renderTimes();

        timesBox.scrollIntoView({ behavior: scrollBehavior, block: 'nearest' });
    }

    function selectTime(timeText) {
        selectedTime = timeText;

        updateSummary();
        markSelectedTime();
    }

    function clearFormErrors() {
        var errorBoxes = form.querySelectorAll('.field__error');
        var invalidFields = form.querySelectorAll('[aria-invalid="true"]');
        var i = 0;

        for (i = 0; i < errorBoxes.length; i++) {
            errorBoxes[i].textContent = '';
        }

        for (i = 0; i < invalidFields.length; i++) {
            invalidFields[i].removeAttribute('aria-invalid');
        }

        formError.textContent = '';
    }

    function showFieldErrors(errors) {
        var generalMessages = [];
        var firstInvalid = null;
        var key = '';
        var message = '';
        var box = null;
        var field = null;

        for (key in errors) {
            if (!Object.prototype.hasOwnProperty.call(errors, key)) {
                continue;
            }

            message = errors[key][0];
            box = form.querySelector('[data-error-for="' + key + '"]');

            if (box !== null) {
                box.textContent = message;
                field = form.querySelector('[name="' + key + '"]');

                if (field !== null) {
                    field.setAttribute('aria-invalid', 'true');

                    if (firstInvalid === null) {
                        firstInvalid = field;
                    }
                }
            } else {
                generalMessages.push(message);
            }
        }

        if (generalMessages.length > 0) {
            formError.textContent = generalMessages.join(' ');
        }

        if (firstInvalid !== null) {
            firstInvalid.focus();
        }
    }

    function resetTurnstile() {
        if (window.turnstile && typeof window.turnstile.reset === 'function') {
            window.turnstile.reset();
        }
    }

    function refreshAfterSlotError() {
        selectedDate = '';
        selectedTime = '';
        monthCache = {};

        updateSummary();
        showMonth(viewYear, viewMonth);
    }

    function handleSubmitFailure(status, data) {
        isSubmitting = false;
        submitButton.textContent = submitLabel;
        updateSubmitState();
        resetTurnstile();

        if (status === 422 && data.errors) {
            showFieldErrors(data.errors);

            if (data.errors.start_time || data.errors.date || data.errors.cart) {
                refreshAfterSlotError();
            }

            return;
        }

        if (status === 429) {
            formError.textContent = tooManyText;
            return;
        }

        if (status === 419) {
            formError.textContent = expiredText;
            return;
        }

        formError.textContent = genericText;
    }

    var channelInputs = form.querySelectorAll('[name="contact_method"]');
    var contactField = document.getElementById('contact-value-field');
    var contactInput = document.getElementById('booking-contact-value');
    var contactLabel = document.getElementById('contact-value-label');
    var contactHint = document.getElementById('contact-value-hint');

    function getSelectedChannel() {
        var i = 0;

        for (i = 0; i < channelInputs.length; i++) {
            if (channelInputs[i].checked) {
                return channelInputs[i].value;
            }
        }

        return '';
    }

    function applyChannel(channel) {
        var isInstagram = (channel === 'instagram');
        var wasInstagram = (contactInput.getAttribute('data-kind') === 'instagram');
        var hints = {
            whatsapp: 'Broj na kojem koristite WhatsApp.',
            viber: 'Broj na kojem koristite Viber.',
            sms: 'Broj na koji će vam se salon javiti SMS porukom.',
            instagram: 'Samo korisničko ime, bez linka.'
        };

        if (channel === '') {
            contactField.hidden = true;
            return;
        }

        if (contactInput.getAttribute('data-kind') !== null && isInstagram !== wasInstagram) {
            contactInput.value = '';
        }

        if (isInstagram) {
            contactInput.setAttribute('data-kind', 'instagram');
            contactInput.type = 'text';
            contactInput.setAttribute('inputmode', 'text');
            contactInput.setAttribute('autocomplete', 'off');
            contactInput.placeholder = '@vase_ime';
            contactLabel.textContent = 'Instagram korisničko ime';
        } else {
            contactInput.setAttribute('data-kind', 'phone');
            contactInput.type = 'tel';
            contactInput.setAttribute('inputmode', 'tel');
            contactInput.setAttribute('autocomplete', 'tel');
            contactInput.placeholder = '064 123 4567';
            contactLabel.textContent = 'Broj telefona';
        }

        contactHint.textContent = hints[channel];
        contactField.hidden = false;
    }

    for (var channelIndex = 0; channelIndex < channelInputs.length; channelIndex++) {
        channelInputs[channelIndex].addEventListener('change', function () {
            applyChannel(getSelectedChannel());
        });
    }

    applyChannel(getSelectedChannel());

    form.addEventListener('submit', function (event) {
        var tokenInput = null;
        var turnstileToken = '';
        var payload = {};

        event.preventDefault();

        if (isSubmitting || selectedDate === '' || selectedTime === '') {
            return;
        }

        clearFormErrors();

        tokenInput = form.querySelector('[name="cf-turnstile-response"]');

        if (tokenInput !== null) {
            turnstileToken = tokenInput.value;
        }

        payload = {
            date: selectedDate,
            start_time: selectedTime,
            name: form.querySelector('[name="name"]').value,
            contact_method: getSelectedChannel(),
            contact_value: contactInput.value,
            email: form.querySelector('[name="email"]').value,
            note: form.querySelector('[name="note"]').value,
            consent: form.querySelector('[name="consent"]').checked,
            website: form.querySelector('[name="website"]').value,
            'cf-turnstile-response': turnstileToken
        };

        isSubmitting = true;
        submitButton.disabled = true;
        submitButton.textContent = 'Šaljem...';

        fetch(storeUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify(payload)
        }).then(function (response) {
            return response.json().catch(function () {
                return {};
            }).then(function (data) {
                return { ok: response.ok, status: response.status, data: data };
            });
        }).then(function (result) {
            if (result.ok && result.data.redirect) {
                window.location.href = result.data.redirect;
                return;
            }

            handleSubmitFailure(result.status, result.data);
        }).catch(function () {
            handleSubmitFailure(0, {});
        });
    });

    grid.addEventListener('click', function (event) {
        var dayButton = event.target.closest('.booking__day');

        if (dayButton === null || dayButton.disabled) {
            return;
        }

        selectDate(dayButton.getAttribute('data-date'));
    });

    timesGroups.addEventListener('click', function (event) {
        var timeButton = event.target.closest('.booking__time');

        if (timeButton === null) {
            return;
        }

        selectTime(timeButton.getAttribute('data-time'));
    });

    previousButton.addEventListener('click', function () {
        var year = viewYear;
        var month = viewMonth - 1;

        if (month < 1) {
            month = 12;
            year = year - 1;
        }

        showMonth(year, month);
    });

    nextButton.addEventListener('click', function () {
        var year = viewYear;
        var month = viewMonth + 1;

        if (month > 12) {
            month = 1;
            year = year + 1;
        }

        showMonth(year, month);
    });

    updateSummary();
    showMonth(today.year, today.month);
})();(function () {
    var booking = document.getElementById('booking');

    if (booking === null) {
        return;
    }

    var slotsUrl = booking.getAttribute('data-slots-url');
    var rangeFrom = booking.getAttribute('data-from');
    var rangeTo = booking.getAttribute('data-to');
    var loadError = booking.getAttribute('data-error');
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    var monthNames = ['januar', 'februar', 'mart', 'april', 'maj', 'jun', 'jul',
        'avgust', 'septembar', 'oktobar', 'novembar', 'decembar'];
    var dayNames = ['nedelja', 'ponedeljak', 'utorak', 'sreda', 'četvrtak', 'petak', 'subota'];

    var grid = document.getElementById('booking-grid');
    var monthLabel = document.getElementById('booking-month-label');
    var previousButton = document.getElementById('booking-prev');
    var nextButton = document.getElementById('booking-next');
    var statusBox = document.getElementById('booking-status');
    var timesBox = document.getElementById('booking-times');
    var timesTitle = document.getElementById('booking-times-title');
    var timesGroups = document.getElementById('booking-times-groups');
    var summarySlot = document.getElementById('summary-slot');

    var form = document.getElementById('booking-form');
    var submitButton = document.getElementById('booking-submit');
    var submitHint = document.getElementById('booking-submit-hint');
    var formError = document.getElementById('booking-form-error');
    var storeUrl = form.getAttribute('data-store-url');
    var tooManyText = form.getAttribute('data-too-many');
    var expiredText = form.getAttribute('data-expired');
    var genericText = form.getAttribute('data-generic');
    var submitLabel = submitButton.textContent.trim();
    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
    var csrfToken = '';
    var isSubmitting = false;

    if (csrfMeta !== null) {
        csrfToken = csrfMeta.getAttribute('content');
    }

    var today = parseDate(rangeFrom);
    var lastBookable = parseDate(rangeTo);

    var viewYear = today.year;
    var viewMonth = today.month;
    var monthCache = {};
    var blockMinutes = 0;
    var selectedDate = '';
    var selectedTime = '';
    var loadCounter = 0;

    function pad(number) {
        if (number < 10) {
            return '0' + number;
        }

        return String(number);
    }

    function parseDate(text) {
        var parts = text.split('-');

        return {
            year: parseInt(parts[0], 10),
            month: parseInt(parts[1], 10),
            day: parseInt(parts[2], 10)
        };
    }

    function makeDateKey(year, month, day) {
        return year + '-' + pad(month) + '-' + pad(day);
    }

    function makeMonthKey(year, month) {
        return year + '-' + pad(month);
    }

    function monthIndex(year, month) {
        return year * 12 + (month - 1);
    }

    function capitalize(text) {
        return text.charAt(0).toUpperCase() + text.slice(1);
    }

    function timeToMinutes(time) {
        var parts = time.split(':');

        return parseInt(parts[0], 10) * 60 + parseInt(parts[1], 10);
    }

    function minutesToTime(totalMinutes) {
        return pad(Math.floor(totalMinutes / 60)) + ':' + pad(totalMinutes % 60);
    }

    function describeDate(year, month, day) {
        var weekday = new Date(year, month - 1, day).getDay();

        return dayNames[weekday] + ', ' + day + '. ' + monthNames[month - 1];
    }

    function loadMonth(year, month, onDone) {
        var key = makeMonthKey(year, month);

        if (monthCache[key]) {
            onDone(true, '');
            return;
        }

        fetch(slotsUrl + '?month=' + key, {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        }).then(function (response) {
            return response.json().then(function (data) {
                return { ok: response.ok, status: response.status, data: data };
            });
        }).then(function (result) {
            var message = loadError;

            if (!result.ok) {
                if (result.status === 422 && result.data && result.data.message) {
                    message = result.data.message;
                }

                onDone(false, message);
                return;
            }

            monthCache[key] = result.data.days;
            blockMinutes = result.data.block_minutes;
            onDone(true, '');
        }).catch(function () {
            onDone(false, loadError);
        });
    }

    function updateNav() {
        var index = monthIndex(viewYear, viewMonth);

        previousButton.disabled = (index <= monthIndex(today.year, today.month));
        nextButton.disabled = (index >= monthIndex(lastBookable.year, lastBookable.month));
    }

    function renderGrid() {
        var days = monthCache[makeMonthKey(viewYear, viewMonth)];
        var firstWeekday = (new Date(viewYear, viewMonth - 1, 1).getDay() + 6) % 7;
        var daysInMonth = new Date(viewYear, viewMonth, 0).getDate();
        var freeDayCount = 0;
        var blank = null;
        var button = null;
        var dayKey = '';
        var times = null;
        var count = 0;
        var label = '';
        var i = 0;
        var day = 0;

        grid.innerHTML = '';

        for (i = 0; i < firstWeekday; i++) {
            blank = document.createElement('span');
            blank.className = 'booking__blank';
            grid.appendChild(blank);
        }

        for (day = 1; day <= daysInMonth; day++) {
            dayKey = makeDateKey(viewYear, viewMonth, day);
            times = days[dayKey];
            count = 0;

            if (times) {
                count = times.length;
            }

            button = document.createElement('button');
            button.type = 'button';
            button.className = 'booking__day';
            button.textContent = String(day);
            button.setAttribute('data-date', dayKey);

            label = describeDate(viewYear, viewMonth, day);

            if (count > 0) {
                freeDayCount++;
                label = label + ', slobodnih termina: ' + count;
            } else {
                button.disabled = true;
                label = label + ', nema slobodnih termina';
            }

            if (dayKey === rangeFrom) {
                button.classList.add('is-today');
            }

            button.setAttribute('aria-label', label);
            grid.appendChild(button);
        }

        markSelectedDay();

        return freeDayCount;
    }

    function markSelectedDay() {
        var dayButtons = grid.querySelectorAll('.booking__day');

        for (var i = 0; i < dayButtons.length; i++) {
            if (dayButtons[i].getAttribute('data-date') === selectedDate) {
                dayButtons[i].classList.add('is-selected');
                dayButtons[i].setAttribute('aria-pressed', 'true');
            } else {
                dayButtons[i].classList.remove('is-selected');
                dayButtons[i].setAttribute('aria-pressed', 'false');
            }
        }
    }

    function showMonth(year, month) {
        var myCounter = 0;

        viewYear = year;
        viewMonth = month;

        loadCounter++;
        myCounter = loadCounter;

        monthLabel.textContent = capitalize(monthNames[month - 1]) + ' ' + year;
        updateNav();

        grid.innerHTML = '';
        grid.setAttribute('aria-busy', 'true');
        statusBox.textContent = 'Učitavam termine...';
        timesBox.hidden = true;

        loadMonth(year, month, function (isSuccess, message) {
            var freeDayCount = 0;

            if (myCounter !== loadCounter) {
                return;
            }

            grid.removeAttribute('aria-busy');

            if (!isSuccess) {
                statusBox.textContent = message;
                return;
            }

            freeDayCount = renderGrid();

            if (freeDayCount === 0) {
                statusBox.textContent = 'U ovom mesecu nema slobodnih termina.';
            } else {
                statusBox.textContent = '';
            }

            renderTimes();
        });
    }

    function renderTimes() {
        var parts = null;
        var times = null;
        var groups = [
            { title: 'Prepodne', times: [] },
            { title: 'Popodne', times: [] },
            { title: 'Veče', times: [] }
        ];
        var groupBox = null;
        var groupTitle = null;
        var timeList = null;
        var timeButton = null;
        var hour = 0;
        var i = 0;
        var j = 0;

        timesGroups.innerHTML = '';

        if (selectedDate === '') {
            timesBox.hidden = true;
            return;
        }

        parts = parseDate(selectedDate);

        if (parts.year !== viewYear || parts.month !== viewMonth) {
            timesBox.hidden = true;
            return;
        }

        times = monthCache[makeMonthKey(viewYear, viewMonth)][selectedDate];

        if (!times || times.length === 0) {
            timesBox.hidden = true;
            return;
        }

        timesTitle.textContent = 'Slobodna vremena: ' + describeDate(parts.year, parts.month, parts.day);

        for (i = 0; i < times.length; i++) {
            hour = parseInt(times[i].split(':')[0], 10);

            if (hour < 12) {
                groups[0].times.push(times[i]);
            } else if (hour < 18) {
                groups[1].times.push(times[i]);
            } else {
                groups[2].times.push(times[i]);
            }
        }

        for (i = 0; i < groups.length; i++) {
            if (groups[i].times.length === 0) {
                continue;
            }

            groupBox = document.createElement('div');
            groupBox.className = 'booking__group';

            groupTitle = document.createElement('h4');
            groupTitle.className = 'booking__group-title';
            groupTitle.textContent = groups[i].title;
            groupBox.appendChild(groupTitle);

            timeList = document.createElement('div');
            timeList.className = 'booking__time-list';

            for (j = 0; j < groups[i].times.length; j++) {
                timeButton = document.createElement('button');
                timeButton.type = 'button';
                timeButton.className = 'booking__time';
                timeButton.textContent = groups[i].times[j];
                timeButton.setAttribute('data-time', groups[i].times[j]);
                timeButton.setAttribute('aria-label', groups[i].times[j]
                    + ' do ' + minutesToTime(timeToMinutes(groups[i].times[j]) + blockMinutes));
                timeList.appendChild(timeButton);
            }

            groupBox.appendChild(timeList);
            timesGroups.appendChild(groupBox);
        }

        timesBox.hidden = false;
        markSelectedTime();
    }

    function markSelectedTime() {
        var timeButtons = timesGroups.querySelectorAll('.booking__time');

        for (var i = 0; i < timeButtons.length; i++) {
            if (timeButtons[i].getAttribute('data-time') === selectedTime) {
                timeButtons[i].classList.add('is-selected');
                timeButtons[i].setAttribute('aria-pressed', 'true');
            } else {
                timeButtons[i].classList.remove('is-selected');
                timeButtons[i].setAttribute('aria-pressed', 'false');
            }
        }
    }

    function updateSubmitState() {
        var isReady = (selectedDate !== '' && selectedTime !== '');

        submitButton.disabled = (!isReady || isSubmitting);
        submitHint.hidden = isReady;
    }

    function updateSummary() {
        var parts = null;
        var endTime = '';

        if (selectedDate === '' || selectedTime === '') {
            summarySlot.textContent = 'Nije izabran';
            updateSubmitState();
            return;
        }

        parts = parseDate(selectedDate);
        endTime = minutesToTime(timeToMinutes(selectedTime) + blockMinutes);

        summarySlot.textContent = capitalize(describeDate(parts.year, parts.month, parts.day))
            + ', ' + selectedTime + ' - ' + endTime;

        updateSubmitState();
    }

    function selectDate(dateText) {
        var scrollBehavior = 'smooth';

        if (reduceMotion) {
            scrollBehavior = 'auto';
        }

        selectedDate = dateText;
        selectedTime = '';

        updateSummary();
        markSelectedDay();
        renderTimes();

        timesBox.scrollIntoView({ behavior: scrollBehavior, block: 'nearest' });
    }

    function selectTime(timeText) {
        selectedTime = timeText;

        updateSummary();
        markSelectedTime();
    }

    function clearFormErrors() {
        var errorBoxes = form.querySelectorAll('.field__error');
        var invalidFields = form.querySelectorAll('[aria-invalid="true"]');
        var i = 0;

        for (i = 0; i < errorBoxes.length; i++) {
            errorBoxes[i].textContent = '';
        }

        for (i = 0; i < invalidFields.length; i++) {
            invalidFields[i].removeAttribute('aria-invalid');
        }

        formError.textContent = '';
    }

    function showFieldErrors(errors) {
        var generalMessages = [];
        var firstInvalid = null;
        var key = '';
        var message = '';
        var box = null;
        var field = null;

        for (key in errors) {
            if (!Object.prototype.hasOwnProperty.call(errors, key)) {
                continue;
            }

            message = errors[key][0];
            box = form.querySelector('[data-error-for="' + key + '"]');

            if (box !== null) {
                box.textContent = message;
                field = form.querySelector('[name="' + key + '"]');

                if (field !== null) {
                    field.setAttribute('aria-invalid', 'true');

                    if (firstInvalid === null) {
                        firstInvalid = field;
                    }
                }
            } else {
                generalMessages.push(message);
            }
        }

        if (generalMessages.length > 0) {
            formError.textContent = generalMessages.join(' ');
        }

        if (firstInvalid !== null) {
            firstInvalid.focus();
        }
    }

    function resetTurnstile() {
        if (window.turnstile && typeof window.turnstile.reset === 'function') {
            window.turnstile.reset();
        }
    }

    function refreshAfterSlotError() {
        selectedDate = '';
        selectedTime = '';
        monthCache = {};

        updateSummary();
        showMonth(viewYear, viewMonth);
    }

    function handleSubmitFailure(status, data) {
        isSubmitting = false;
        submitButton.textContent = submitLabel;
        updateSubmitState();
        resetTurnstile();

        if (status === 422 && data.errors) {
            showFieldErrors(data.errors);

            if (data.errors.start_time || data.errors.date || data.errors.cart) {
                refreshAfterSlotError();
            }

            return;
        }

        if (status === 429) {
            formError.textContent = tooManyText;
            return;
        }

        if (status === 419) {
            formError.textContent = expiredText;
            return;
        }

        formError.textContent = genericText;
    }

    var channelInputs = form.querySelectorAll('[name="contact_method"]');
    var contactField = document.getElementById('contact-value-field');
    var contactInput = document.getElementById('booking-contact-value');
    var contactLabel = document.getElementById('contact-value-label');
    var contactHint = document.getElementById('contact-value-hint');

    function getSelectedChannel() {
        var i = 0;

        for (i = 0; i < channelInputs.length; i++) {
            if (channelInputs[i].checked) {
                return channelInputs[i].value;
            }
        }

        return '';
    }

    function applyChannel(channel) {
        var isInstagram = (channel === 'instagram');
        var wasInstagram = (contactInput.getAttribute('data-kind') === 'instagram');
        var hints = {
            whatsapp: 'Broj na kojem koristite WhatsApp.',
            viber: 'Broj na kojem koristite Viber.',
            sms: 'Broj na koji će vam se salon javiti SMS porukom.',
            instagram: 'Samo korisničko ime, bez linka.'
        };

        if (channel === '') {
            contactField.hidden = true;
            return;
        }

        if (contactInput.getAttribute('data-kind') !== null && isInstagram !== wasInstagram) {
            contactInput.value = '';
        }

        if (isInstagram) {
            contactInput.setAttribute('data-kind', 'instagram');
            contactInput.type = 'text';
            contactInput.setAttribute('inputmode', 'text');
            contactInput.setAttribute('autocomplete', 'off');
            contactInput.placeholder = '@vase_ime';
            contactLabel.textContent = 'Instagram korisničko ime';
        } else {
            contactInput.setAttribute('data-kind', 'phone');
            contactInput.type = 'tel';
            contactInput.setAttribute('inputmode', 'tel');
            contactInput.setAttribute('autocomplete', 'tel');
            contactInput.placeholder = '064 123 4567';
            contactLabel.textContent = 'Broj telefona';
        }

        contactHint.textContent = hints[channel];
        contactField.hidden = false;
    }

    for (var channelIndex = 0; channelIndex < channelInputs.length; channelIndex++) {
        channelInputs[channelIndex].addEventListener('change', function () {
            applyChannel(getSelectedChannel());
        });
    }

    applyChannel(getSelectedChannel());

    form.addEventListener('submit', function (event) {
        var tokenInput = null;
        var turnstileToken = '';
        var payload = {};

        event.preventDefault();

        if (isSubmitting || selectedDate === '' || selectedTime === '') {
            return;
        }

        clearFormErrors();

        tokenInput = form.querySelector('[name="cf-turnstile-response"]');

        if (tokenInput !== null) {
            turnstileToken = tokenInput.value;
        }

        payload = {
            date: selectedDate,
            start_time: selectedTime,
            name: form.querySelector('[name="name"]').value,
            contact_method: getSelectedChannel(),
            contact_value: contactInput.value,
            email: form.querySelector('[name="email"]').value,
            note: form.querySelector('[name="note"]').value,
            consent: form.querySelector('[name="consent"]').checked,
            website: form.querySelector('[name="website"]').value,
            'cf-turnstile-response': turnstileToken
        };

        isSubmitting = true;
        submitButton.disabled = true;
        submitButton.textContent = 'Šaljem...';

        fetch(storeUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify(payload)
        }).then(function (response) {
            return response.json().catch(function () {
                return {};
            }).then(function (data) {
                return { ok: response.ok, status: response.status, data: data };
            });
        }).then(function (result) {
            if (result.ok && result.data.redirect) {
                window.location.href = result.data.redirect;
                return;
            }

            handleSubmitFailure(result.status, result.data);
        }).catch(function () {
            handleSubmitFailure(0, {});
        });
    });

    grid.addEventListener('click', function (event) {
        var dayButton = event.target.closest('.booking__day');

        if (dayButton === null || dayButton.disabled) {
            return;
        }

        selectDate(dayButton.getAttribute('data-date'));
    });

    timesGroups.addEventListener('click', function (event) {
        var timeButton = event.target.closest('.booking__time');

        if (timeButton === null) {
            return;
        }

        selectTime(timeButton.getAttribute('data-time'));
    });

    previousButton.addEventListener('click', function () {
        var year = viewYear;
        var month = viewMonth - 1;

        if (month < 1) {
            month = 12;
            year = year - 1;
        }

        showMonth(year, month);
    });

    nextButton.addEventListener('click', function () {
        var year = viewYear;
        var month = viewMonth + 1;

        if (month > 12) {
            month = 1;
            year = year + 1;
        }

        showMonth(year, month);
    });

    updateSummary();
    showMonth(today.year, today.month);
})();
