@extends('layouts.customer')

@section('title', 'Book an appointment')
@section('topbar', 'Book appointment')
@php
    $oldServices = old('service_id', $selectedService ? [$selectedService->id] : []);
    $oldStaff = old('staff_id', []);
@endphp
@section('content')
<div class="booking-page">
    <x-page-heading title="Book an appointment" subtitle="Pick your services, choose your stylists, and find a time that works." />
    @if ($services->isEmpty() || $staff->isEmpty())
        <div class="content-card"><x-empty-state icon="bi-calendar-plus" title="Online booking isn't ready yet" message="Our team is getting the booking calendar ready. Please check back soon." /></div>
    @else
        @unless ($gcash)
            <div class="booking-alert mt-0 mb-4" role="alert">Online booking is closed for now because GCash payment is not available yet. Please contact the salon to book.</div>
        @endunless
        <div class="booking-layout">
            <section class="content-card booking-card">
                <form method="POST" action="{{ route('customer.booking.store') }}" id="booking-form" enctype="multipart/form-data">@csrf
                    <ol class="booking-stepper" aria-label="Booking steps">
                        @foreach (array_filter(['services' => 'Services', 'staff' => 'Stylist', 'time' => 'Date & time', 'payment' => $gcash ? 'Payment' : null]) as $key => $label)
                            <li data-stepper="{{ $key }}"><button type="button"><b>{{ $loop->iteration }}</b><span>{{ $label }}</span></button></li>
                        @endforeach
                    </ol>
                    <div class="booking-step" data-step="services"><span>01</span><div><h2>Your treatments</h2><p>Select one or more services to book.</p></div></div>
                    <div class="picked-services" id="picked-services"></div>
                    <div id="services-empty" class="booking-empty-services" hidden>No services selected yet.</div>
                    <button type="button" class="btn btn-outline-salon w-100 mt-3" id="open-services" data-bs-toggle="modal" data-bs-target="#servicesModal"><i class="bi bi-plus-lg"></i> <span>Choose services</span></button>
                    @error('service_id')<div class="invalid-feedback">{{ $message }}</div>@enderror

                    <div class="booking-step mt-4" data-step="staff"><span>02</span><div><h2>Your stylists</h2><p>Choose who will take care of you for each service.</p></div></div>
                    <div class="picked-services" id="per-service-staff"></div>
                    <div id="staff-empty" class="booking-empty-services">Choose a service first, then pick your stylist here.</div>
                    @error('staff_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="booking-step mt-4" data-step="time"><span>03</span><div><h2>Date & time</h2><p>{{ collect($salonHours)->map(fn ($line) => $line['days'].': '.$line['hours'])->implode(', ') }}</p></div></div>
                    <label class="form-label" for="booking-datetime-display">Appointment date and time</label>
                    <input type="hidden" id="booking-datetime" name="start_at" value="{{ old('start_at') }}">
                    <div class="input-group booking-datetime-group">
                        <input class="form-control @error('start_at') is-invalid @enderror" type="text" id="booking-datetime-display" readonly placeholder="No time picked yet">
                        <button type="button" class="btn btn-outline-salon" id="open-time-modal" data-bs-toggle="modal" data-bs-target="#timeSlotModal" aria-describedby="time-hint" disabled><i class="bi bi-calendar-event"></i> Pick slot</button>
                    </div>
                    @error('start_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="service-schedule" id="chosen-schedule" hidden></div>
                    <p class="hold-timer" id="hold-timer" role="status" hidden><i class="bi bi-hourglass-split" aria-hidden="true"></i> <span></span></p>
                    <p class="booking-hint" id="time-hint"><i class="bi bi-lock"></i> <span></span></p>
                    <div class="booking-alert mt-2" id="time-notice" role="alert" hidden>That time doesn't fit your current services and stylists. Please pick another slot.</div>
                    <label class="form-label mt-3" for="booking-notes">Anything we should know? <span class="text-muted fw-normal">(optional)</span></label>
                    <textarea class="form-control" rows="3" maxlength="500" name="notes" id="booking-notes" placeholder="Share a note with your stylist">{{ old('notes') }}</textarea>
                    @if ($gcash)
                        <div class="booking-step mt-4" data-step="payment"><span>04</span><div><h2>GCash payment</h2><p>Payment is required before you can submit. Pay half now, or the full amount.</p></div></div>
                        <div class="payment-options" role="radiogroup" aria-label="Payment amount">
                            <label class="payment-option">
                                <input type="radio" name="payment_option" value="half" @checked(old('payment_option') === 'half')>
                                <span><strong>Half payment</strong><small>Pay the rest at the salon</small></span>
                                <b data-pay-half>₱0.00</b>
                            </label>
                            <label class="payment-option">
                                <input type="radio" name="payment_option" value="full" @checked(old('payment_option') === 'full')>
                                <span><strong>Full payment</strong><small>Nothing left to pay</small></span>
                                <b data-pay-full>₱0.00</b>
                            </label>
                        </div>
                        @error('payment_option')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="gcash-box">
                            <p id="gcash-instruction">Choose half or full payment to see how much to send.</p>
                            <div class="gcash-account">
                                @if ($gcash->qr_path)
                                    <div class="gcash-scan">
                                        <img class="gcash-qr" src="{{ asset('storage/'.$gcash->qr_path) }}" alt="GCash QR code for {{ $gcash->name }}">
                                        <a href="{{ asset('storage/'.$gcash->qr_path) }}" download="gcash-qr">Save QR code</a>
                                    </div>
                                @endif
                                <div class="gcash-number"><small>{{ $gcash->qr_path ? 'Scan the QR code, or send to' : 'Send to' }}</small><strong>{{ $gcash->formattedNumber() }}</strong><span>{{ $gcash->name }}</span></div>
                                <button type="button" class="btn btn-outline-salon" id="copy-gcash" data-number="{{ $gcash->number }}"><i class="bi bi-copy"></i> <span>Copy</span></button>
                            </div>
                            <label class="form-label" for="payment-reference">GCash reference number</label>
                            <input class="form-control @error('payment_reference') is-invalid @enderror" id="payment-reference" name="payment_reference" value="{{ old('payment_reference') }}" inputmode="numeric" maxlength="20" autocomplete="off" placeholder="13 digits from your GCash receipt">
                            @error('payment_reference')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <label class="form-label mt-3" for="payment-proof">Proof of payment</label>
                            <label class="proof-upload" for="payment-proof">
                                <img id="proof-preview" alt="" hidden>
                                <i class="bi bi-image" id="proof-icon"></i>
                                <span><strong id="proof-name">Upload your GCash receipt</strong><small>Screenshot in JPG, PNG or WebP, up to 5 MB</small></span>
                                <input type="file" id="payment-proof" name="payment_proof" accept="image/png,image/jpeg,image/webp">
                            </label>
                            <div class="invalid-feedback" id="proof-error" role="alert">@error('payment_proof'){{ $message }}@elseif ($errors->any() || session('error')) Please attach your proof of payment again. @enderror</div>
                        </div>
                    @endif
                    <div class="booking-total-row"><span>Total for {{ count($oldServices) > 0 ? count($oldServices).' service'.(count($oldServices) > 1 ? 's' : '') : 'selected services' }}</span><strong id="booking-total">₱0.00</strong></div>
                    <div class="booking-alert" id="booking-alert" role="alert" hidden></div>
                    <button class="btn btn-salon w-100 mt-4" type="button" id="review-booking" @disabled(! $gcash)><span>Review booking</span> <i class="bi bi-arrow-right"></i></button>
                </form>
            </section>
            <aside class="booking-note">
                <h2>Your booking</h2>
                <div class="booking-progress"><div id="booking-progress-bar"></div></div>
                <small class="booking-progress-label" id="booking-progress-label" aria-live="polite"></small>
                <div class="booking-summary" data-booking-summary></div>
                <div class="note-hours">
                    <i class="bi bi-clock"></i>
                    <span><strong>Salon hours</strong>@foreach ($salonHours as $line)<br>{{ $line['days'] }}: {{ $line['hours'] }}@endforeach</span>
                </div>
            </aside>
        </div>

        <!-- Services Modal -->
        <div class="modal fade" id="servicesModal" tabindex="-1" aria-labelledby="servicesModalTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
                <div class="modal-content salon-modal">
                    <div class="modal-header">
                        <div>
                            <h2 class="modal-title" id="servicesModalTitle">Choose your services</h2>
                            <p>Tap every service you would like to book.</p>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="choice-filters" id="service-filters" role="group" aria-label="Filter by category">
                            <button type="button" class="choice-filter" data-category="" aria-pressed="true">All</button>
                            @foreach ($services->pluck('category')->unique() as $category)
                                <button type="button" class="choice-filter" data-category="{{ $category }}" aria-pressed="false">{{ $category }}</button>
                            @endforeach
                        </div>
                        <div class="choice-grid">
                            @foreach ($services as $service)
                                <label class="choice-card" data-category="{{ $service->category }}">
                                    <input type="checkbox" value="{{ $service->id }}">
                                    @if ($service->image_path)
                                        <img class="choice-photo" src="{{ asset('storage/'.$service->image_path) }}" alt="">
                                    @else
                                        <span class="choice-photo"><i class="bi {{ match (strtolower($service->category)) { 'nails' => 'bi-hand-index-thumb', 'skin' => 'bi-brightness-high', 'makeup' => 'bi-palette', default => 'bi-scissors' } }}"></i></span>
                                    @endif
                                    <span class="choice-copy">
                                        <strong>{{ $service->name }}</strong>
                                        <small>{{ $service->category }} · {{ $service->duration_minutes }} min</small>
                                        <b>₱{{ number_format($service->price, 2) }}</b>
                                    </span>
                                    <i class="bi bi-check-circle-fill choice-check"></i>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div class="modal-footer">
                        <span class="choice-total" id="services-modal-total" aria-live="polite"></span>
                        <button type="button" class="btn btn-outline-muted" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-salon" id="confirm-services">Done</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stylist Modal -->
        <div class="modal fade" id="staffModal" tabindex="-1" aria-labelledby="staffModalTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
                <div class="modal-content salon-modal">
                    <div class="modal-header">
                        <div>
                            <h2 class="modal-title" id="staffModalTitle">Choose your stylist</h2>
                            <p id="staff-modal-service"></p>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <label class="choice-all" id="staff-for-all-row"><input type="checkbox" id="staff-for-all"> Use this stylist for all my services they can do</label>
                        <div class="choice-grid" id="staff-choices" aria-live="polite"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Review Modal -->
        <div class="modal fade" id="reviewModal" tabindex="-1" aria-labelledby="reviewTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content salon-modal">
                    <div class="modal-header">
                        <div>
                            <h2 class="modal-title" id="reviewTitle">Review your booking</h2>
                            <p>Check everything before you send it to the salon.</p>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body"><div class="booking-summary" data-booking-summary></div></div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-muted" data-bs-dismiss="modal">Go back</button>
                        <button type="submit" class="btn btn-salon" form="booking-form" id="confirm-booking">Confirm booking</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Time Slot Modal -->
        <div class="modal fade" id="timeSlotModal" tabindex="-1" aria-labelledby="timeSlotTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content salon-modal">
                    <div class="modal-header">
                        <div>
                            <h2 class="modal-title" id="timeSlotTitle">Choose a date & time</h2>
                            <p>Pick a date and a start time. Your services are done one after another.</p>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="booking-picker">
                            <div>
                                <div class="calendar-head">
                                    <button type="button" class="icon-button" id="calendar-prev" aria-label="Previous month"><i class="bi bi-chevron-left"></i></button>
                                    <strong id="calendar-title" aria-live="polite"></strong>
                                    <button type="button" class="icon-button" id="calendar-next" aria-label="Next month"><i class="bi bi-chevron-right"></i></button>
                                </div>
                                <div class="calendar-grid" id="calendar-grid"></div>
                                <input type="date" class="d-none" id="slot-date" aria-label="Date" min="{{ now()->addDay()->format('Y-m-d') }}" value="{{ now()->addDay()->format('Y-m-d') }}">
                            </div>
                            <div>
                                <p class="slot-heading" id="slot-heading"></p>
                                <div class="slot-grid" id="slot-grid" aria-live="polite"></div>
                            </div>
                        </div>
                    </div>
                    <div class="service-schedule slot-preview" id="slot-preview" aria-live="polite" hidden></div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-muted" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-salon" id="confirm-slot" disabled>Confirm slot</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
    @if (! ($services->isEmpty() || $staff->isEmpty()))
        @php
            $servicesJson = $services->map(fn ($service) => [
                'id' => $service->id,
                'name' => $service->name,
                'category' => $service->category,
                'duration' => (int) $service->duration_minutes,
                'price' => (float) $service->price,
            ])->values();
            $staffJson = $staff->map(fn ($member) => [
                'id' => $member->id,
                'name' => $member->name,
                'image' => $member->image_path ? asset('storage/'.$member->image_path) : null,
                'roles' => $member->staffRoles->pluck('role_name')->values()->all(),
            ])->values();
        @endphp
        <script>
            (function () {
                'use strict';

                var services = @json($servicesJson);
                var staff = @json($staffJson);
                var categoryRoles = @json($categoryRoles);
                var oldServices = @json($oldServices);
                var oldStaff = @json($oldStaff);

                var form = document.getElementById('booking-form');
                var pickedWrap = document.getElementById('picked-services');
                var emptyNote = document.getElementById('services-empty');
                var openServicesBtn = document.getElementById('open-services');
                var servicesModalEl = document.getElementById('servicesModal');
                var serviceFilters = document.getElementById('service-filters');
                var servicesModalTotal = document.getElementById('services-modal-total');
                var perServiceWrap = document.getElementById('per-service-staff');
                var staffEmpty = document.getElementById('staff-empty');
                var staffModalEl = document.getElementById('staffModal');
                var staffChoices = document.getElementById('staff-choices');
                var staffForAll = document.getElementById('staff-for-all');
                var staffModalIndex = 0;
                var totalEl = document.getElementById('booking-total');
                var totalLabel = document.querySelector('.booking-total-row span');

                var datetimeInput = document.getElementById('booking-datetime');
                var datetimeDisplay = document.getElementById('booking-datetime-display');
                var slotDateInput = document.getElementById('slot-date');
                var slotGrid = document.getElementById('slot-grid');
                var confirmSlotBtn = document.getElementById('confirm-slot');
                var selectedSlot = null;

                var selected = []; // [{ serviceId, staffId }]

                var gcashReady = @json((bool) $gcash);
                var referenceInput = document.getElementById('payment-reference');
                var proofInput = document.getElementById('payment-proof');
                var timeNotice = document.getElementById('time-notice');
                var bookingAlert = document.getElementById('booking-alert');
                var reviewModalEl = document.getElementById('reviewModal');
                var confirmBookingBtn = document.getElementById('confirm-booking');

                function bookingTotal() {
                    return selected.reduce(function (sum, pick) {
                        var service = serviceById(pick.serviceId);
                        return sum + (service ? service.price : 0);
                    }, 0);
                }

                function paymentOption() {
                    var checked = form.querySelector('input[name="payment_option"]:checked');
                    return checked ? checked.value : null;
                }

                function amountDue() {
                    var total = bookingTotal();
                    return paymentOption() === 'half' ? Math.round(total * 50) / 100 : total;
                }

                function referenceDigits() {
                    return referenceInput ? referenceInput.value.replace(/\s+/g, '') : '';
                }

                // Each step: is it finished, and what to tell the customer if not
                function bookingSteps() {
                    var steps = [
                        { key: 'services', done: selected.length > 0, message: 'Please add at least one service.' },
                        { key: 'staff', done: selected.length > 0 && selected.every(function (pick) { return pick.staffId; }), message: 'Please choose a stylist for each service.' },
                        { key: 'time', done: Boolean(datetimeInput.value), message: 'Please pick a date and time.' }
                    ];
                    if (gcashReady) {
                        steps.push({
                            key: 'payment',
                            done: Boolean(paymentOption()) && /^\d{13}$/.test(referenceDigits()) && proofInput.files.length > 0,
                            message: paymentOption() ? (/^\d{13}$/.test(referenceDigits()) ? 'Please upload your proof of payment.' : 'Please send your GCash payment, then enter its 13-digit reference number.') : 'Payment is required. Please choose half or full payment.'
                        });
                    }
                    return steps;
                }

                function summaryRow(icon, label, value, detail) {
                    var row = document.createElement('div');
                    row.className = 'summary-row' + (value ? '' : ' is-empty');
                    row.innerHTML = '<i class="bi ' + icon + '"></i><div><small></small><strong></strong><span></span></div>';
                    row.querySelector('small').textContent = label;
                    row.querySelector('strong').textContent = value || 'Not chosen yet';
                    row.querySelector('span').textContent = detail || '';
                    return row;
                }

                function summaryLine(label, value, strong) {
                    var line = document.createElement('div');
                    line.className = 'summary-line' + (strong ? ' is-strong' : '');
                    line.innerHTML = '<span></span><b></b>';
                    line.firstChild.textContent = label;
                    line.lastChild.textContent = value;
                    return line;
                }

                function updateSummary() {
                    var total = bookingTotal();
                    var steps = bookingSteps();
                    showSchedule(document.getElementById('chosen-schedule'), datetimeInput.value ? datetimeInput.value.split(/[T ]/)[1] : null);
                    var doneCount = steps.filter(function (step) { return step.done; }).length;

                    document.querySelectorAll('[data-booking-summary]').forEach(function (box) {
                        box.innerHTML = '';
                        if (selected.length === 0) { box.appendChild(summaryRow('bi-scissors', 'Service', '')); }
                        var elapsed = 0;
                        selected.forEach(function (pick) {
                            var service = serviceById(pick.serviceId);
                            if (!service) { return; }
                            var range = datetimeInput.value ? clockAfter(elapsed) + ' \u2013 ' + clockAfter(elapsed + service.duration) : service.duration + ' min';
                            elapsed += service.duration;
                            var member = pick.staffId ? staffById(pick.staffId) : null;
                            box.appendChild(summaryRow('bi-scissors', member ? 'with ' + member.name : 'Stylist not chosen yet', service.name, range + ' \u00B7 ' + money(service.price)));
                        });
                        box.appendChild(summaryRow('bi-calendar-event', 'Date and time', datetimeDisplay.value));
                        if (gcashReady) {
                            var option = paymentOption();
                            box.appendChild(summaryRow('bi-wallet2', 'GCash payment', option ? (option === 'half' ? 'Half payment' : 'Full payment') : '', [referenceDigits() ? 'Ref ' + referenceDigits() : '', proofInput.files.length ? 'Proof attached' : ''].filter(Boolean).join(' \u00B7 ')));
                        }
                        box.appendChild(summaryLine('Total', money(total), !gcashReady));
                        if (gcashReady && paymentOption()) {
                            box.appendChild(summaryLine('Balance at salon', money(total - amountDue())));
                            box.appendChild(summaryLine('GCash amount', money(amountDue()), true));
                        }
                    });

                    steps.forEach(function (step, index) {
                        var heading = form.querySelector('[data-step="' + step.key + '"]');
                        heading.classList.toggle('is-done', step.done);
                        heading.querySelector('span').innerHTML = step.done ? '<i class="bi bi-check-lg"></i>' : '0' + (index + 1);
                    });
                    var current = steps.find(function (step) { return !step.done; });
                    steps.forEach(function (step, index) {
                        var item = form.querySelector('[data-stepper="' + step.key + '"]');
                        item.classList.toggle('is-done', step.done);
                        item.classList.toggle('is-current', step === current);
                        item.querySelector('b').innerHTML = step.done ? '<i class="bi bi-check-lg"></i>' : String(index + 1);
                    });
                    // Free times depend on the stylists, so they are chosen first
                    var staffChosen = steps[1].done;
                    var timeHint = document.getElementById('time-hint');
                    document.getElementById('open-time-modal').disabled = !staffChosen;
                    timeHint.hidden = staffChosen;
                    timeHint.querySelector('span').textContent = selected.length
                        ? 'Choose a stylist for each service first to see their free times.'
                        : 'Choose a service and a stylist first to see free times.';
                    document.getElementById('booking-progress-bar').style.width = (doneCount / steps.length * 100) + '%';
                    document.getElementById('booking-progress-label').textContent = doneCount === steps.length ? 'All set. Ready to review!' : doneCount + ' of ' + steps.length + ' steps done';
                    bookingAlert.hidden = true;
                    var onlyPaymentLeft = gcashReady && doneCount === steps.length - 1 && !steps[steps.length - 1].done;
                    document.querySelector('#review-booking span').textContent = onlyPaymentLeft ? 'Pay with GCash to continue' : 'Review booking';

                    if (gcashReady) {
                        form.querySelector('[data-pay-half]').textContent = money(Math.round(total * 50) / 100);
                        form.querySelector('[data-pay-full]').textContent = money(total);
                        var readyToPay = steps.slice(0, 3).every(function (step) { return step.done; });
                        form.querySelector('.gcash-account').hidden = !readyToPay;
                        document.getElementById('gcash-instruction').textContent = !readyToPay
                            ? 'The GCash QR code and number will show here after you choose your service, stylist, date and time above.'
                            : paymentOption() ? 'Send exactly ' + money(amountDue()) + ' with GCash, then enter the reference number and upload your receipt.'
                            : 'Choose half or full payment to see how much to send.';
                    }
                }

                function openReview() {
                    recheckTime().then(showReview);
                }

                function showReview() {
                    var missing = bookingSteps().find(function (step) { return !step.done; });
                    if (missing) {
                        bookingAlert.textContent = missing.message;
                        bookingAlert.hidden = false;
                        form.querySelector('[data-step="' + missing.key + '"]').scrollIntoView({ behavior: 'smooth', block: 'center' });
                        return;
                    }
                    bootstrap.Modal.getOrCreateInstance(reviewModalEl).show();
                }

                function money(value) {
                    return '\u20B1' + Number(value).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
                }

                function timeLabel(time) {
                    var parts = time.split(':');
                    var hour = Number(parts[0]);
                    return (hour % 12 || 12) + ':' + parts[1] + (hour < 12 ? ' AM' : ' PM');
                }

                // Clock time a number of minutes after a start such as "09:00"
                function clockAfter(minutes, startTime) {
                    var parts = (startTime || datetimeInput.value.split(/[T ]/)[1]).split(':');
                    var total = Number(parts[0]) * 60 + Number(parts[1]) + minutes;
                    return timeLabel(Math.floor(total / 60) % 24 + ':' + String(total % 60).padStart(2, '0'));
                }

                // When each service starts and ends, one after another
                function showSchedule(box, startTime) {
                    box.hidden = !startTime || selected.length === 0;
                    box.innerHTML = '';
                    if (box.hidden) { return; }
                    box.appendChild(document.createElement('strong')).textContent = 'Your schedule';
                    var list = box.appendChild(document.createElement('ol'));
                    var elapsed = 0;
                    selected.forEach(function (pick) {
                        var service = serviceById(pick.serviceId);
                        var member = pick.staffId ? staffById(pick.staffId) : null;
                        var item = list.appendChild(document.createElement('li'));
                        item.innerHTML = '<time></time><span><b></b><small></small></span>';
                        item.querySelector('time').textContent = clockAfter(elapsed, startTime);
                        item.querySelector('b').textContent = service.name;
                        item.querySelector('small').textContent = 'Until ' + clockAfter(elapsed + service.duration, startTime) + (member ? ' \u00B7 with ' + member.name : '');
                        elapsed += service.duration;
                    });
                }

                var holdTimer = document.getElementById('hold-timer');
                var holdTick = null;
                var holdRequest = 0;

                function showHold(seconds) {
                    clearInterval(holdTick);
                    holdTimer.hidden = !seconds;
                    if (!seconds) { return; }
                    var endsAt = Date.now() + seconds * 1000;
                    function tick() {
                        var left = Math.max(0, Math.round((endsAt - Date.now()) / 1000));
                        holdTimer.classList.toggle('is-over', left === 0);
                        holdTimer.querySelector('span').textContent = left
                            ? 'This time is held for you for ' + Math.floor(left / 60) + ':' + String(left % 60).padStart(2, '0') + '. Pay and submit before it ends.'
                            : 'Your hold has ended. You can still submit if nobody else has taken this time.';
                        if (!left) { clearInterval(holdTick); }
                    }
                    tick();
                    holdTick = setInterval(tick, 1000);
                }

                // Keep the chosen time while the customer pays; with nothing complete to hold, let go
                function holdSlot() {
                    var ready = datetimeInput.value && selected.length && selected.every(function (pick) { return pick.staffId; });
                    var request = ++holdRequest;
                    var value = datetimeInput.value;
                    postJson('{{ route("customer.booking.hold") }}', ready ? {
                        start_at: value,
                        service_ids: selected.map(function (pick) { return pick.serviceId; }),
                        staff_ids: selected.map(function (pick) { return pick.staffId; })
                    } : { start_at: null }).then(function (data) {
                        if (request === holdRequest) { showHold(data.expires_in); }
                    }).catch(function (error) {
                        if (request !== holdRequest) { return; }
                        showHold(0);
                        if (error.status === 422 && datetimeInput.value === value) {
                            datetimeInput.value = '';
                            datetimeDisplay.value = '';
                            timeNotice.hidden = false;
                            updateSummary();
                        }
                    });
                }

                function showChosenDatetime() {
                    var parts = datetimeInput.value.split(/[T ]/);
                    if (parts.length < 2) { return; }
                    var day = new Date(parts[0] + 'T00:00').toLocaleDateString('en-US', { weekday: 'short', month: 'long', day: 'numeric', year: 'numeric' });
                    datetimeDisplay.value = day + ' at ' + timeLabel(parts[1]);
                }

                function serviceById(id) {
                    return services.find(function (service) { return Number(service.id) === Number(id); });
                }

                function staffById(id) {
                    return staff.find(function (member) { return Number(member.id) === Number(id); });
                }

                function qualifiedStaff(category) {
                    var requiredRole = categoryRoles[category];
                    if (!requiredRole) { return staff.slice(); }
                    return staff.filter(function (member) { return member.roles.indexOf(requiredRole) !== -1; });
                }

                function staffQualifiedFor(member, category) {
                    var requiredRole = categoryRoles[category];
                    return requiredRole ? member.roles.indexOf(requiredRole) !== -1 : true;
                }

                function renderPickedServices() {
                    pickedWrap.innerHTML = '';
                    pickedWrap.hidden = selected.length === 0;
                    emptyNote.hidden = selected.length !== 0;
                    openServicesBtn.querySelector('span').textContent = selected.length ? 'Add or change services' : 'Choose services';

                    selected.forEach(function (pick, index) {
                        var service = serviceById(pick.serviceId);
                        var row = document.createElement('div');
                        row.className = 'picked-service';
                        row.innerHTML =
                            '<div class="picked-service-head">' +
                                '<i class="bi bi-scissors"></i>' +
                                '<div class="picked-service-info"><strong></strong><small></small><input type="hidden" name="service_id[]"></div>' +
                                '<button type="button" class="picked-service-remove" data-index="' + index + '"><i class="bi bi-x-lg"></i></button>' +
                            '</div>';
                        row.querySelector('strong').textContent = service.name;
                        row.querySelector('small').textContent = service.duration + ' min \u00B7 ' + money(service.price);
                        row.querySelector('input').value = service.id;
                        row.querySelector('button').setAttribute('aria-label', 'Remove ' + service.name);
                        pickedWrap.appendChild(row);
                    });
                    totalLabel.textContent = 'Total for ' + selected.length + ' service' + (selected.length === 1 ? '' : 's');
                    totalEl.textContent = money(bookingTotal());
                }

                function staffPhoto(member) {
                    var photo = document.createElement(member && member.image ? 'img' : 'span');
                    photo.className = 'choice-photo is-round';
                    if (member && member.image) {
                        photo.src = member.image;
                        photo.alt = '';
                    } else if (member) {
                        photo.textContent = member.name.charAt(0).toUpperCase();
                    } else {
                        photo.innerHTML = '<i class="bi bi-person-plus"></i>';
                    }
                    return photo;
                }

                function renderPerServiceStaff() {
                    perServiceWrap.innerHTML = '';
                    perServiceWrap.hidden = selected.length === 0;
                    staffEmpty.hidden = selected.length !== 0;
                    selected.forEach(function (pick, index) {
                        var service = serviceById(pick.serviceId);
                        var member = pick.staffId ? staffById(pick.staffId) : null;
                        var row = document.createElement('div');
                        row.className = 'picked-service-staff-row';
                        row.innerHTML =
                            '<div class="picked-service-info"><strong></strong><small></small><input type="hidden" name="staff_id[]"></div>' +
                            '<button type="button" class="btn btn-outline-salon" data-index="' + index + '"></button>';
                        row.prepend(staffPhoto(member));
                        row.querySelector('strong').textContent = member ? member.name : 'No stylist yet';
                        row.querySelector('small').textContent = 'for ' + service.name;
                        row.querySelector('input').value = pick.staffId || '';
                        var button = row.querySelector('button');
                        button.textContent = member ? 'Change' : 'Choose';
                        button.setAttribute('aria-label', (member ? 'Change' : 'Choose') + ' stylist for ' + service.name);
                        perServiceWrap.appendChild(row);
                    });
                }

                function renderAll() {
                    renderPickedServices();
                    renderPerServiceStaff();
                    updateSummary();
                    recheckTime();
                }

                function serviceCheckboxes() {
                    return Array.prototype.slice.call(servicesModalEl.querySelectorAll('.choice-card input'));
                }

                function updateServicesModalTotal() {
                    var checked = serviceCheckboxes().filter(function (box) { return box.checked; });
                    var total = checked.reduce(function (sum, box) { return sum + serviceById(box.value).price; }, 0);
                    servicesModalTotal.textContent = checked.length + ' selected \u00B7 ' + money(total);
                }

                function filterServices(category) {
                    serviceFilters.querySelectorAll('button').forEach(function (button) {
                        button.setAttribute('aria-pressed', String(button.dataset.category === category));
                    });
                    servicesModalEl.querySelectorAll('.choice-card').forEach(function (card) {
                        card.hidden = category !== '' && card.dataset.category !== category;
                    });
                }

                // Keep already chosen services, and their stylists, in place
                function confirmServices() {
                    var ids = serviceCheckboxes().filter(function (box) { return box.checked; }).map(function (box) { return Number(box.value); });
                    selected = selected.filter(function (pick) { return ids.indexOf(pick.serviceId) !== -1; });
                    ids.forEach(function (id) {
                        if (!selected.some(function (pick) { return pick.serviceId === id; })) {
                            selected.push({ serviceId: id, staffId: null });
                        }
                    });
                    renderAll();
                    bootstrap.Modal.getInstance(servicesModalEl).hide();
                }

                function shortDatetime(value) {
                    var parts = value.split('T');
                    var day = new Date(parts[0] + 'T00:00').toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' });
                    return day + ', ' + timeLabel(parts[1]);
                }

                function availabilityText(info) {
                    var nextFree = info.next_free ? 'Next free: ' + shortDatetime(info.next_free) : 'No free times in the next 2 weeks';
                    if (info.free_at_chosen_time === true) { return 'Free at your chosen time'; }
                    if (info.free_at_chosen_time === false) { return 'Not free at your chosen time. ' + nextFree; }
                    return nextFree;
                }

                // info is null when availability could not be loaded
                function staffCard(member, info) {
                    var card = document.createElement('button');
                    card.type = 'button';
                    card.className = 'choice-card' + (info && !info.is_available ? ' is-unavailable' : '');
                    card.dataset.staffId = member.id;
                    card.disabled = Boolean(info && !info.next_free && !info.free_at_chosen_time);
                    card.setAttribute('aria-pressed', String(member.id === selected[staffModalIndex].staffId));
                    card.innerHTML = '<span class="choice-copy"><strong></strong><small></small></span><i class="bi bi-check-circle-fill choice-check"></i>';
                    card.prepend(staffPhoto(member));
                    card.querySelector('strong').textContent = member.name;
                    card.querySelector('small').textContent = member.roles.join(', ') || 'Stylist';
                    if (!info) { return card; }

                    var copy = card.querySelector('.choice-copy');
                    if (info.is_recommended) {
                        var badge = document.createElement('span');
                        badge.className = 'choice-badge';
                        badge.innerHTML = '<i class="bi bi-star-fill"></i> Recommended';
                        copy.prepend(badge);
                    }
                    var availability = document.createElement('span');
                    availability.className = 'choice-availability' + (info.is_available ? ' is-free' : '');
                    availability.textContent = availabilityText(info);
                    copy.appendChild(availability);
                    if (info.completed_count > 0) {
                        var experience = document.createElement('small');
                        experience.textContent = 'Done this service ' + info.completed_count + (info.completed_count === 1 ? ' time' : ' times');
                        copy.appendChild(experience);
                    }
                    return card;
                }

                var stylistLoad = 0;
                function openStaffModal(index) {
                    var service = serviceById(selected[index].serviceId);
                    var members = qualifiedStaff(service.category);
                    var load = ++stylistLoad;
                    staffModalIndex = index;
                    staffForAll.checked = false;
                    document.getElementById('staff-for-all-row').hidden = selected.length < 2 || members.length === 0;
                    document.getElementById('staff-modal-service').textContent = 'For ' + service.name + ' \u00B7 ' + service.duration + ' min';
                    staffChoices.innerHTML = '<span class="visually-hidden">Finding available stylists…</span>' + '<span class="skeleton is-card"></span>'.repeat(Math.min(members.length || 2, 4));
                    bootstrap.Modal.getOrCreateInstance(staffModalEl).show();

                    postJson('{{ route("customer.booking.stylists") }}', {
                        service_id: service.id,
                        start_at: datetimeInput.value || null,
                        offset: selected.slice(0, index).reduce(function (sum, pick) { return sum + serviceById(pick.serviceId).duration; }, 0)
                    })
                        .then(function (data) {
                            return data.stylists.map(function (info) { return staffCard(staffById(info.id), info); });
                        })
                        .catch(function () {
                            return members.map(function (member) { return staffCard(member, null); });
                        })
                        .then(function (cards) {
                            if (load !== stylistLoad) { return; }
                            staffChoices.innerHTML = cards.length ? '' : '<p class="text-muted">No stylist offers this service yet.</p>';
                            cards.forEach(function (card) { staffChoices.appendChild(card); });
                        });
                }

                function chooseStaff(staffId) {
                    var member = staffById(staffId);
                    selected.forEach(function (pick, index) {
                        var canDo = staffQualifiedFor(member, serviceById(pick.serviceId).category);
                        if (index === staffModalIndex || (staffForAll.checked && canDo)) { pick.staffId = member.id; }
                    });
                    renderAll();
                    bootstrap.Modal.getInstance(staffModalEl).hide();
                }

                function postJson(url, body) {
                    return fetch(url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(body)
                    }).then(function (res) {
                        if (!res.ok) {
                            var error = new Error('Request failed');
                            error.status = res.status;
                            throw error;
                        }
                        return res.json();
                    });
                }

                // Staff ids line up with the service ids; null means not chosen yet
                function fetchSlots(date) {
                    return postJson('{{ route("customer.booking.slots") }}', {
                        date: date,
                        service_ids: selected.map(function (pick) { return pick.serviceId; }),
                        staff_ids: selected.map(function (pick) { return pick.staffId || null; })
                    });
                }

                // Drop an already chosen time that no longer fits the booking
                var timeCheck = 0;
                function recheckTime() {
                    if (!datetimeInput.value || selected.length === 0) {
                        if (!holdTimer.hidden) { holdSlot(); }
                        return Promise.resolve();
                    }
                    var check = ++timeCheck;
                    var value = datetimeInput.value;
                    var parts = value.split(/[T ]/);
                    return fetchSlots(parts[0]).then(function (data) {
                        if (check !== timeCheck || datetimeInput.value !== value) { return; }
                        var fits = data.slots.some(function (slot) { return slot.available && slot.starts_at === parts[1].slice(0, 5); });
                        if (fits) { holdSlot(); return; }
                        datetimeInput.value = '';
                        datetimeDisplay.value = '';
                        timeNotice.hidden = false;
                        updateSummary();
                        holdSlot();
                    }).catch(function () { /* the server checks the time again on submit */ });
                }

                var slotLoad = 0;
                function loadSlots() {
                    var date = slotDateInput.value;
                    if (!date) { return; }
                    var load = ++slotLoad;
                    slotGrid.innerHTML = '<span class="visually-hidden">Loading slots…</span><div class="slot-list">' + '<span class="skeleton"></span>'.repeat(12) + '</div>';
                    selectedSlot = null;
                    confirmSlotBtn.disabled = true;
                    showSchedule(document.getElementById('slot-preview'), null);

                    fetchSlots(date)
                    .then(function (data) {
                        if (load !== slotLoad) { return; }
                        slotGrid.innerHTML = '';
                        if (!data.slots.some(function (slot) { return slot.available; })) {
                            slotGrid.innerHTML = '<p class="text-muted">' + (data.slots.length ? 'No free times on this date for your services and stylists. Try another date or stylist.' : 'The salon is closed on this date. Please choose another date.') + '</p>';
                            return;
                        }
                        var groups = {};
                        data.slots.forEach(function (slot) {
                            var hour = Number(slot.starts_at.split(':')[0]);
                            var period = hour < 12 ? 'Morning' : hour < 17 ? 'Afternoon' : 'Evening';
                            if (!groups[period]) {
                                var group = document.createElement('div');
                                group.className = 'slot-group';
                                group.innerHTML = '<h3></h3><div class="slot-list"></div>';
                                group.firstChild.textContent = period;
                                slotGrid.appendChild(group);
                                groups[period] = group.lastChild;
                            }
                            var btn = document.createElement('button');
                            btn.type = 'button';
                            btn.className = 'btn btn-sm ' + (slot.available ? 'btn-outline-salon' : 'btn-outline-muted');
                            btn.disabled = !slot.available;
                            btn.textContent = timeLabel(slot.starts_at);
                            btn.title = timeLabel(slot.starts_at) + ' – ' + timeLabel(slot.ends_at);
                            btn.dataset.start = slot.starts_at;
                            btn.dataset.end = slot.ends_at;
                            btn.addEventListener('click', function () {
                                if (btn.disabled) { return; }
                                slotGrid.querySelectorAll('button:not(:disabled)').forEach(function (b) { b.classList.remove('btn-salon'); b.classList.add('btn-outline-salon'); });
                                btn.classList.remove('btn-outline-salon');
                                btn.classList.add('btn-salon');
                                selectedSlot = slot.starts_at;
                                confirmSlotBtn.disabled = false;
                                showSchedule(document.getElementById('slot-preview'), selectedSlot);
                            });
                            groups[period].appendChild(btn);
                        });
                    })
                    .catch(function () {
                        if (load !== slotLoad) { return; }
                        slotGrid.innerHTML = '<p class="text-danger">We could not load the free times. Check your connection, then pick the date again.</p>';
                    });
                }

                slotDateInput.addEventListener('change', loadSlots);

                // Month calendar that drives the date field above
                var calendarGrid = document.getElementById('calendar-grid');
                var calendarMonth = null;

                function isoDate(date) {
                    return date.getFullYear() + '-' + String(date.getMonth() + 1).padStart(2, '0') + '-' + String(date.getDate()).padStart(2, '0');
                }

                function renderCalendar(direction) {
                    var year = calendarMonth.getFullYear();
                    var month = calendarMonth.getMonth();
                    var first = slotDateInput.min;
                    document.getElementById('calendar-title').textContent = calendarMonth.toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
                    document.getElementById('calendar-prev').disabled = isoDate(calendarMonth) <= first;
                    calendarGrid.innerHTML = '';
                    ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'].forEach(function (name) {
                        calendarGrid.appendChild(document.createElement('span')).textContent = name;
                    });
                    for (var blank = 0; blank < calendarMonth.getDay(); blank++) { calendarGrid.appendChild(document.createElement('i')); }
                    for (var day = 1; day <= new Date(year, month + 1, 0).getDate(); day++) {
                        var date = new Date(year, month, day);
                        var button = document.createElement('button');
                        button.type = 'button';
                        button.textContent = day;
                        button.dataset.date = isoDate(date);
                        button.disabled = button.dataset.date < first;
                        button.setAttribute('aria-pressed', String(button.dataset.date === slotDateInput.value));
                        button.setAttribute('aria-label', date.toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric' }));
                        calendarGrid.appendChild(button);
                    }
                    calendarGrid.classList.remove('slide-next', 'slide-prev');
                    if (direction) {
                        void calendarGrid.offsetWidth;
                        calendarGrid.classList.add(direction > 0 ? 'slide-next' : 'slide-prev');
                    }
                }

                function showDateHeading() {
                    document.getElementById('slot-heading').textContent = new Date(slotDateInput.value + 'T00:00').toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric' });
                }

                function changeMonth(step) {
                    calendarMonth = new Date(calendarMonth.getFullYear(), calendarMonth.getMonth() + step, 1);
                    renderCalendar(step);
                }

                document.getElementById('calendar-prev').addEventListener('click', function () { changeMonth(-1); });
                document.getElementById('calendar-next').addEventListener('click', function () { changeMonth(1); });
                calendarGrid.addEventListener('click', function (event) {
                    var button = event.target.closest('button');
                    if (!button || button.disabled) { return; }
                    slotDateInput.value = button.dataset.date;
                    calendarGrid.querySelectorAll('button').forEach(function (other) { other.setAttribute('aria-pressed', String(other === button)); });
                    showDateHeading();
                    loadSlots();
                });

                confirmSlotBtn.addEventListener('click', function () {
                    if (!selectedSlot) { return; }
                    var date = slotDateInput.value;
                    var value = date + 'T' + selectedSlot;
                    datetimeInput.value = value;
                    timeNotice.hidden = true;
                    showChosenDatetime();
                    updateSummary();
                    holdSlot();
                    bootstrap.Modal.getInstance(document.getElementById('timeSlotModal')).hide();
                });

                // Reset slot selection when modal closes
                document.getElementById('timeSlotModal').addEventListener('hidden.bs.modal', function () {
                    selectedSlot = null;
                    confirmSlotBtn.disabled = true;
                });

                servicesModalEl.addEventListener('show.bs.modal', function () {
                    serviceCheckboxes().forEach(function (box) {
                        box.checked = selected.some(function (pick) { return pick.serviceId === Number(box.value); });
                    });
                    filterServices('');
                    updateServicesModalTotal();
                });
                servicesModalEl.addEventListener('change', updateServicesModalTotal);
                serviceFilters.addEventListener('click', function (event) {
                    var button = event.target.closest('button');
                    if (button) { filterServices(button.dataset.category); }
                });
                document.getElementById('confirm-services').addEventListener('click', confirmServices);
                pickedWrap.addEventListener('click', function (event) {
                    var button = event.target.closest('.picked-service-remove');
                    if (button) {
                        selected.splice(Number(button.dataset.index), 1);
                        renderAll();
                    }
                });
                perServiceWrap.addEventListener('click', function (event) {
                    var button = event.target.closest('button[data-index]');
                    if (button) { openStaffModal(Number(button.dataset.index)); }
                });
                staffChoices.addEventListener('click', function (event) {
                    var card = event.target.closest('[data-staff-id]');
                    if (card) { chooseStaff(Number(card.dataset.staffId)); }
                });
                staffModalEl.addEventListener('hidden.bs.modal', function () {
                    var button = perServiceWrap.querySelector('button[data-index="' + staffModalIndex + '"]');
                    if (button) { button.focus(); }
                });
                form.addEventListener('submit', function (event) {
                    // Pressing Enter in a field goes to the review step first
                    if (!reviewModalEl.classList.contains('show')) {
                        event.preventDefault();
                        openReview();
                        return;
                    }
                    confirmBookingBtn.disabled = true;
                    confirmBookingBtn.textContent = 'Sending…';
                });
                document.getElementById('review-booking').addEventListener('click', openReview);

                if (gcashReady) {
                    form.querySelectorAll('input[name="payment_option"]').forEach(function (radio) { radio.addEventListener('change', updateSummary); });
                    referenceInput.addEventListener('input', updateSummary);
                    proofInput.addEventListener('change', function () {
                        var file = proofInput.files[0];
                        var error = '';
                        if (file && ['image/jpeg', 'image/png', 'image/webp'].indexOf(file.type) === -1) { error = 'Please choose a JPG, PNG or WebP image.'; }
                        else if (file && file.size > 5 * 1024 * 1024) { error = 'Please choose an image smaller than 5 MB.'; }
                        if (error) { proofInput.value = ''; file = null; }

                        var preview = document.getElementById('proof-preview');
                        if (preview.src) { URL.revokeObjectURL(preview.src); }
                        if (file) { preview.src = URL.createObjectURL(file); } else { preview.removeAttribute('src'); }
                        preview.hidden = !file;
                        document.getElementById('proof-icon').hidden = Boolean(file);
                        document.getElementById('proof-name').textContent = file ? file.name : 'Upload your GCash receipt';
                        document.getElementById('proof-error').textContent = error;
                        updateSummary();
                    });
                    document.getElementById('copy-gcash').addEventListener('click', function () {
                        var label = this.querySelector('span');
                        var copied = navigator.clipboard ? navigator.clipboard.writeText(this.dataset.number) : Promise.reject();
                        copied.then(function () { label.textContent = 'Copied'; }, function () { label.textContent = 'Copy failed'; });
                        setTimeout(function () { label.textContent = 'Copy'; }, 2000);
                    });
                }

                form.querySelectorAll('[data-stepper]').forEach(function (item) {
                    item.querySelector('button').addEventListener('click', function () {
                        form.querySelector('[data-step="' + item.dataset.stepper + '"]').scrollIntoView({ behavior: 'smooth', block: 'start' });
                    });
                });

                // Restore state after a validation failure
                selected = oldServices.map(function (serviceId, index) {
                    var staffId = oldStaff.length === 1 ? oldStaff[0] : oldStaff[index];
                    return { serviceId: Number(serviceId), staffId: Number(staffId) || null };
                }).filter(function (pick) { return serviceById(pick.serviceId); });
                showChosenDatetime();
                renderAll();

                // Load slots when modal opens
                document.getElementById('timeSlotModal').addEventListener('show.bs.modal', function () {
                    if (datetimeInput.value) { slotDateInput.value = datetimeInput.value.split(/[T ]/)[0]; }
                    var chosen = new Date(slotDateInput.value + 'T00:00');
                    calendarMonth = new Date(chosen.getFullYear(), chosen.getMonth(), 1);
                    renderCalendar(0);
                    showDateHeading();
                    loadSlots();
                });
            })();
        </script>
    @endif
@endpush