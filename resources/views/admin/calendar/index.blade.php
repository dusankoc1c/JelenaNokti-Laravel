@extends('layouts.admin-panel')

@section('title', 'Kalendar - Admin')

@section('content')
    @php
        // Opcije trajanja za novu rezervaciju: 30 min ... 8 h
        $slotMinutes = (int) config('salon.slot_minutes');
        $durationOptions = [];

        for ($count = 1; $count <= 16; $count++) {
            $totalMinutes = $count * $slotMinutes;
            $hours = intdiv($totalMinutes, 60);
            $minutes = $totalMinutes % 60;

            if ($hours > 0 && $minutes > 0) {
                $durationText = $hours . ' h ' . $minutes . ' min';
            } elseif ($hours > 0) {
                $durationText = $hours . ' h';
            } else {
                $durationText = $minutes . ' min';
            }

            $durationOptions[$count] = $durationText;
        }
    @endphp

    <div class="page-header page-header--with-action">
        <div>
            <h1 class="page-header__title">Kalendar</h1>
            <p class="page-header__subtitle" id="cal-hint">
                Klikni na termin da ga zatvoriš ili otvoriš. Na računaru možeš i da prevučeš mišem preko više termina.
            </p>
        </div>

        <div class="cal-nav">
            <a href="{{ route('admin.calendar', ['week' => $previousWeek]) }}"
               class="btn btn--small btn--ghost" aria-label="Prethodna nedelja">&lsaquo;</a>
            <a href="{{ route('admin.calendar') }}" class="btn btn--small btn--ghost">Danas</a>
            <a href="{{ route('admin.calendar', ['week' => $nextWeek]) }}"
               class="btn btn--small btn--ghost" aria-label="Sledeća nedelja">&rsaquo;</a>
        </div>
    </div>

    <div class="cal-toolbar">
        <div class="cal-toolbar__left">
            <span class="cal-week-label">{{ $weekLabel }}</span>

            <div class="cal-mode" role="group" aria-label="Način rada">
                <button type="button" class="cal-mode__btn is-active" data-mode="block" aria-pressed="true">
                    Zatvaranje termina
                </button>
                <button type="button" class="cal-mode__btn" data-mode="reserve" aria-pressed="false">
                    Nova rezervacija
                </button>
            </div>
        </div>

        <div class="cal-legend">
            <span class="cal-legend__item"><span class="cal-legend__box"></span>Slobodno</span>
            <span class="cal-legend__item"><span class="cal-legend__box cal-legend__box--blocked"></span>Zatvoren termin</span>
            <span class="cal-legend__item"><span class="cal-legend__box cal-legend__box--closed"></span>Zatvoren dan</span>
            <span class="cal-legend__item"><span class="cal-legend__box cal-legend__box--pending"></span>Čeka potvrdu</span>
            <span class="cal-legend__item"><span class="cal-legend__box cal-legend__box--reserved"></span>Potvrđeno</span>
        </div>
    </div>

    <div class="cal-message" id="cal-message" role="alert" hidden></div>

    <div class="cal" id="calendar"
         data-slots-url="{{ route('admin.calendar.slots') }}"
         data-day-url="{{ route('admin.calendar.day') }}"
         data-store-url="{{ route('admin.reservations.store') }}"
         data-approve-url="{{ route('admin.reservations.approve', ['reservation' => '__ID__']) }}"
         data-reject-url="{{ route('admin.reservations.reject', ['reservation' => '__ID__']) }}"
         data-cancel-url="{{ route('admin.reservations.cancel', ['reservation' => '__ID__']) }}"
         data-calendar-url="{{ route('admin.calendar') }}"
         data-week="{{ $weekStartDate }}"
         data-open="{{ $openReservationId }}"
         data-csrf="{{ csrf_token() }}"
         data-slot-minutes="{{ $slotMinutes }}"
         data-error="{{ __('messages.calendar_generic_error') }}"
         data-hint-block="Klikni na termin da ga zatvoriš ili otvoriš. Na računaru možeš i da prevučeš mišem preko više termina."
         data-hint-reserve="Klikni na slobodan termin (ili prevuci preko više njih) da upišeš rezervaciju. Klik na postojeću rezervaciju otvara detalje, odobravanje i otkazivanje.">

        <div class="cal__grid">

            {{-- Zaglavlje: ugao + 7 dana --}}
            <div class="cal__corner" style="grid-column: 1; grid-row: 1"></div>

            @foreach ($days as $dayIndex => $day)
                @php
                    $columnNumber = $dayIndex + 2;
                    $headClass = 'cal__day';
                    $closedValue = '0';
                    $toggleText = 'Zatvori dan';

                    if ($day['is_today']) {
                        $headClass .= ' is-today';
                    }

                    if ($day['is_past']) {
                        $headClass .= ' is-past';
                    }

                    if ($day['is_closed']) {
                        $headClass .= ' is-closed';
                        $closedValue = '1';
                        $toggleText = 'Otvori dan';
                    }
                @endphp

                <div class="{{ $headClass }}" style="grid-column: {{ $columnNumber }}; grid-row: 1">
                    <span class="cal__weekday">{{ $day['weekday_label'] }}</span>
                    <span class="cal__date">{{ $day['date_label'] }}</span>

                    @if ($day['is_closed'])
                        <span class="cal__badge">Zatvoreno</span>
                    @endif

                    @if (!$day['is_past'])
                        <button type="button" class="cal__day-toggle" data-day-toggle
                                data-date="{{ $day['date'] }}" data-closed="{{ $closedValue }}">
                            {{ $toggleText }}
                        </button>
                    @endif
                </div>
            @endforeach

            {{-- Redovi sa terminima (svaka celija ima tacno mesto u mrezi) --}}
            @foreach ($slotTimes as $timeIndex => $time)
                @php
                    $rowNumber = $timeIndex + 2;
                    $isHour = (substr($time, 3, 2) == '00');
                    $timeClass = 'cal__time';

                    if ($isHour) {
                        $timeClass .= ' is-hour';
                    }
                @endphp

                <div class="{{ $timeClass }}" style="grid-column: 1; grid-row: {{ $rowNumber }}">{{ $time }}</div>

                @foreach ($days as $dayIndex => $day)
                    @php
                        $columnNumber = $dayIndex + 2;
                        $slotClass = 'cal-slot';
                        $isBlocked = isset($day['blocked'][$time]);
                        $isDisabled = false;
                        $pressed = 'false';
                        $stateText = 'slobodno';

                        if ($isHour) {
                            $slotClass .= ' is-hour';
                        }

                        if ($isBlocked) {
                            $slotClass .= ' is-blocked';
                            $pressed = 'true';
                            $stateText = 'zatvoreno';
                        }

                        if ($day['is_closed']) {
                            $slotClass .= ' is-day-closed';
                            $isDisabled = true;
                        }

                        if ($day['is_past']) {
                            $slotClass .= ' is-past';
                            $isDisabled = true;
                        }

                        $label = $day['weekday_label'] . ' ' . $day['date_label'] . ', ' . $time;
                    @endphp

                    <button type="button" class="{{ $slotClass }}" data-slot
                            data-date="{{ $day['date'] }}" data-time="{{ $time }}"
                            data-label="{{ $label }}"
                            style="grid-column: {{ $columnNumber }}; grid-row: {{ $rowNumber }}"
                            aria-pressed="{{ $pressed }}" aria-label="{{ $label }}, {{ $stateText }}"
                            @if ($isDisabled) disabled @endif></button>
                @endforeach
            @endforeach

            {{-- Rezervacije: blokovi preko vise redova. Idu posle termina da budu iznad njih. --}}
            @foreach ($days as $dayIndex => $day)
                @php $columnNumber = $dayIndex + 2; @endphp

                @foreach ($day['reservations'] as $reservation)
                    <button type="button" class="cal-reservation is-{{ $reservation['status'] }}"
                            data-reservation="{{ json_encode($reservation['payload']) }}"
                            style="grid-column: {{ $columnNumber }}; grid-row: {{ $reservation['row'] }} / span {{ $reservation['slot_count'] }}"
                            aria-label="{{ $reservation['name'] }}, {{ $reservation['start_time'] }} do {{ $reservation['end_time'] }}">
                        <span class="cal-reservation__head">
                            <span class="cal-reservation__name">{{ $reservation['name'] }}</span>
                            <span class="cal-reservation__time">{{ $reservation['start_time'] }}-{{ $reservation['end_time'] }}</span>
                        </span>
                        <span class="cal-reservation__title">{{ $reservation['title'] }}</span>
                    </button>
                @endforeach
            @endforeach
        </div>
    </div>

    {{-- ===== Prozor: nova rezervacija ===== --}}
    <div class="cal-modal" id="reservation-modal" hidden>
        <div class="cal-modal__backdrop" data-modal-close></div>

        <div class="cal-modal__panel" role="dialog" aria-modal="true" aria-labelledby="reservation-modal-title">
            <h2 class="cal-modal__title" id="reservation-modal-title">Nova rezervacija</h2>
            <p class="cal-modal__when" id="reservation-when"></p>

            <form id="reservation-form" novalidate>
                <div class="form-group">
                    <label for="reservation-name">Ime i prezime</label>
                    <input type="text" id="reservation-name" maxlength="100" autocomplete="off">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="reservation-phone">Telefon (nije obavezan)</label>
                        <input type="text" id="reservation-phone" inputmode="tel" maxlength="40" autocomplete="off">
                    </div>

                    <div class="form-group">
                        <label for="reservation-duration">Trajanje</label>
                        <select id="reservation-duration">
                            @foreach ($durationOptions as $count => $durationText)
                                <option value="{{ $count }}">{{ $durationText }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="reservation-title">Usluga (nije obavezno)</label>
                    <input type="text" id="reservation-title" maxlength="150" placeholder="npr. Gel lak + dizajn" autocomplete="off">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="reservation-price">Cena u RSD (nije obavezna)</label>
                        <input type="number" id="reservation-price" min="0" step="1">
                    </div>

                    <div class="form-group">
                        <label for="reservation-email">Email (nije obavezan)</label>
                        <input type="text" id="reservation-email" inputmode="email" maxlength="150" autocomplete="off">
                    </div>
                </div>

                <div class="form-group">
                    <label for="reservation-note">Napomena (nije obavezna)</label>
                    <textarea id="reservation-note" rows="2" maxlength="1000"></textarea>
                </div>

                <p class="error-message" id="reservation-error" role="alert"></p>

                <div class="form-actions">
                    <button type="submit" class="btn btn--primary" id="reservation-submit">Sačuvaj</button>
                    <button type="button" class="btn btn--ghost" data-modal-close>Zatvori</button>
                </div>
            </form>
        </div>
    </div>

    {{-- ===== Prozor: detalji rezervacije, odobravanje, uklanjanje i otkazivanje ===== --}}
    <div class="cal-modal" id="detail-modal" hidden>
        <div class="cal-modal__backdrop" data-modal-close></div>

        <div class="cal-modal__panel" role="dialog" aria-modal="true" aria-labelledby="detail-name">
            <div class="cal-detail__head">
                <h2 class="cal-modal__title" id="detail-name"></h2>
                <span class="badge" id="detail-status"></span>
            </div>
            <p class="cal-modal__when" id="detail-when"></p>

            <dl class="cal-detail">
                <div data-row="title"><dt>Usluge</dt><dd></dd></div>
                <div data-row="contact"><dt>Kontakt</dt><dd></dd></div>
                <div data-row="phone"><dt>Telefon</dt><dd></dd></div>
                <div data-row="email"><dt>Email</dt><dd></dd></div>
                <div data-row="price"><dt>Cena</dt><dd></dd></div>
                <div data-row="note"><dt>Napomena</dt><dd></dd></div>
                <div data-row="source"><dt>Način upisa</dt><dd></dd></div>
            </dl>

            {{-- Samo za zahteve sa uslugom "Na upit": admin upisuje cenu pre odobravanja --}}
            <div class="cal-approve" id="approve-area" hidden>
                <div class="form-group">
                    <label for="approve-price">Konačna cena u RSD (nije obavezna)</label>
                    <input type="number" id="approve-price" min="0" step="1" inputmode="numeric">
                    <p class="form-hint">Cena nije određena unapred. Ako ostaviš prazno, ostaje „Na upit".</p>
                </div>
            </div>

            {{-- Odbijanje zahteva: poruka klijentu i izbor da li ide mejl --}}
            <div class="cal-cancel" id="remove-area" hidden>
                <div id="remove-message">
                    <label for="remove-reason">Poruka klijentu (nije obavezna)</label>
                    <textarea id="remove-reason" rows="2" maxlength="500"
                              placeholder="npr. Taj dan je popunjen, slobodno je u petak posle 16h."></textarea>
                    <label class="notify-check">
                        <input type="checkbox" id="remove-notify" checked>
                        <span>Pošalji klijentu mejl da termin nije potvrđen</span>
                    </label>
                </div>
                <p class="cal-confirm-text" id="remove-text"></p>
            </div>

            {{-- Otkazivanje: poruka klijentu (ili beleska, ako klijent nema email) --}}
            <div class="cal-cancel" id="cancel-area" hidden>
                <label for="cancel-reason" id="cancel-reason-label">Poruka klijentu (nije obavezna)</label>
                <textarea id="cancel-reason" rows="2" maxlength="500"></textarea>
                <label class="notify-check" id="cancel-notify-row">
                    <input type="checkbox" id="cancel-notify" checked>
                    <span>Pošalji klijentu mejl o otkazivanju</span>
                </label>
                <p class="cal-confirm-text" id="cancel-text"></p>
            </div>

            <p class="error-message" id="detail-error" role="alert"></p>

            <div class="form-actions">
                {{-- Zahtev na cekanju: Odobri ili Ukloni --}}
                <button type="button" class="btn btn--approve" id="approve-button" hidden>Odobri</button>
                <button type="button" class="btn btn--danger" id="remove-start" hidden>Ukloni zahtev</button>
                <button type="button" class="btn btn--danger-solid" id="remove-confirm" hidden>Potvrdi uklanjanje</button>

                {{-- Potvrdjen termin: samo otkazivanje --}}
                <button type="button" class="btn btn--danger" id="cancel-start" hidden>Otkaži termin</button>
                <button type="button" class="btn btn--danger-solid" id="cancel-confirm" hidden>Potvrdi otkazivanje</button>

                <button type="button" class="btn btn--ghost" data-modal-close>Zatvori</button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var calendar = document.getElementById('calendar');

            if (calendar === null) {
                return;
            }

            var slotsUrl = calendar.getAttribute('data-slots-url');
            var dayUrl = calendar.getAttribute('data-day-url');
            var storeUrl = calendar.getAttribute('data-store-url');
            var approveUrlTemplate = calendar.getAttribute('data-approve-url');
            var rejectUrlTemplate = calendar.getAttribute('data-reject-url');
            var cancelUrlTemplate = calendar.getAttribute('data-cancel-url');
            var calendarUrl = calendar.getAttribute('data-calendar-url');
            var weekStart = calendar.getAttribute('data-week');
            var openReservationId = calendar.getAttribute('data-open');
            var csrfToken = calendar.getAttribute('data-csrf');
            var slotMinutes = parseInt(calendar.getAttribute('data-slot-minutes'), 10);
            var errorText = calendar.getAttribute('data-error');
            var hintBlock = calendar.getAttribute('data-hint-block');
            var hintReserve = calendar.getAttribute('data-hint-reserve');

            var hintBox = document.getElementById('cal-hint');
            var messageBox = document.getElementById('cal-message');
            var messageTimer = null;

            var mode = 'block';          // 'block' = zatvaranje termina, 'reserve' = nova rezervacija
            var startCell = null;        // celija na kojoj je pritisnut mis ili prst
            var currentCell = null;      // celija iznad koje je mis trenutno
            var isDragging = false;      // true cim se mis prevuce na drugu celiju
            var targetBlocked = false;   // u koje stanje ide izbor (suprotno od pocetne celije)

            // Prozor za novu rezervaciju
            var reservationModal = document.getElementById('reservation-modal');
            var reservationForm = document.getElementById('reservation-form');
            var reservationWhen = document.getElementById('reservation-when');
            var reservationError = document.getElementById('reservation-error');
            var reservationSubmit = document.getElementById('reservation-submit');
            var durationSelect = document.getElementById('reservation-duration');
            var nameInput = document.getElementById('reservation-name');
            var pendingReservation = { date: '', startTime: '', dayLabel: '' };

            // Prozor sa detaljima
            var detailModal = document.getElementById('detail-modal');
            var detailError = document.getElementById('detail-error');
            var approveArea = document.getElementById('approve-area');
            var approvePrice = document.getElementById('approve-price');
            var approveButton = document.getElementById('approve-button');
            var removeArea = document.getElementById('remove-area');
            var removeMessage = document.getElementById('remove-message');
            var removeReason = document.getElementById('remove-reason');
            var removeNotify = document.getElementById('remove-notify');
            var removeText = document.getElementById('remove-text');
            var cancelReasonLabel = document.getElementById('cancel-reason-label');
            var cancelNotifyRow = document.getElementById('cancel-notify-row');
            var cancelNotify = document.getElementById('cancel-notify');
            var cancelText = document.getElementById('cancel-text');
            var currentCanNotify = false;
            var removeStart = document.getElementById('remove-start');
            var removeConfirm = document.getElementById('remove-confirm');
            var cancelArea = document.getElementById('cancel-area');
            var cancelReason = document.getElementById('cancel-reason');
            var cancelStart = document.getElementById('cancel-start');
            var cancelConfirm = document.getElementById('cancel-confirm');
            var currentReservationId = null;
            var currentNeedsPrice = false;

            var lastFocusedElement = null;

            // ----- Poruke -----
            function showMessage(text) {
                messageBox.textContent = text;
                messageBox.hidden = false;

                if (messageTimer !== null) {
                    window.clearTimeout(messageTimer);
                }

                messageTimer = window.setTimeout(function () {
                    messageBox.hidden = true;
                }, 7000);
            }

            // Uzima prvu poruku o gresci koju je server poslao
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

                return errorText;
            }

            // ----- Slanje na server: onDone(uspeh, podaci) -----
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
                    // Istekla prijava (401) ili istekao CSRF token (419): ponovno ucitavanje
                    // vodi na prijavu, odnosno donosi nov token
                    if (response.status === 401 || response.status === 419) {
                        window.location.reload();
                        return;
                    }

                    return response.json().catch(function () {
                        return {};
                    }).then(function (data) {
                        onDone(response.ok, data);
                    });
                }).catch(function () {
                    onDone(false, {});
                });
            }

            // ----- Vreme -----
            function timeToMinutes(time) {
                var parts = time.split(':');

                return parseInt(parts[0], 10) * 60 + parseInt(parts[1], 10);
            }

            function minutesToTime(totalMinutes) {
                var hours = Math.floor(totalMinutes / 60);
                var minutes = totalMinutes % 60;
                var hoursText = String(hours);
                var minutesText = String(minutes);

                if (hours < 10) {
                    hoursText = '0' + hoursText;
                }

                if (minutes < 10) {
                    minutesText = '0' + minutesText;
                }

                return hoursText + ':' + minutesText;
            }

            // ----- Celije kalendara -----
            function isBlocked(cell) {
                return cell.classList.contains('is-blocked');
            }

            function setBlocked(cell, blocked) {
                var stateText = 'slobodno';

                if (blocked) {
                    cell.classList.add('is-blocked');
                    cell.setAttribute('aria-pressed', 'true');
                    stateText = 'zatvoreno';
                } else {
                    cell.classList.remove('is-blocked');
                    cell.setAttribute('aria-pressed', 'false');
                }

                cell.setAttribute('aria-label', cell.getAttribute('data-label') + ', ' + stateText);
            }

            // Sve celije izmedju dve celije u istoj koloni (istom danu)
            function getRange(firstCell, lastCell) {
                var date = firstCell.getAttribute('data-date');
                var columnCells = calendar.querySelectorAll('[data-slot][data-date="' + date + '"]');
                var firstIndex = -1;
                var lastIndex = -1;
                var swap = 0;
                var range = [];
                var i = 0;

                for (i = 0; i < columnCells.length; i++) {
                    if (columnCells[i] === firstCell) {
                        firstIndex = i;
                    }

                    if (columnCells[i] === lastCell) {
                        lastIndex = i;
                    }
                }

                if (firstIndex === -1 || lastIndex === -1) {
                    return [firstCell];
                }

                if (firstIndex > lastIndex) {
                    swap = firstIndex;
                    firstIndex = lastIndex;
                    lastIndex = swap;
                }

                for (i = firstIndex; i <= lastIndex; i++) {
                    range.push(columnCells[i]);
                }

                return range;
            }

            function clearSelecting() {
                var selected = calendar.querySelectorAll('.is-selecting');

                for (var i = 0; i < selected.length; i++) {
                    selected[i].classList.remove('is-selecting');
                }
            }

            function showSelecting(cells) {
                clearSelecting();

                for (var i = 0; i < cells.length; i++) {
                    cells[i].classList.add('is-selecting');
                }
            }

            // Zatvaranje/otvaranje termina: izgled se menja odmah, a ako server odbije, vraca se staro stanje
            function applyRange(cells, blocked) {
                var previousStates = [];
                var i = 0;

                for (i = 0; i < cells.length; i++) {
                    previousStates.push(isBlocked(cells[i]));
                    setBlocked(cells[i], blocked);
                }

                sendJson(slotsUrl, {
                    date: cells[0].getAttribute('data-date'),
                    from: cells[0].getAttribute('data-time'),
                    to: cells[cells.length - 1].getAttribute('data-time'),
                    blocked: blocked
                }, function (isSuccess, data) {
                    if (isSuccess) {
                        return;
                    }

                    for (var j = 0; j < cells.length; j++) {
                        setBlocked(cells[j], previousStates[j]);
                    }

                    showMessage(extractError(data));
                });
            }

            function resetDrag() {
                clearSelecting();
                startCell = null;
                currentCell = null;
                isDragging = false;
            }

            // ----- Prozori (modali) -----
            function openModal(modal, focusTarget) {
                lastFocusedElement = document.activeElement;
                modal.hidden = false;
                document.body.classList.add('modal-open');

                if (focusTarget) {
                    focusTarget.focus();
                }
            }

            function closeModal(modal) {
                modal.hidden = true;

                if (reservationModal.hidden && detailModal.hidden) {
                    document.body.classList.remove('modal-open');
                }

                if (lastFocusedElement && document.body.contains(lastFocusedElement)) {
                    lastFocusedElement.focus();
                }
            }

            // ----- Nova rezervacija -----
            function updateReservationWhen() {
                var count = parseInt(durationSelect.value, 10);
                var endTime = minutesToTime(timeToMinutes(pendingReservation.startTime) + count * slotMinutes);

                reservationWhen.textContent = pendingReservation.dayLabel + ', '
                    + pendingReservation.startTime + ' - ' + endTime;
            }

            function openReservationModal(cells) {
                var first = cells[0];
                var count = cells.length;

                if (count > durationSelect.options.length) {
                    count = durationSelect.options.length;
                }

                pendingReservation.date = first.getAttribute('data-date');
                pendingReservation.startTime = first.getAttribute('data-time');
                pendingReservation.dayLabel = first.getAttribute('data-label').split(', ')[0];

                reservationForm.reset();
                durationSelect.value = String(count);
                reservationError.textContent = '';
                updateReservationWhen();

                openModal(reservationModal, nameInput);
            }

            durationSelect.addEventListener('change', updateReservationWhen);

            reservationForm.addEventListener('submit', function (event) {
                var name = nameInput.value.trim();

                event.preventDefault();
                reservationError.textContent = '';

                if (name === '') {
                    reservationError.textContent = 'Ime je obavezno.';
                    nameInput.focus();
                    return;
                }

                reservationSubmit.disabled = true;

                sendJson(storeUrl, {
                    name: name,
                    phone: document.getElementById('reservation-phone').value,
                    email: document.getElementById('reservation-email').value,
                    title: document.getElementById('reservation-title').value,
                    price: document.getElementById('reservation-price').value,
                    note: document.getElementById('reservation-note').value,
                    date: pendingReservation.date,
                    start_time: pendingReservation.startTime,
                    slot_count: parseInt(durationSelect.value, 10)
                }, function (isSuccess, data) {
                    reservationSubmit.disabled = false;

                    if (isSuccess) {
                        window.location.reload();
                        return;
                    }

                    reservationError.textContent = extractError(data);
                });
            });

            // ----- Detalji, odobravanje, uklanjanje i otkazivanje -----
            function setDetailRow(rowName, value) {
                var row = detailModal.querySelector('[data-row="' + rowName + '"]');

                if (value === null || value === undefined || value === '') {
                    row.hidden = true;
                    return;
                }

                row.hidden = false;
                row.querySelector('dd').textContent = value;
            }

            function openDetailModal(reservation) {
                var statusBadge = document.getElementById('detail-status');
                var servicesText = reservation.items_text;
                var phoneToShow = reservation.phone;
                var isPending = (reservation.status === 'pending');

                currentReservationId = reservation.id;
                currentNeedsPrice = (isPending && reservation.needs_price === true);
                currentCanNotify = (reservation.can_notify === true);

                document.getElementById('detail-name').textContent = reservation.name;
                document.getElementById('detail-when').textContent = reservation.when;

                statusBadge.textContent = reservation.status_label;

                if (isPending) {
                    statusBadge.className = 'badge badge--pending';
                } else {
                    statusBadge.className = 'badge badge--active';
                }

                // Usluge sa opcijama i cenama; ako ih nema (rucno upisan termin), prikazuje se naslov
                if (!servicesText) {
                    servicesText = reservation.title;
                }

                // Ako je izabran kanal, broj je vec u redu "Kontakt", pa se ne prikazuje dvaput
                if (reservation.contact_label) {
                    phoneToShow = '';
                }

                setDetailRow('title', servicesText);
                setDetailRow('contact', reservation.contact_label);
                setDetailRow('phone', phoneToShow);
                setDetailRow('email', reservation.email);
                setDetailRow('price', reservation.price_label);
                setDetailRow('note', reservation.note);
                setDetailRow('source', reservation.source_label);

                // Pocetno stanje dugmadi
                approveArea.hidden = !currentNeedsPrice;
                approvePrice.value = '';
                approveButton.hidden = !isPending;
                approveButton.disabled = false;
                removeStart.hidden = !isPending;
                removeConfirm.hidden = true;
                removeConfirm.disabled = false;
                removeArea.hidden = true;
                removeReason.value = '';
                removeNotify.checked = true;
                removeMessage.hidden = !currentCanNotify;
                removeText.textContent = currentCanNotify
                    ? 'Termin postaje ponovo slobodan.'
                    : 'Zahtev će biti uklonjen, a termin ponovo slobodan. Termin je prošao, pa klijent ne dobija mejl.';

                cancelStart.hidden = isPending;
                cancelConfirm.hidden = true;
                cancelConfirm.disabled = false;
                cancelArea.hidden = true;
                cancelReason.value = '';
                cancelNotify.checked = true;
                cancelNotifyRow.hidden = !currentCanNotify;
                cancelReasonLabel.textContent = currentCanNotify
                    ? 'Poruka klijentu (nije obavezna)'
                    : 'Razlog otkazivanja (samo za tebe, nije obavezan)';
                cancelReason.placeholder = currentCanNotify ? 'npr. Razbolela sam se, javiću se za novi termin.' : '';
                cancelText.textContent = currentCanNotify
                    ? 'Termin postaje slobodan.'
                    : 'Termin postaje slobodan. Klijent nema email, pa mu se javi sama.';

                detailError.textContent = '';

                openModal(detailModal, null);
            }

            // Odobravanje zahteva
            approveButton.addEventListener('click', function () {
                var url = approveUrlTemplate.replace('__ID__', currentReservationId);
                var price = approvePrice.value;

                detailError.textContent = '';

                approveButton.disabled = true;

                sendJson(url, { price: price }, function (isSuccess, data) {
                    if (isSuccess) {
                        warnIfMailFailed(data);
                        window.location.reload();
                        return;
                    }

                    approveButton.disabled = false;
                    detailError.textContent = extractError(data);
                });
            });

            // Stranica se posle akcije osvezava, pa se neuspelo slanje mejla javlja pre toga
            function warnIfMailFailed(data) {
                if (data && data.mail_sent === false && data.message) {
                    window.alert(data.message);
                }
            }

            // Uklanjanje zahteva (u dva koraka, da se ne ukloni greskom)
            removeStart.addEventListener('click', function () {
                removeArea.hidden = false;
                removeStart.hidden = true;
                removeConfirm.hidden = false;
                approveButton.hidden = true;
                approveArea.hidden = true;
            });

            removeConfirm.addEventListener('click', function () {
                var url = rejectUrlTemplate.replace('__ID__', currentReservationId);

                detailError.textContent = '';
                removeConfirm.disabled = true;

                sendJson(url, {
                    reason: removeReason.value.trim() === '' ? null : removeReason.value.trim(),
                    notify: currentCanNotify && removeNotify.checked
                }, function (isSuccess, data) {
                    if (isSuccess) {
                        warnIfMailFailed(data);
                        window.location.reload();
                        return;
                    }

                    removeConfirm.disabled = false;
                    detailError.textContent = extractError(data);
                });
            });

            // Otkazivanje potvrdjenog termina
            cancelStart.addEventListener('click', function () {
                cancelArea.hidden = false;
                cancelStart.hidden = true;
                cancelConfirm.hidden = false;
                cancelReason.focus();
            });

            cancelConfirm.addEventListener('click', function () {
                var url = cancelUrlTemplate.replace('__ID__', currentReservationId);

                detailError.textContent = '';
                cancelConfirm.disabled = true;

                sendJson(url, {
                    reason: cancelReason.value.trim() === '' ? null : cancelReason.value.trim(),
                    notify: currentCanNotify && cancelNotify.checked
                }, function (isSuccess, data) {
                    if (isSuccess) {
                        warnIfMailFailed(data);
                        window.location.reload();
                        return;
                    }

                    cancelConfirm.disabled = false;
                    detailError.textContent = extractError(data);
                });
            });

            var modeButtons = document.querySelectorAll('[data-mode]');

            function setMode(newMode) {
                mode = newMode;

                for (var i = 0; i < modeButtons.length; i++) {
                    if (modeButtons[i].getAttribute('data-mode') === mode) {
                        modeButtons[i].classList.add('is-active');
                        modeButtons[i].setAttribute('aria-pressed', 'true');
                    } else {
                        modeButtons[i].classList.remove('is-active');
                        modeButtons[i].setAttribute('aria-pressed', 'false');
                    }
                }

                if (mode === 'reserve') {
                    hintBox.textContent = hintReserve;
                } else {
                    hintBox.textContent = hintBlock;
                }
            }

            for (var m = 0; m < modeButtons.length; m++) {
                modeButtons[m].addEventListener('click', function (event) {
                    setMode(event.currentTarget.getAttribute('data-mode'));
                });
            }

            calendar.addEventListener('pointerdown', function (event) {
                var cell = event.target.closest('[data-slot]');

                if (cell === null || cell.disabled) {
                    return;
                }

                if (event.pointerType === 'mouse' && event.button !== 0) {
                    return;
                }

                startCell = cell;
                currentCell = cell;
                isDragging = false;
                targetBlocked = !isBlocked(cell);
            });

            calendar.addEventListener('pointerover', function (event) {
                var cell = event.target.closest('[data-slot]');

                if (startCell === null || cell === null || event.pointerType !== 'mouse') {
                    return;
                }

                if (cell.getAttribute('data-date') !== startCell.getAttribute('data-date')) {
                    return;
                }

                if (cell === currentCell) {
                    return;
                }

                currentCell = cell;
                isDragging = true;
                showSelecting(getRange(startCell, currentCell));
            });

            document.addEventListener('pointerup', function () {
                var cells = [];
                var blocked = targetBlocked;

                if (startCell === null) {
                    return;
                }

                if (isDragging) {
                    cells = getRange(startCell, currentCell);
                } else {
                    cells = [startCell];
                }

                resetDrag();

                if (mode === 'reserve') {
                    openReservationModal(cells);
                    return;
                }

                applyRange(cells, blocked);
            });

            document.addEventListener('pointercancel', resetDrag);

            calendar.addEventListener('click', function (event) {
                var cell = event.target.closest('[data-slot]');
                var reservationButton = event.target.closest('.cal-reservation');
                var dayButton = event.target.closest('[data-day-toggle]');

                if (reservationButton !== null) {
                    openDetailModal(JSON.parse(reservationButton.getAttribute('data-reservation')));
                    return;
                }

                if (cell !== null && !cell.disabled && event.detail === 0) {
                    if (mode === 'reserve') {
                        openReservationModal([cell]);
                    } else {
                        applyRange([cell], !isBlocked(cell));
                    }

                    return;
                }

                if (dayButton !== null) {
                    toggleDay(dayButton);
                }
            });

            function toggleDay(button) {
                var date = button.getAttribute('data-date');
                var shouldClose = button.getAttribute('data-closed') !== '1';

                button.disabled = true;

                sendJson(dayUrl, { date: date, closed: shouldClose }, function (isSuccess, data) {
                    if (isSuccess) {
                        window.location.reload();
                        return;
                    }

                    button.disabled = false;
                    showMessage(extractError(data));
                });
            }

            document.addEventListener('click', function (event) {
                var closeTrigger = event.target.closest('[data-modal-close]');

                if (closeTrigger !== null) {
                    closeModal(closeTrigger.closest('.cal-modal'));
                }
            });

            document.addEventListener('keydown', function (event) {
                if (event.key !== 'Escape') {
                    return;
                }

                if (!reservationModal.hidden) {
                    closeModal(reservationModal);
                }

                if (!detailModal.hidden) {
                    closeModal(detailModal);
                }
            });

            // ----- Link iz mejla: ?reservation=ID otvara detalje te rezervacije -----
            function openReservationFromLink() {
                var blocks = calendar.querySelectorAll('.cal-reservation');
                var payload = null;
                var i = 0;

                for (i = 0; i < blocks.length; i++) {
                    payload = JSON.parse(blocks[i].getAttribute('data-reservation'));

                    if (String(payload.id) === openReservationId) {
                        blocks[i].scrollIntoView({ block: 'center', inline: 'nearest' });
                        openDetailModal(payload);
                        break;
                    }
                }

                // Adresa ostaje na istoj nedelji, ali bez ?reservation, da osvezavanje ne otvara prozor ponovo
                if (window.history && typeof window.history.replaceState === 'function') {
                    window.history.replaceState(null, '', calendarUrl + '?week=' + weekStart);
                }
            }

            if (openReservationId !== null && openReservationId !== '') {
                openReservationFromLink();
            }
        })();
    </script>
@endsection
