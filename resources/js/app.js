/* ------------------------------------------------------------------
 | Small, dependency-free UI helpers for the public site and portals.
 * ------------------------------------------------------------------ */

const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];

/* Generic show/hide: <button data-toggle="id" data-toggle-class="hidden"> */
document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-toggle]');
    if (!toggle) return;

    const target = document.getElementById(toggle.dataset.toggle);
    if (!target) return;

    const hiddenClass = toggle.dataset.toggleClass || 'hidden';
    const isOpen = !target.classList.contains(hiddenClass);
    target.classList.toggle(hiddenClass, isOpen);
    toggle.setAttribute('aria-expanded', String(!isOpen));
});

/* Portal sidebar (mobile slide-in with backdrop) */
const sidebar = $('[data-sidebar]');
const backdrop = $('[data-sidebar-backdrop]');
const setSidebar = (open) => {
    if (!sidebar) return;
    sidebar.classList.toggle('-translate-x-full', !open);
    backdrop?.classList.toggle('hidden', !open);
    document.body.classList.toggle('overflow-hidden', open);
};
document.addEventListener('click', (event) => {
    if (event.target.closest('[data-sidebar-open]')) setSidebar(true);
    if (event.target.closest('[data-sidebar-close]') || event.target === backdrop) setSidebar(false);
});
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') setSidebar(false);
});
if (sidebar) {
    // Phones: close after choosing a page, and swipe left to close.
    sidebar.addEventListener('click', (e) => {
        if (e.target.closest('[data-nav-link]') && !window.matchMedia('(min-width: 64rem)').matches) setSidebar(false);
    });
    let startX = null;
    sidebar.addEventListener('touchstart', (e) => { startX = e.touches[0].clientX; }, { passive: true });
    sidebar.addEventListener('touchend', (e) => {
        if (startX !== null && startX - e.changedTouches[0].clientX > 60) setSidebar(false);
        startX = null;
    }, { passive: true });
    window.matchMedia('(min-width: 64rem)').addEventListener('change', (m) => { if (m.matches) { backdrop?.classList.add('hidden'); document.body.classList.remove('overflow-hidden'); } });
}

/* Confirm before important actions: <form data-confirm="Delete this?"> – a styled dialog instead of the browser box */
const confirmDialog = (() => {
    let dlg = null;
    const build = () => {
        dlg = document.createElement('dialog');
        dlg.className = 'confirm-dialog m-auto w-[min(28rem,calc(100vw-2rem))] rounded-2xl border border-slate-200 bg-white p-0 text-left shadow-2xl';
        dlg.innerHTML = `
            <form method="dialog" class="p-6">
                <div class="flex items-start gap-4">
                    <span class="grid size-11 shrink-0 place-items-center rounded-full" data-c-icon></span>
                    <div class="min-w-0 pt-0.5">
                        <h2 class="font-sans text-base font-semibold text-slate-900" data-c-title>Are you sure?</h2>
                        <p class="mt-1.5 text-sm leading-relaxed text-slate-600" data-c-text></p>
                    </div>
                </div>
                <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <button value="cancel" class="btn-secondary" data-c-cancel>Cancel</button>
                    <button value="ok" class="btn-primary" data-c-ok>Continue</button>
                </div>
            </form>`;
        document.body.appendChild(dlg);
    };
    return (message) => new Promise((resolve) => {
        if (!window.HTMLDialogElement) { resolve(window.confirm(message)); return; }
        if (!dlg) build();
        const danger = /delete|remove|cancel|reject|revoke|suspend|deactivate|reverse|hide|no.?show/i.test(message);
        dlg.querySelector('[data-c-text]').textContent = message;
        dlg.querySelector('[data-c-title]').textContent = danger ? 'Please confirm' : 'Are you sure?';
        const icon = dlg.querySelector('[data-c-icon]');
        icon.className = 'grid size-11 shrink-0 place-items-center rounded-full ' + (danger ? 'bg-rose-100 text-rose-600' : 'bg-brand-100 text-brand-700');
        icon.innerHTML = danger
            ? '<svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4"/><path d="M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>'
            : '<svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>';
        const ok = dlg.querySelector('[data-c-ok]');
        ok.className = danger ? 'btn-danger' : 'btn-primary';
        ok.textContent = danger ? 'Yes, continue' : 'Continue';
        dlg.onclose = () => resolve(dlg.returnValue === 'ok');
        dlg.returnValue = '';
        dlg.showModal();
        ok.focus();
    });
})();
document.addEventListener('submit', (event) => {
    const form = event.target;
    const message = event.submitter?.dataset.confirm || form.dataset.confirm;
    if (!message || form.dataset.confirmed === '1') {
        delete form.dataset.confirmed;
        return;
    }
    event.preventDefault();
    event.stopImmediatePropagation();
    const submitter = event.submitter;
    confirmDialog(message).then((yes) => {
        if (!yes) return;
        form.dataset.confirmed = '1';
        if (form.requestSubmit) form.requestSubmit(submitter && form.contains(submitter) ? submitter : undefined);
        else form.submit();
    });
}, true);

/* Loading state on submit – prevents double bookings/double saves */
document.addEventListener('submit', (event) => {
    if (event.defaultPrevented) return;
    const form = event.target;
    const button = event.submitter || $('button[type="submit"], button:not([type])', form);
    if (!button || button.dataset.noLoading !== undefined) return;

    // Let the browser submit first, then disable (so the button's name/value is still sent).
    setTimeout(() => {
        button.disabled = true;
        button.classList.add('opacity-70', 'cursor-wait');
        if (button.dataset.loadingText) {
            button.dataset.originalHtml = button.innerHTML;
            button.innerHTML = `<svg class="size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" opacity=".25"/><path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg> ${button.dataset.loadingText}`;
        }
    }, 0);
});
// Re-enable buttons if the user comes back with the browser's back button.
window.addEventListener('pageshow', () => {
    $$('button[disabled].cursor-wait').forEach((button) => {
        button.disabled = false;
        button.classList.remove('opacity-70', 'cursor-wait');
        if (button.dataset.originalHtml) button.innerHTML = button.dataset.originalHtml;
    });
});

/* Show / hide password buttons on every password field */
$$('input[type="password"]').forEach((input) => {
    const wrapper = document.createElement('div');
    wrapper.className = 'relative';
    input.parentNode.insertBefore(wrapper, input);
    wrapper.appendChild(input);
    input.classList.add('pr-11');

    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'absolute inset-y-0 right-0 grid w-11 place-items-center text-slate-400 hover:text-slate-700';
    button.setAttribute('aria-label', 'Show password');
    const eye = '<svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>';
    const eyeOff = '<svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M10.7 5.1A10 10 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-2.2 3.2M6.6 6.6C3.6 8.4 2 12 2 12s3.5 7 10 7a9.7 9.7 0 0 0 5.4-1.6"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/><path d="m2 2 20 20"/></svg>';
    button.innerHTML = eye;
    button.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.innerHTML = show ? eyeOff : eye;
        button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });
    wrapper.appendChild(button);
});

/* Image preview for uploads: <input type="file" data-preview="imgId"> */
document.addEventListener('change', (event) => {
    const input = event.target;
    if (!input.matches('input[type="file"][data-preview]')) return;

    const file = input.files?.[0];
    const img = document.getElementById(input.dataset.preview);
    if (!file || !img || !file.type.startsWith('image/')) return;

    img.src = URL.createObjectURL(file);
    img.classList.remove('hidden');
    $(`[data-placeholder-for="${input.dataset.preview}"]`)?.classList.add('hidden');
});

/* Character counters: <textarea data-counter="spanId"> */
document.addEventListener('input', (event) => {
    const field = event.target;
    if (!field.dataset?.counter) return;
    const counter = document.getElementById(field.dataset.counter);
    if (!counter) return;
    counter.textContent = field.value.length;
    counter.parentElement.classList.toggle('text-amber-600', field.value.length > 160);
});

/* Toasts: success fades after 6 s, errors after 12 s; hovering pauses. "Show me" jumps to the first field with an error. */
$$('[data-toast]').forEach((toast) => {
    const life = toast.dataset.toastTone === 'error' ? 12000 : 6000;
    const bar = $('[data-toast-bar]', toast);
    let left = life;
    let started = Date.now();
    let timer = null;
    const close = () => {
        toast.classList.add('opacity-0', '-translate-y-2');
        setTimeout(() => {
            const stack = toast.parentElement;
            toast.remove();
            if (stack && !stack.children.length) stack.remove();
        }, 300);
    };
    const run = () => {
        started = Date.now();
        timer = setTimeout(close, left);
        if (bar) { bar.style.transition = `transform ${left}ms linear`; bar.style.transform = 'scaleX(0)'; }
    };
    const pause = () => {
        clearTimeout(timer);
        left -= Date.now() - started;
        if (bar) { const scale = Math.max(0, left / life); bar.style.transition = 'none'; bar.style.transform = `scaleX(${scale})`; }
    };
    toast.addEventListener('mouseenter', pause);
    toast.addEventListener('mouseleave', run);
    $('[data-toast-close]', toast)?.addEventListener('click', close);
    $('[data-toast-jump]', toast)?.addEventListener('click', () => {
        const field = $('.input-error, [aria-invalid="true"]') || $('.field-error');
        if (!field) return;
        field.closest('details')?.setAttribute('open', '');
        field.scrollIntoView({ behavior: 'smooth', block: 'center' });
        field.classList.add('field-flash');
        setTimeout(() => field.classList.remove('field-flash'), 1700);
        if (field.matches('input, select, textarea')) setTimeout(() => field.focus({ preventScroll: true }), 400);
    });
    requestAnimationFrame(run);
});

/* Thin loading bar while the next page loads */
(() => {
    const bar = document.createElement('div');
    bar.className = 'page-progress';
    bar.setAttribute('aria-hidden', 'true');
    document.body.appendChild(bar);
    const start = () => { bar.classList.remove('is-loading'); void bar.offsetWidth; bar.classList.add('is-loading'); };
    document.addEventListener('click', (e) => {
        const a = e.target.closest('a[href]');
        if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        if (a.target === '_blank' || a.hasAttribute('download') || a.getAttribute('href').startsWith('#') || a.protocol.startsWith('javascript')) return;
        if (a.origin !== location.origin || (a.pathname === location.pathname && a.search === location.search && a.hash)) return;
        start();
    });
    document.addEventListener('submit', (e) => {
        if (e.defaultPrevented || e.target.method === 'dialog' || e.target.target === '_blank') return;
        if (e.target.matches('[data-checkin-form]')) return; // handled by fetch
        start();
    });
    window.addEventListener('pageshow', () => bar.classList.remove('is-loading'));
})();

/* Portal header shadow once the page scrolls */
(() => {
    const ph = $('[data-portal-header]');
    if (!ph) return;
    const onScroll = () => ph.classList.toggle('shadow-sm', window.scrollY > 4);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
})();

/* Public header gets a shadow once you scroll */
const header = $('[data-elevate]');
if (header) {
    const onScroll = () => header.classList.toggle('shadow-md', window.scrollY > 8);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
}

/* Booking form: in person vs video, and only show services/clinicians that fit */
const bookingForm = $('[data-mode-picker]')?.closest('form');
if (bookingForm) {
    const serviceSelect = $('#service_id', bookingForm);
    const doctorSelect = $('#doctor_id', bookingForm);
    const videoPanel = $('[data-video-only]', bookingForm);

    const isVideo = () => $('input[name="mode"]:checked', bookingForm)?.value === 'telepsychiatry';
    const doctorHint = $('[data-doctor-hint]', bookingForm);
    // Snapshot of every clinician, taken once, so the list can be rebuilt for each service.
    const allDoctors = [...(doctorSelect?.options ?? [])].filter((o) => o.value).map((o) => ({
        value: o.value,
        label: o.text.trim(),
        services: (o.dataset.services || '').split(',').filter(Boolean),
        video: o.dataset.video === '1',
        offers: (() => { try { return JSON.parse(o.dataset.offers || '{}'); } catch (e) { return {}; } })(),
        avail: o.dataset.avail || 'null',
        availText: o.dataset.availText || '',
    }));
    const availLine = $('[data-doctor-avail]', bookingForm);
    const showAvail = () => {
        if (!availLine) return;
        const opt = doctorSelect?.selectedOptions?.[0];
        const text = opt?.value ? (opt.dataset.availText || '') : '';
        availLine.textContent = text ? `Available: ${text}` : '';
        availLine.classList.toggle('hidden', !text);
    };
    doctorSelect?.addEventListener('change', showAvail);
    // Does this clinician see the chosen service in the chosen mode (their own visit format)?
    const formatOk = (d, serviceId, video) => {
        const f = serviceId ? (d.offers[serviceId]?.format || 'both') : 'both';
        return f === 'both' || (f === 'online' ? video : !video);
    };
    const feeText = (d, serviceId) => {
        const fee = serviceId ? d.offers[serviceId]?.fee : null;
        return fee != null && fee !== '' ? ` · KSh ${Math.round(fee).toLocaleString('en-KE')}` : '';
    };

    const apply = () => {
        const video = isVideo();
        videoPanel?.classList.toggle('hidden', !video);

        // Services: hide in-person-only ones for video.
        [...(serviceSelect?.options ?? [])].forEach((option) => {
            if (!option.value) return;
            const ok = !video || option.dataset.video === '1';
            option.hidden = !ok;
            option.disabled = !ok;
            if (!ok && option.selected) serviceSelect.value = '';
        });

        // Clinicians: only those attached to the chosen service (and offering video if video was chosen).
        // The list is rebuilt rather than hiding options, because some browsers ignore hidden <option>s.
        if (doctorSelect) {
            const serviceId = serviceSelect?.value;
            const current = doctorSelect.value;
            const matches = allDoctors.filter((d) =>
                (!serviceId || d.services.includes(serviceId)) && (!video || d.video) && formatOk(d, serviceId, video));

            doctorSelect.innerHTML = '';
            doctorSelect.append(new Option(matches.length ? 'Any available clinician' : 'Any available clinician – we’ll assign one', ''));
            matches.forEach((d) => {
                const option = new Option(d.label + feeText(d, serviceId), d.value);
                option.dataset.services = d.services.join(',');
                option.dataset.video = d.video ? '1' : '0';
                option.dataset.offers = JSON.stringify(d.offers);
                option.dataset.avail = d.avail;
                option.dataset.availText = d.availText;
                doctorSelect.append(option);
            });
            doctorSelect.value = matches.some((d) => d.value === current) ? current : '';

            if (doctorHint) {
                const name = serviceSelect?.selectedOptions[0]?.text?.replace(/ \(.*\)$/, '');
                doctorHint.textContent = !serviceId
                    ? ''
                    : matches.length
                        ? `${matches.length} clinician${matches.length === 1 ? '' : 's'} ${matches.length === 1 ? 'offers' : 'offer'} ${name}${video ? ' by video' : ''}.`
                        : `No clinician is listed for ${name}${video ? ' by video' : ''} yet – we’ll assign the right person for you.`;
            }

            // Let the calendar know the clinician may have changed.
            doctorSelect.dispatchEvent(new Event('change', { bubbles: true }));
        }
    };

    bookingForm.addEventListener('change', (event) => {
        if (event.target.matches('input[name="mode"], #service_id')) apply();
    });
    apply();
}

/* Staff form: show the role picker only for "Clinic staff" */
$$('[data-toggle-role]').forEach((radio) => {
    radio.addEventListener('change', () => {
        document.getElementById('role-picker')?.classList.toggle('hidden', radio.value === 'admin' && radio.checked);
    });
});

/* Roles form: select all / per-group toggles and a live counter */
const matrix = $('[data-permission-matrix]');
if (matrix) {
    const boxes = () => $$('input[data-permission]', matrix);
    const refresh = () => {
        $('[data-permission-count]', matrix).textContent = boxes().filter((b) => b.checked).length;
        $$('[data-permission-group]', matrix).forEach((group) => {
            const items = $$('input[data-permission]', group);
            const toggle = $('[data-permission-group-toggle]', group);
            const checked = items.filter((b) => b.checked).length;
            toggle.checked = checked === items.length;
            toggle.indeterminate = checked > 0 && checked < items.length;
        });
    };
    const setAll = (value) => { boxes().forEach((b) => { b.checked = value; }); refresh(); };

    $('[data-permission-all]', matrix)?.addEventListener('click', () => setAll(true));
    $('[data-permission-none]', matrix)?.addEventListener('click', () => setAll(false));
    matrix.addEventListener('change', (event) => {
        if (event.target.matches('[data-permission-group-toggle]')) {
            const group = event.target.closest('[data-permission-group]');
            $$('input[data-permission]', group).forEach((b) => { b.checked = event.target.checked; });
        }
        refresh();
    });
    refresh();
}

/* Staff appointment form: show video-link fields only for video visits */
$$('[data-mode-select]').forEach((select) => {
    const fields = $('[data-video-fields]', select.closest('form'));
    select.addEventListener('change', () => fields?.classList.toggle('hidden', select.value !== 'telepsychiatry'));
});

/* Copy-to-clipboard buttons: <button data-copy="text"> */
document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-copy]');
    if (!button) return;
    try {
        await navigator.clipboard.writeText(button.dataset.copy);
        const original = button.textContent;
        button.textContent = 'Copied ✓';
        setTimeout(() => { button.textContent = original; }, 1800);
    } catch {
        window.prompt('Copy this link:', button.dataset.copy);
    }
});

/* Payment page: show the phone field only for M-Pesa and update the button text */
const payForm = $('[data-pay-form]');
if (payForm) {
    const button = $('[data-pay-button]', payForm);
    const mpesaFields = $('[data-mpesa-fields]', payForm);
    payForm.addEventListener('change', (event) => {
        if (!event.target.matches('[data-pay-method]')) return;
        const mpesa = event.target.value === 'mpesa';
        mpesaFields?.classList.toggle('hidden', !mpesa);
        if (button) button.textContent = button.dataset[`label${event.target.value.charAt(0).toUpperCase()}${event.target.value.slice(1)}`] || button.dataset.labelCash;
    });
}

/* M-Pesa waiting page: poll until paid / failed */
const waiting = $('[data-payment-waiting]');
if (waiting) {
    const show = (state, message) => {
        $$('[data-state]', waiting).forEach((el) => {
            if (el.dataset.state !== 'slow') el.classList.toggle('hidden', el.dataset.state !== state);
        });
        const box = $(`[data-state="${state}"] [data-message]`, waiting);
        if (box && message) box.textContent = message;
    };
    const started = Date.now();
    const poll = async () => {
        try {
            const res = await fetch(waiting.dataset.statusUrl, { headers: { Accept: 'application/json' } });
            const data = await res.json();
            if (data.status === 'paid') {
                show('paid', data.message);
                setTimeout(() => { window.location.href = waiting.dataset.doneUrl; }, 2500);
                return;
            }
            if (data.status === 'failed' || data.status === 'cancelled') {
                show('failed', data.message);
                $('[data-state="slow"]', waiting)?.classList.add('hidden');
                return;
            }
            $('[data-state="waiting"] [data-message]', waiting).textContent = data.message;
        } catch {
            // network blip – keep polling
        }
        if (Date.now() - started > 45000) $('[data-state="slow"]', waiting)?.classList.remove('hidden');
        if (Date.now() - started < 5 * 60 * 1000) setTimeout(poll, 4000);
    };
    setTimeout(poll, 4000);
}

/* Self-assessment form: progress bar */
const screeningForm = $('[data-screening-form]');
if (screeningForm) {
    const questions = $$('[data-question]', screeningForm);
    const update = () => {
        const answered = questions.filter((q) => $('input:checked', q)).length;
        $('[data-answered]', screeningForm).textContent = answered;
        $('[data-progress]', screeningForm).style.width = `${(answered / questions.length) * 100}%`;
    };
    screeningForm.addEventListener('change', (event) => {
        update();
        // Gently move to the next question on phones.
        const current = event.target.closest('[data-question]');
        const next = current && questions[questions.indexOf(current) + 1];
        if (next && window.innerWidth < 768 && !$('input:checked', next)) {
            setTimeout(() => next.scrollIntoView({ behavior: 'smooth', block: 'center' }), 150);
        }
    });
    update();
}

/* Booking calendar: open days and sessions with places left (Admin → Clinic schedule) */
const calendar = $('[data-booking-calendar]');
if (calendar) {
    const days = JSON.parse(calendar.dataset.availability || '{}');
    const dateInput = $('[data-date-input]', calendar);
    const sessionInput = $('[data-session-input]', calendar);
    const grid = $('[data-cal-grid]', calendar);
    const title = $('[data-cal-title]', calendar);
    const list = $('[data-sessions]', calendar);
    const listTitle = $('[data-sessions-title]', calendar);
    const form = calendar.closest('form');
    const dates = Object.keys(days).sort();
    const first = new Date(`${dates[0]}T00:00:00`);
    const last = new Date(`${dates[dates.length - 1]}T00:00:00`);
    let view = new Date((dateInput.value ? new Date(`${dateInput.value}T00:00:00`) : first).getFullYear(), (dateInput.value ? new Date(`${dateInput.value}T00:00:00`) : first).getMonth(), 1);

    const mode = () => $('input[name="mode"]:checked', form)?.value || 'in_person';
    const iso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    const serviceId = () => Number($('#service_id', form)?.value || 0);
    const doctorId = () => Number($('#doctor_id', form)?.value || 0);
    const express = () => !!$('[data-express-toggle]', form)?.checked;
    const sessionsFor = (key) => (days[key]?.sessions || []).filter((s) =>
        (s.mode === 'all' || s.mode === mode())
        && (!serviceId() || !s.services.length || s.services.includes(serviceId()))
        && (!doctorId() || !s.doctors.length || s.doctors.includes(doctorId()))
        && doctorFits(key, s));
    // The chosen clinician's own weekly hours and dates off (Clinician portal → Availability).
    function doctorFits(key, s) {
        const opt = $('#doctor_id', form)?.selectedOptions?.[0];
        if (!opt || !opt.value) return true;
        let a = null;
        try { a = JSON.parse(opt.dataset.avail || 'null'); } catch (e) { a = null; }
        if (!a) return true;
        if ((a.off || []).includes(key)) return false;
        const wd = new Date(`${key}T00:00:00`).getDay() || 7;
        if (!(a.days || []).includes(wd)) return false;
        if (a.from && a.to && s.start && s.end && !(s.start < a.to && s.end > a.from)) return false;
        return true;
    }
    // Past/full rules are relaxed for Express (VIP) bookings when the clinic allows it.
    const isPast = (s) => (express() ? s.pastExpress : s.past);
    const canTakeFull = (key) => days[key]?.overbooking || (express() && days[key]?.expressBypass);

    // A day's status for the current visit type: open / few / full / closed
    const dayState = (key) => {
        const day = days[key];
        if (!day || !day.open) return 'closed';
        const sessions = sessionsFor(key).filter((s) => !isPast(s));
        if (!sessions.length) return 'closed';
        const bookable = sessions.filter((s) => !s.full);
        if (!bookable.length) return canTakeFull(key) ? 'full-allowed' : 'full';
        const few = bookable.every((s) => s.left !== null && s.left <= 2) || (day.dayLeft !== null && day.dayLeft <= 2);
        return few ? 'few' : 'open';
    };

    const renderSessions = () => {
        const key = dateInput.value;
        if (!key || !days[key]) {
            listTitle.textContent = 'Choose a day first';
            return;
        }
        const date = new Date(`${key}T00:00:00`);
        listTitle.textContent = date.toLocaleDateString(undefined, { weekday: 'long', day: 'numeric', month: 'long' });
        const sessions = sessionsFor(key);
        if (!sessions.length) {
            list.innerHTML = '<p class="rounded-xl bg-slate-50 p-4 text-sm text-slate-500">No sessions on this day for this service or type of visit. Please pick another day.</p>';
            sessionInput.value = '';
            return;
        }
        const allowOver = canTakeFull(key);
        list.innerHTML = sessions.map((s) => {
            const unavailable = isPast(s) || (s.full && !allowOver);
            const note = isPast(s) ? 'Too soon to book online'
                : s.full ? (express() && days[key].expressBypass ? '⚡ Priority place available' : allowOver ? 'Fully booked – you can still request; we’ll try to fit you in' : 'Full')
                : s.left === null ? 'Places available'
                : `${s.left} place${s.left === 1 ? '' : 's'} left`;
            const tone = unavailable ? 'text-slate-400' : s.full ? 'text-amber-700' : (s.left !== null && s.left <= 2 ? 'text-amber-700' : 'text-emerald-700');
            return `<label class="flex items-center justify-between gap-3 rounded-xl border px-4 py-3 transition ${unavailable ? 'cursor-not-allowed border-slate-200 bg-slate-50 opacity-60' : 'cursor-pointer border-slate-300 bg-white hover:border-brand-300 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50 has-[:checked]:ring-4 has-[:checked]:ring-brand-100'}">
                <span class="flex items-center gap-3">
                    <input type="radio" name="_session" value="${s.key}" class="accent-brand-700" ${unavailable ? 'disabled' : ''} ${sessionInput.value === s.key && !unavailable ? 'checked' : ''}>
                    <span><span class="block font-medium text-slate-900">${s.name}</span><span class="block text-xs text-slate-500">${s.hours}${s.doctorNames.length ? ` · with ${s.doctorNames.join(', ')}` : ''}</span></span>
                </span>
                <span class="text-right text-xs font-medium ${tone}">${note}</span>
            </label>`;
        }).join('');
        if (!sessions.some((s) => s.key === sessionInput.value && !(isPast(s) || (s.full && !allowOver)))) sessionInput.value = '';
    };

    const renderMonth = () => {
        title.textContent = view.toLocaleDateString(undefined, { month: 'long', year: 'numeric' });
        const start = new Date(view);
        const offset = (start.getDay() + 6) % 7; // Monday first
        const cells = [];
        for (let i = 0; i < offset; i++) cells.push('<span></span>');
        const month = view.getMonth();
        for (let d = new Date(view); d.getMonth() === month; d.setDate(d.getDate() + 1)) {
            const key = iso(d);
            const inRange = d >= first && d <= last;
            const state = inRange ? dayState(key) : 'closed';
            const selectable = ['open', 'few', 'full-allowed'].includes(state);
            const dot = { open: 'bg-emerald-500', few: 'bg-amber-500', 'full-allowed': 'bg-amber-500' }[state] || 'bg-transparent';
            const selected = dateInput.value === key;
            cells.push(`<button type="button" data-day="${key}" ${selectable ? '' : 'disabled'} title="${!inRange ? '' : (days[key]?.reason || (state === 'full' ? 'Fully booked' : ''))}"
                class="flex aspect-square flex-col items-center justify-center rounded-lg text-sm transition ${selected ? 'bg-brand-700 font-semibold text-white' : selectable ? 'text-slate-800 hover:bg-brand-50' : 'cursor-not-allowed text-slate-300 line-through decoration-slate-200'}">
                ${d.getDate()}<span class="mt-0.5 size-1.5 rounded-full ${selected ? 'bg-white' : dot}"></span></button>`);
        }
        grid.innerHTML = cells.join('');
        $('[data-cal-prev]', calendar).disabled = view <= new Date(first.getFullYear(), first.getMonth(), 1);
        $('[data-cal-next]', calendar).disabled = new Date(view.getFullYear(), view.getMonth() + 1, 1) > last;
    };

    grid.addEventListener('click', (event) => {
        const btn = event.target.closest('[data-day]');
        if (!btn || btn.disabled) return;
        dateInput.value = btn.dataset.day;
        renderMonth();
        renderSessions();
    });
    list.addEventListener('change', (event) => {
        if (event.target.name === '_session') sessionInput.value = event.target.value;
    });
    $('[data-cal-prev]', calendar).addEventListener('click', () => { view.setMonth(view.getMonth() - 1); renderMonth(); });
    $('[data-cal-next]', calendar).addEventListener('click', () => { view.setMonth(view.getMonth() + 1); renderMonth(); });
    form.addEventListener('change', (event) => {
        if (event.target.name === 'mode' || event.target.id === 'service_id' || event.target.id === 'doctor_id' || event.target.matches('[data-express-toggle]')) {
            if (dateInput.value && !['open', 'few', 'full-allowed'].includes(dayState(dateInput.value))) {
                dateInput.value = '';
                sessionInput.value = '';
            }
            renderMonth();
            renderSessions();
        }
    });
    form.addEventListener('submit', (event) => {
        if (!dateInput.value || !sessionInput.value) {
            event.preventDefault();
            event.stopImmediatePropagation();
            listTitle.scrollIntoView({ behavior: 'smooth', block: 'center' });
            listTitle.classList.add('text-rose-600');
            listTitle.textContent = !dateInput.value ? 'Please choose a day on the calendar' : 'Please choose a session';
        }
    }, true);

    renderMonth();
    renderSessions();
}

/* Booking form: Express price for the chosen service */
const expressBox = $('[data-express-box]');
if (expressBox) {
    const bookingFormEl = expressBox.closest('form');
    const toggle = $('[data-express-toggle]', expressBox);
    const price = $('[data-express-price]', expressBox);
    const unavailable = $('[data-express-unavailable]', expressBox);
    const original = price.textContent;
    const update = () => {
        const option = $('#service_id', bookingFormEl)?.selectedOptions[0];
        if (!option || !option.value) {
            price.textContent = original;
            toggle.disabled = false;
            unavailable.classList.add('hidden');
            return;
        }
        const extra = option.dataset.express;
        if (extra === '' || extra === undefined) {
            toggle.checked = false;
            toggle.disabled = true;
            unavailable.classList.remove('hidden');
            price.textContent = '—';
        } else {
            toggle.disabled = false;
            unavailable.classList.add('hidden');
            const cur = original.trim().split(' ')[1] || 'KES';
            price.textContent = `+ ${cur} ${Number(extra).toLocaleString()}`;
        }
    };
    bookingFormEl.addEventListener('change', (event) => { if (event.target.id === 'service_id') update(); });
    update();
}

/* ---------- Confirm date & time: slots for the chosen day (patient's session first) ---------- */
document.querySelectorAll('[data-confirm-time]').forEach((box) => {
    const dateInput = box.querySelector('[data-confirm-date]');
    const select = box.querySelector('[data-confirm-select]');
    let slots = {};
    let busy = {};
    try { slots = JSON.parse(box.dataset.slots || '{}'); } catch (e) { /* ignore */ }
    try { busy = JSON.parse(box.dataset.busy || '{}'); } catch (e) { /* ignore */ }
    let selected = box.dataset.selected || '';
    const prefSession = box.dataset.preferredSession || '';
    const prefDate = box.dataset.preferredDate || '';

    const isoWeekday = (value) => {
        const d = new Date(value + 'T00:00:00');
        if (isNaN(d)) return null;
        return d.getDay() === 0 ? 7 : d.getDay();
    };

    const fmt = (hhmm) => {
        const [h, m] = hhmm.split(':').map(Number);
        const hr = ((h + 11) % 12) + 1;
        return `${hr}:${String(m).padStart(2, '0')} ${h < 12 ? 'am' : 'pm'}`;
    };

    const rebuild = (pickSessionStart) => {
        const wd = isoWeekday(dateInput.value);
        const groups = (wd && slots[wd]) ? slots[wd] : [];
        const taken = busy[dateInput.value] || [];
        select.innerHTML = '<option value="">Choose a time…</option>';
        let found = false;
        let firstOfPreferred = null;

        groups.forEach((g) => {
            if (!g.times.length) return;
            const og = document.createElement('optgroup');
            const isPref = g.key === prefSession && dateInput.value === prefDate;
            og.label = g.label + (isPref ? ' — patient’s choice' : '');
            g.times.forEach(([value, label]) => {
                const o = document.createElement('option');
                o.value = value;
                o.textContent = label + (taken.includes(value) ? ' (you have a booking)' : '');
                if (value === selected) { o.selected = true; found = true; }
                og.appendChild(o);
                if (isPref && firstOfPreferred === null) firstOfPreferred = value;
            });
            select.appendChild(og);
        });

        // Keep an existing choice that isn't on today's list.
        if (selected && !found && !pickSessionStart) {
            const o = new Option(fmt(selected), selected, true, true);
            select.insertBefore(o, select.options[1] || null);
            found = true;
        }

        if (found) {
            // keep the time already chosen
        } else if (pickSessionStart && firstOfPreferred) {
            select.value = firstOfPreferred;
        } else if (pickSessionStart) {
            // Different day: default to the start of that day's first session.
            const firstSession = groups.find((g) => g.key !== '_other' && g.times.length);
            if (firstSession) select.value = firstSession.times[0][0];
        }
        selected = select.value;
    };

    select.addEventListener('change', () => { selected = select.value; });
    dateInput.addEventListener('change', () => rebuild(true));
    rebuild(false);
});

/* ---------- Clerking: ICD-11 search (filters as you type) and chosen diagnoses ---------- */
const dxList = document.querySelector('[data-dx-list]');
const icdBox = document.querySelector('[data-icd-search]');
if (dxList && icdBox) {
    let icd = [];
    try { icd = JSON.parse(document.getElementById('icd11-data')?.textContent || '[]'); } catch (e) { /* ignore */ }

    const input = icdBox.querySelector('[data-icd-input]');
    const panel = icdBox.querySelector('[data-icd-results]');
    const template = document.querySelector('[data-dx-template]');
    const empty = document.querySelector('[data-dx-empty]');
    const MAX = 8;
    let results = [];
    let active = -1;

    const esc = (t) => String(t).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const mark = (text, terms) => {
        let out = esc(text);
        terms.forEach((t) => {
            if (t.length < 2) return;
            out = out.replace(new RegExp(`(${t.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`, 'ig'), '<mark class="rounded bg-amber-100 px-0.5 text-inherit">$1</mark>');
        });
        return out;
    };

    const chosenCodes = () => [...dxList.querySelectorAll('[data-dx-code]')].map((i) => i.value.toUpperCase()).filter(Boolean);

    // Score: code prefix > name starts with > word starts with > contains > keyword.
    const search = (q) => {
        const terms = q.toLowerCase().split(/\s+/).filter(Boolean);
        if (!terms.length) return [];
        const taken = chosenCodes();
        return icd.map((item) => {
            const code = item.c.toLowerCase();
            const name = item.n.toLowerCase();
            const hay = `${code} ${name} ${item.k} ${item.g}`.toLowerCase();
            if (!terms.every((t) => hay.includes(t))) return null;
            let score = 0;
            const first = terms[0];
            if (code.startsWith(first)) score += 100;
            if (name.startsWith(first)) score += 60;
            if (new RegExp(`\\b${first.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}`).test(name)) score += 30;
            if (name.includes(first)) score += 15;
            if (item.k.includes(first)) score += 10;
            return { item, score, taken: taken.includes(item.c.toUpperCase()) };
        }).filter(Boolean).sort((a, b) => b.score - a.score || a.item.c.localeCompare(b.item.c)).slice(0, MAX);
    };

    const close = () => {
        panel.classList.add('hidden');
        input.setAttribute('aria-expanded', 'false');
        active = -1;
    };

    const render = () => {
        const q = input.value.trim();
        if (q.length < 2) { close(); return; }
        results = search(q);
        const terms = q.split(/\s+/);
        let html = '';
        if (results.length) {
            html += results.map((r, i) => `
                <button type="button" role="option" data-icd-index="${i}" ${r.taken ? 'disabled' : ''}
                    class="flex w-full items-start gap-3 rounded-xl px-3 py-2.5 text-left text-sm transition hover:bg-brand-50 disabled:cursor-default disabled:opacity-50 disabled:hover:bg-transparent" aria-selected="false">
                    <span class="mt-0.5 shrink-0 rounded-md bg-slate-100 px-1.5 py-0.5 font-mono text-xs font-semibold text-slate-700">${mark(r.item.c, terms)}</span>
                    <span class="min-w-0 flex-1">
                        <span class="block font-medium text-slate-900">${mark(r.item.n, terms)}</span>
                        <span class="block text-xs text-slate-500">${esc(r.item.g)}${r.taken ? ' · already added' : ''}</span>
                    </span>
                </button>`).join('');
        } else {
            html += `<p class="px-3 py-3 text-sm text-slate-500">No ICD-11 match for “${esc(q)}”.</p>`;
        }
        html += `
            <button type="button" data-icd-free class="mt-1 flex w-full items-center gap-2 rounded-xl border-t border-slate-100 px-3 py-2.5 text-left text-sm text-brand-700 hover:bg-brand-50">
                <span class="text-lg leading-none">+</span> Add “${esc(q)}” as free-text diagnosis
            </button>`;
        panel.innerHTML = html;
        panel.classList.remove('hidden');
        input.setAttribute('aria-expanded', 'true');
        active = results.findIndex((r) => !r.taken);
        highlight();
    };

    const options = () => [...panel.querySelectorAll('[data-icd-index]:not([disabled]), [data-icd-free]')];
    const highlight = () => {
        options().forEach((el, i) => {
            const on = i === active;
            el.classList.toggle('bg-brand-50', on);
            el.setAttribute('aria-selected', on ? 'true' : 'false');
            if (on) el.scrollIntoView({ block: 'nearest' });
        });
    };

    const reindex = () => {
        const rows = dxList.querySelectorAll('[data-dx-row]');
        rows.forEach((row, i) => {
            row.querySelectorAll('[name^="diagnoses["]').forEach((el) => {
                el.name = el.name.replace(/^diagnoses\[[^\]]*\]/, `diagnoses[${i}]`);
            });
        });
        empty?.classList.toggle('hidden', rows.length > 0);
    };

    const addDiagnosis = (code, name) => {
        const frag = template.content.cloneNode(true);
        const row = frag.querySelector('[data-dx-row]');
        row.querySelector('[data-dx-code]').value = code;
        row.querySelector('[data-dx-name]').value = name;
        const label = row.querySelector('[data-dx-code-label]');
        label.textContent = code || 'Free text';
        label.className = code
            ? 'shrink-0 rounded-lg px-2 py-1 font-mono text-xs font-semibold bg-brand-50 text-brand-800'
            : 'shrink-0 rounded-lg px-2 py-1 font-mono text-xs font-semibold bg-slate-100 text-slate-500';
        // First diagnosis is the primary one.
        if (!dxList.querySelector('[data-dx-row]')) row.querySelector('[data-dx-type]').value = 'primary';
        dxList.appendChild(row);
        reindex();
        row.classList.add('ring-2', 'ring-brand-200');
        setTimeout(() => row.classList.remove('ring-2', 'ring-brand-200'), 900);
        clerkingDirty();
        input.value = '';
        close();
        input.focus();
    };

    const choose = (el) => {
        if (!el) return;
        if (el.hasAttribute('data-icd-free')) {
            addDiagnosis('', input.value.trim());
        } else {
            const r = results[parseInt(el.dataset.icdIndex, 10)];
            if (r && !r.taken) addDiagnosis(r.item.c, r.item.n);
        }
    };

    input.addEventListener('input', render);
    input.addEventListener('focus', render);
    input.addEventListener('keydown', (e) => {
        const opts = options();
        if (e.key === 'ArrowDown') { e.preventDefault(); if (panel.classList.contains('hidden')) render(); active = Math.min(active + 1, opts.length - 1); highlight(); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); active = Math.max(active - 1, 0); highlight(); }
        else if (e.key === 'Enter') { e.preventDefault(); if (!panel.classList.contains('hidden')) choose(opts[active] || opts[opts.length - 1]); }
        else if (e.key === 'Escape') { close(); }
    });
    panel.addEventListener('mousedown', (e) => e.preventDefault()); // keep focus in the box
    panel.addEventListener('click', (e) => choose(e.target.closest('[data-icd-index], [data-icd-free]')));
    document.addEventListener('click', (e) => { if (!icdBox.contains(e.target)) close(); });

    dxList.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-dx-remove]');
        if (!btn) return;
        const row = btn.closest('[data-dx-row]');
        const wasPrimary = row.querySelector('[data-dx-type]')?.value === 'primary';
        row.remove();
        if (wasPrimary) {
            const first = dxList.querySelector('[data-dx-type]');
            if (first) first.value = 'primary';
        }
        reindex();
        clerkingDirty();
    });

    // Only one primary diagnosis.
    dxList.addEventListener('change', (e) => {
        if (e.target.matches('[data-dx-type]') && e.target.value === 'primary') {
            dxList.querySelectorAll('[data-dx-type]').forEach((s) => { if (s !== e.target) s.value = 'secondary'; });
        }
    });

    reindex();
}

/* Warn before leaving a clerking form with unsaved changes. */
var clerkingIsDirty = false;
function clerkingDirty() { clerkingIsDirty = true; }
const clerkingForm = document.querySelector('[data-clerking-form]');
if (clerkingForm) {
    clerkingForm.addEventListener('input', (e) => { if (!e.target.matches('[data-icd-input]')) clerkingDirty(); });
    clerkingForm.addEventListener('submit', () => { clerkingIsDirty = false; });
    // Enter in a one-line field (ICD search, medicine…) must not submit the long form by accident.
    clerkingForm.addEventListener('keydown', (e) => { if (e.key === 'Enter' && e.target.matches('input')) e.preventDefault(); });
    window.addEventListener('beforeunload', (e) => {
        if (clerkingIsDirty) { e.preventDefault(); e.returnValue = ''; }
    });
}

/* ---------- Triage: BMI, abnormal vitals, flags that raise the category ---------- */
const triageForm = document.querySelector('[data-triage-form]');
if (triageForm) {
    const ranges = {
        bp_systolic: [90, 159], bp_diastolic: [60, 99], pulse: [50, 110], temperature: [35.5, 37.9],
        resp_rate: [10, 24], spo2: [94, 100], blood_sugar: [4, 11.1],
    };
    const bmiBox = triageForm.querySelector('[data-bmi]');
    const warning = triageForm.querySelector('[data-level-warning]');
    const names = { 1: 'Emergency', 2: 'Urgent', 3: 'Semi-urgent', 4: 'Routine' };

    const check = () => {
        triageForm.querySelectorAll('[data-vital]').forEach((input) => {
            const r = ranges[input.dataset.vital];
            const v = parseFloat(input.value);
            const bad = r && !isNaN(v) && (v < r[0] || v > r[1]);
            input.classList.toggle('border-rose-400', !!bad);
            input.classList.toggle('bg-rose-50', !!bad);
        });

        const w = parseFloat(triageForm.querySelector('[name="weight_kg"]')?.value);
        const h = parseFloat(triageForm.querySelector('[name="height_cm"]')?.value) / 100;
        if (bmiBox) bmiBox.textContent = (w > 0 && h > 0) ? (w / (h * h)).toFixed(1) : '—';

        // Highest urgency the ticked flags allow.
        let max = 4;
        let because = '';
        triageForm.querySelectorAll('[data-flag-max]:checked').forEach((cb) => {
            const m = parseInt(cb.dataset.flagMax, 10);
            if (m && m < max) { max = m; because = cb.closest('label').textContent.trim(); }
        });
        const chosen = triageForm.querySelector('[name="level"]:checked');
        if (warning) {
            if (max < 4 && chosen && parseInt(chosen.value, 10) > max) {
                warning.textContent = `“${because}” is ticked, so this will be saved as at least ${names[max]}.`;
                warning.classList.remove('hidden');
            } else {
                warning.classList.add('hidden');
            }
        }
    };

    triageForm.addEventListener('input', check);
    triageForm.addEventListener('change', (e) => {
        // Ticking a serious flag pre-selects the matching category.
        if (e.target.matches('[data-flag-max]') && e.target.checked) {
            const m = parseInt(e.target.dataset.flagMax, 10);
            const chosen = triageForm.querySelector('[name="level"]:checked');
            if (m && (!chosen || parseInt(chosen.value, 10) > m)) {
                const radio = triageForm.querySelector(`[name="level"][value="${m}"]`);
                if (radio) radio.checked = true;
            }
        }
        check();
    });
    check();
}

/* ---------- Clerking: prescription rows ---------- */
const rxList = document.querySelector('[data-rx-list]');
if (rxList) {
    const tpl = document.querySelector('[data-rx-template]');
    const emptyNote = document.querySelector('[data-rx-empty]');
    const reindexRx = () => {
        const rows = rxList.querySelectorAll('[data-rx-row]');
        rows.forEach((row, i) => row.querySelectorAll('[name^="prescriptions["]').forEach((el) => {
            el.name = el.name.replace(/^prescriptions\[[^\]]*\]/, `prescriptions[${i}]`);
        }));
        emptyNote?.classList.toggle('hidden', rows.length > 0);
    };
    document.querySelector('[data-rx-add]')?.addEventListener('click', () => {
        const row = tpl.content.cloneNode(true).querySelector('[data-rx-row]');
        rxList.appendChild(row);
        reindexRx();
        clerkingDirty();
        row.querySelector('[data-suggest-input]')?.focus();
    });
    rxList.addEventListener('click', (e) => {
        if (!e.target.closest('[data-rx-remove]')) return;
        e.target.closest('[data-rx-row]').remove();
        reindexRx();
        clerkingDirty();
    });
    reindexRx();
}

/* Follow-up quick picks (1 week, 2 weeks…) */
document.querySelectorAll('[data-fu-days]').forEach((btn) => btn.addEventListener('click', () => {
    const input = document.getElementById('follow_up_on');
    if (!input) return;
    const d = new Date();
    d.setDate(d.getDate() + parseInt(btn.dataset.fuDays, 10));
    input.value = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    input.dispatchEvent(new Event('input', { bubbles: true }));
}));

/* ---------- Simple type-ahead: <div data-suggest="json-script-id"> with an input and a panel ---------- */
(() => {
    const cache = {};
    const listFor = (id) => {
        if (!cache[id]) {
            try { cache[id] = JSON.parse(document.getElementById(id)?.textContent || '[]'); } catch (e) { cache[id] = []; }
        }
        return cache[id];
    };
    const escHtml = (t) => String(t).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const closeAll = (except) => document.querySelectorAll('[data-suggest-panel]').forEach((p) => { if (p !== except) p.classList.add('hidden'); });

    const show = (wrap) => {
        const input = wrap.querySelector('[data-suggest-input]');
        const panel = wrap.querySelector('[data-suggest-panel]');
        const q = input.value.trim().toLowerCase();
        if (q.length < 2) { panel.classList.add('hidden'); return; }
        const hits = listFor(wrap.dataset.suggest)
            .filter((v) => v.toLowerCase().includes(q))
            .sort((a, b) => (b.toLowerCase().startsWith(q) - a.toLowerCase().startsWith(q)) || a.localeCompare(b))
            .slice(0, 8);
        if (!hits.length || (hits.length === 1 && hits[0].toLowerCase() === q)) { panel.classList.add('hidden'); return; }
        panel.innerHTML = hits.map((v, i) => {
            const at = v.toLowerCase().indexOf(q);
            const html = escHtml(v.slice(0, at)) + '<mark class="rounded bg-amber-100 px-0.5 text-inherit">' + escHtml(v.slice(at, at + q.length)) + '</mark>' + escHtml(v.slice(at + q.length));
            return `<button type="button" data-suggest-value="${escHtml(v)}" class="block w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-brand-50 ${i === 0 ? 'bg-brand-50' : ''}">${html}</button>`;
        }).join('');
        closeAll(panel);
        panel.classList.remove('hidden');
        panel.dataset.active = '0';
    };

    document.addEventListener('input', (e) => {
        const wrap = e.target.closest('[data-suggest]');
        if (wrap && e.target.matches('[data-suggest-input]')) show(wrap);
    });
    document.addEventListener('keydown', (e) => {
        const wrap = e.target.closest?.('[data-suggest]');
        if (!wrap || !e.target.matches('[data-suggest-input]')) return;
        const panel = wrap.querySelector('[data-suggest-panel]');
        if (panel.classList.contains('hidden')) return;
        const items = [...panel.querySelectorAll('[data-suggest-value]')];
        let i = parseInt(panel.dataset.active || '0', 10);
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            i = e.key === 'ArrowDown' ? Math.min(i + 1, items.length - 1) : Math.max(i - 1, 0);
            items.forEach((el, n) => el.classList.toggle('bg-brand-50', n === i));
            panel.dataset.active = String(i);
        } else if (e.key === 'Enter') {
            e.preventDefault();
            items[i]?.click();
        } else if (e.key === 'Escape') {
            panel.classList.add('hidden');
        }
    });
    document.addEventListener('mousedown', (e) => {
        const item = e.target.closest('[data-suggest-value]');
        if (item) {
            e.preventDefault();
            const wrap = item.closest('[data-suggest]');
            const input = wrap.querySelector('[data-suggest-input]');
            input.value = item.dataset.suggestValue;
            wrap.querySelector('[data-suggest-panel]').classList.add('hidden');
            input.dispatchEvent(new Event('change', { bubbles: true }));
            input.closest('[data-rx-row]')?.querySelector('[name$="[dose]"]')?.focus();
            return;
        }
        if (!e.target.closest('[data-suggest]')) closeAll();
    });
    document.addEventListener('click', (e) => {
        const item = e.target.closest('[data-suggest-value]');
        if (item) item.dispatchEvent(new MouseEvent('mousedown', { bubbles: true }));
    });
})();

/* ---------- Simple tabs: [data-tabs] > [data-tab=x] buttons, [data-tab-panel=x] panels ---------- */
document.querySelectorAll('[data-tabs]').forEach((box) => {
    box.querySelectorAll('[data-tab]').forEach((btn) => btn.addEventListener('click', () => {
        box.querySelectorAll('[data-tab]').forEach((b) => {
            const on = b === btn;
            b.classList.toggle('bg-white', on);
            b.classList.toggle('shadow-sm', on);
            b.classList.toggle('text-slate-900', on);
            b.classList.toggle('text-slate-600', !on);
        });
        box.querySelectorAll('[data-tab-panel]').forEach((p) => p.classList.toggle('hidden', p.dataset.tabPanel !== btn.dataset.tab));
    }));
});

/* ---------- Prescribing from clinic stock ---------- */
(() => {
    const stockEl = document.getElementById('stock-data');
    if (!stockEl) return;
    let stock = [];
    let names = [];
    try { stock = JSON.parse(stockEl.textContent || '[]'); } catch (e) { /* ignore */ }
    try { names = JSON.parse(document.getElementById('drug-data')?.textContent || '[]'); } catch (e) { /* ignore */ }
    const byId = Object.fromEntries(stock.map((s) => [String(s.id), s]));
    const stockedDrugs = new Set(stock.map((s) => s.drug.toLowerCase()));
    const esc = (t) => String(t ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const fmt = (n) => Number(n).toLocaleString();

    const badgeHtml = (s) => {
        if (s.stock <= 0) return '<span class="rounded-full bg-rose-50 px-2 py-0.5 text-[11px] font-semibold text-rose-700 ring-1 ring-inset ring-rose-600/20">Out of stock</span>';
        if (s.status === 'low') return `<span class="rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-800 ring-1 ring-inset ring-amber-600/20">Low · ${fmt(s.stock)} ${esc(s.unit)}</span>`;
        return `<span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">${fmt(s.stock)} ${esc(s.unit)}</span>`;
    };

    const refresh = (row) => {
        const id = row.querySelector('[data-rx-medicine]').value;
        const s = byId[id];
        const box = row.querySelector('[data-rx-stock]');
        const note = row.querySelector('[data-rx-note]');
        const disp = row.querySelector('[data-rx-dispense]');
        const qty = row.querySelector('[data-rx-qty]');
        if (!s) {
            box.classList.add('hidden');
            if (disp) disp.checked = false;
            const typed = row.querySelector('[data-rx-drug-input]').value.trim();
            note.classList.toggle('hidden', !typed);
            note.className = typed ? 'mt-1.5 text-xs text-slate-500' : 'mt-1.5 hidden text-xs';
            note.textContent = typed ? 'Not from clinic stock – printed for the patient to get from a pharmacy.' : '';
            return;
        }
        box.classList.remove('hidden');
        row.querySelector('[data-rx-stock-badge]').innerHTML = 'Clinic stock: ' + badgeHtml(s);
        row.querySelector('[data-rx-unit]').textContent = s.unit;
        disp.disabled = s.stock <= 0;
        if (s.stock <= 0) disp.checked = false;

        const q = parseInt(qty.value, 10);
        let msg = '';
        let tone = 'text-slate-500';
        if (s.stock <= 0) {
            msg = 'Out of stock – it will be prescribed and printed, but nothing is taken from stock.';
            tone = 'text-rose-700';
        } else if (disp.checked && q > s.stock) {
            msg = `Only ${fmt(s.stock)} ${s.unit} in stock – it will be prescribed and printed, but not given from stock.`;
            tone = 'text-amber-700';
        } else if (disp.checked && !q) {
            msg = 'Enter the quantity to give from stock.';
            tone = 'text-amber-700';
        } else if (disp.checked && q) {
            msg = `${fmt(q)} ${s.unit} will be withdrawn from stock when you sign.`;
            tone = 'text-emerald-700';
        }
        note.className = `mt-1.5 text-xs ${tone}` + (msg ? '' : ' hidden');
        note.textContent = msg;
    };

    const close = (panel) => panel?.classList.add('hidden');

    const render = (wrap) => {
        const input = wrap.querySelector('[data-rx-drug-input]');
        const panel = wrap.querySelector('[data-rx-drug-panel]');
        const q = input.value.trim().toLowerCase();
        if (q.length < 2) { close(panel); return; }
        const inStock = stock
            .filter((s) => `${s.name} ${s.g ?? ''} ${s.cat ?? ''}`.toLowerCase().includes(q))
            .sort((a, b) => (b.name.toLowerCase().startsWith(q) - a.name.toLowerCase().startsWith(q)) || (b.stock > 0) - (a.stock > 0) || a.name.localeCompare(b.name))
            .slice(0, 8);
        const other = names.filter((n) => n.toLowerCase().includes(q) && !stockedDrugs.has(n.toLowerCase())).slice(0, 4);
        let html = '';
        if (inStock.length) {
            html += '<p class="px-3 pb-1 pt-2 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Clinic stock</p>';
            html += inStock.map((s) => `
                <button type="button" data-rx-pick="${s.id}" class="flex w-full items-center justify-between gap-3 rounded-lg px-3 py-2 text-left text-sm hover:bg-brand-50">
                    <span class="min-w-0"><span class="block truncate font-medium text-slate-900">${esc(s.name)}</span><span class="block truncate text-xs text-slate-500">${esc(s.form)}${s.cat ? ' · ' + esc(s.cat) : ''}</span></span>
                    ${badgeHtml(s)}
                </button>`).join('');
        }
        if (other.length) {
            html += '<p class="px-3 pb-1 pt-2 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Not stocked – prescribe only</p>';
            html += other.map((n) => `<button type="button" data-rx-name="${esc(n)}" class="block w-full rounded-lg px-3 py-2 text-left text-sm text-slate-700 hover:bg-brand-50">${esc(n)}</button>`).join('');
        }
        if (!html) html = `<p class="px-3 py-2.5 text-sm text-slate-500">No match – “${esc(input.value.trim())}” will be prescribed as typed (not from stock).</p>`;
        panel.innerHTML = html;
        panel.classList.remove('hidden');
    };

    document.addEventListener('input', (e) => {
        if (e.target.matches('[data-rx-drug-input]')) {
            const row = e.target.closest('[data-rx-row]');
            const idInput = row.querySelector('[data-rx-medicine]');
            const s = byId[idInput.value];
            if (s && e.target.value.trim() !== s.name) idInput.value = ''; // typed something else – no longer the stock item
            render(e.target.closest('[data-rx-drug]'));
            refresh(row);
        }
        if (e.target.matches('[data-rx-qty]')) refresh(e.target.closest('[data-rx-row]'));
    });
    document.addEventListener('change', (e) => {
        if (e.target.matches('[data-rx-dispense]')) refresh(e.target.closest('[data-rx-row]'));
    });
    document.addEventListener('mousedown', (e) => {
        const pick = e.target.closest('[data-rx-pick], [data-rx-name]');
        if (pick) {
            e.preventDefault();
            const row = pick.closest('[data-rx-row]');
            const input = row.querySelector('[data-rx-drug-input]');
            const dose = row.querySelector('[name$="[dose]"]');
            if (pick.dataset.rxPick) {
                const s = byId[pick.dataset.rxPick];
                input.value = s.name;
                row.querySelector('[data-rx-medicine]').value = s.id;
                if (dose && !dose.value && s.strength) dose.value = s.strength;
                const disp = row.querySelector('[data-rx-dispense]');
                disp.checked = s.stock > 0;
                close(row.querySelector('[data-rx-drug-panel]'));
                refresh(row);
                row.querySelector(s.stock > 0 ? '[data-rx-qty]' : '[name$="[dose]"]')?.focus();
            } else {
                input.value = pick.dataset.rxName;
                row.querySelector('[data-rx-medicine]').value = '';
                close(row.querySelector('[data-rx-drug-panel]'));
                refresh(row);
                dose?.focus();
            }
            typeof clerkingDirty === 'function' && clerkingDirty();
            return;
        }
        if (!e.target.closest('[data-rx-drug]')) document.querySelectorAll('[data-rx-drug-panel]').forEach(close);
    });
    document.addEventListener('keydown', (e) => {
        if (!e.target.matches('[data-rx-drug-input]')) return;
        const panel = e.target.closest('[data-rx-drug]').querySelector('[data-rx-drug-panel]');
        const items = [...panel.querySelectorAll('[data-rx-pick], [data-rx-name]')];
        if (panel.classList.contains('hidden') || !items.length) return;
        let i = items.findIndex((el) => el.classList.contains('bg-brand-50'));
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            i = e.key === 'ArrowDown' ? Math.min(i + 1, items.length - 1) : Math.max(i - 1, 0);
            items.forEach((el, n) => el.classList.toggle('bg-brand-50', n === i));
            items[i].scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'Enter') {
            e.preventDefault();
            (items[i] || items[0]).dispatchEvent(new MouseEvent('mousedown', { bubbles: true }));
        } else if (e.key === 'Escape') {
            close(panel);
        }
    });

    // New rows get initialised when added; existing rows now.
    document.querySelectorAll('[data-rx-row]').forEach(refresh);
    new MutationObserver((muts) => muts.forEach((m) => m.addedNodes.forEach((n) => {
        if (n.nodeType === 1 && n.matches('[data-rx-row]')) refresh(n);
    }))).observe(document.querySelector('[data-rx-list]') || document.body, { childList: true });
})();

/* ---------- Searchable combo box: <div data-combo="json-id" [data-combo-add="category"]> ---------- */
document.querySelectorAll('[data-combo]').forEach((wrap) => {
    const input = wrap.querySelector('[data-combo-input]');
    const panel = wrap.querySelector('[data-combo-panel]');
    let list = [];
    try { list = JSON.parse(document.getElementById(wrap.dataset.combo)?.textContent || '[]'); } catch (e) { /* ignore */ }
    const noun = wrap.dataset.comboAdd || '';
    const esc = (t) => String(t).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    let active = 0;

    const items = () => [...panel.querySelectorAll('[data-combo-value]')];
    const paint = () => items().forEach((el, i) => el.classList.toggle('bg-brand-50', i === active));

    const render = () => {
        const q = input.value.trim().toLowerCase();
        const hits = list.filter((v) => v.toLowerCase().includes(q))
            .sort((a, b) => (b.toLowerCase().startsWith(q) - a.toLowerCase().startsWith(q)) || a.localeCompare(b));
        const exact = list.some((v) => v.toLowerCase() === q);
        let html = hits.map((v) => {
            const at = q ? v.toLowerCase().indexOf(q) : -1;
            const label = at < 0 ? esc(v) : esc(v.slice(0, at)) + '<mark class="rounded bg-amber-100 px-0.5 text-inherit">' + esc(v.slice(at, at + q.length)) + '</mark>' + esc(v.slice(at + q.length));
            const chosen = v.toLowerCase() === q;
            return `<button type="button" data-combo-value="${esc(v)}" class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm hover:bg-brand-50">${label}${chosen ? '<span class="text-brand-600">✓</span>' : ''}</button>`;
        }).join('');
        if (noun && q && !exact) {
            html += `<button type="button" data-combo-value="${esc(input.value.trim())}" data-combo-new class="mt-1 flex w-full items-center gap-2 rounded-lg border-t border-slate-100 px-3 py-2 text-left text-sm font-medium text-brand-700 hover:bg-brand-50"><span class="grid size-5 place-items-center rounded bg-brand-100 text-xs">+</span> Add “${esc(input.value.trim())}” as a new ${esc(noun)}</button>`;
        }
        if (!html) html = '<p class="px-3 py-2 text-sm text-slate-500">No match.</p>';
        panel.innerHTML = html;
        panel.classList.remove('hidden');
        active = 0;
        paint();
    };

    const choose = (el) => {
        if (!el) return;
        input.value = el.dataset.comboValue;
        if (el.hasAttribute('data-combo-new') && !list.includes(input.value)) list.push(input.value);
        panel.classList.add('hidden');
        input.dispatchEvent(new Event('change', { bubbles: true }));
    };

    input.addEventListener('focus', render);
    input.addEventListener('input', render);
    input.addEventListener('keydown', (e) => {
        if (panel.classList.contains('hidden')) return;
        const all = items();
        if (e.key === 'ArrowDown') { e.preventDefault(); active = Math.min(active + 1, all.length - 1); paint(); all[active]?.scrollIntoView({ block: 'nearest' }); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); active = Math.max(active - 1, 0); paint(); all[active]?.scrollIntoView({ block: 'nearest' }); }
        else if (e.key === 'Enter' && all.length) { e.preventDefault(); choose(all[active]); }
        else if (e.key === 'Escape') { panel.classList.add('hidden'); }
    });
    panel.addEventListener('mousedown', (e) => { e.preventDefault(); choose(e.target.closest('[data-combo-value]')); });
    document.addEventListener('click', (e) => { if (!wrap.contains(e.target)) panel.classList.add('hidden'); });
});

/* ---------- Live list filter: <input data-list-filter="#list"> over <li data-filter-text> ---------- */
document.querySelectorAll('[data-list-filter]').forEach((input) => {
    const list = document.querySelector(input.dataset.listFilter);
    if (!list) return;
    const count = document.querySelector('[data-list-count]');
    const empty = list.querySelector('[data-list-empty]');
    input.addEventListener('input', () => {
        const terms = input.value.toLowerCase().split(/\s+/).filter(Boolean);
        let shown = 0;
        list.querySelectorAll('[data-filter-text]').forEach((li) => {
            const ok = terms.every((t) => li.dataset.filterText.includes(t));
            li.classList.toggle('hidden', !ok);
            if (ok) shown++;
        });
        if (count) count.textContent = shown;
        empty?.classList.toggle('hidden', shown > 0);
    });
});

/* ---------- Licence upload: file name, days-left hint, and reading the dates with AI ---------- */
document.querySelectorAll('[data-license-reader]').forEach((box) => {
    const url = box.dataset.licenseReader;
    const fileInput = box.querySelector('[data-license-input]');
    const nameEl = box.querySelector('[data-license-filename]');
    const status = box.querySelector('[data-license-status]');
    const token = box.querySelector('[data-license-token]');
    const issued = box.querySelector('[data-license-issued]');
    const expires = box.querySelector('[data-license-expires]');
    const number = box.querySelector('[data-license-number]');
    const daysEl = box.querySelector('[data-license-days]');
    const form = box.closest('form');

    const say = (html, tone) => {
        status.className = 'rounded-xl px-4 py-3 text-sm ' + ({
            info: 'bg-sky-50 text-sky-900', ok: 'bg-emerald-50 text-emerald-900', warn: 'bg-amber-50 text-amber-900',
        }[tone] || 'bg-slate-50 text-slate-700');
        status.innerHTML = html;
    };

    const showDays = () => {
        if (!daysEl || !expires.value) { if (daysEl) daysEl.textContent = ''; return; }
        const today = new Date(); today.setHours(0, 0, 0, 0);
        const diff = Math.round((new Date(expires.value + 'T00:00:00') - today) / 86400000);
        daysEl.className = 'text-xs ' + (diff < 0 ? 'text-rose-700 font-medium' : diff <= 30 ? 'text-amber-700' : 'text-slate-500');
        daysEl.textContent = diff < 0 ? `This licence expired ${-diff} day(s) ago – upload the renewed one.` : `Valid for ${diff} more day(s).`;
    };
    expires?.addEventListener('change', showDays);
    showDays();

    const flash = (el) => { if (!el) return; el.classList.add('ring-2', 'ring-emerald-300', 'bg-emerald-50'); setTimeout(() => el.classList.remove('ring-2', 'ring-emerald-300', 'bg-emerald-50'), 2500); };

    fileInput?.addEventListener('change', async () => {
        const file = fileInput.files[0];
        if (!file) return;
        nameEl.textContent = file.name;
        token.value = '';
        if (!url) return; // automatic reading not set up
        if (file.size > 5 * 1024 * 1024) { say('This file is larger than 5 MB – please upload a smaller copy.', 'warn'); return; }

        say('<span class="inline-flex items-center gap-2"><svg class="size-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" opacity=".25"/><path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3"/></svg> Reading the dates from your licence…</span>', 'info');
        const data = new FormData();
        data.append('license_file', file);
        data.append('_token', form.querySelector('[name="_token"]')?.value || document.querySelector('meta[name="csrf-token"]')?.content || '');
        try {
            const res = await fetch(url, { method: 'POST', body: data, headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            const json = await res.json().catch(() => ({}));
            if (res.status === 422) { status.className = 'rounded-xl px-4 py-3 text-sm bg-amber-50 text-amber-900'; status.textContent = Object.values(json.errors || {}).flat()[0] || 'Please check the file.'; return; }
            if (res.status === 429) { say('Too many tries – please type the dates from your licence.', 'warn'); return; }
            if (!res.ok || !json.reading) { status.className = 'rounded-xl px-4 py-3 text-sm bg-amber-50 text-amber-900'; status.textContent = json.message || 'We couldn’t read this copy – please type the dates.'; return; }
            const r = json.reading;
            if (r.issued_on) { issued.value = r.issued_on; flash(issued); }
            if (r.expires_on) { expires.value = r.expires_on; flash(expires); showDays(); }
            if (r.license_number && number && !number.value) { number.value = r.license_number; flash(number); }
            token.value = json.token || '';
            const fmt = (d) => d ? new Date(d + 'T00:00:00').toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' }) : '—';
            const clean = (t) => String(t ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
            say(`<strong>${json.ok ? '✓ ' : ''}${clean(json.message)}</strong>` + (json.ok ? `<span class="mt-1 block text-xs">Activation ${fmt(r.issued_on)} · Expiry ${fmt(r.expires_on)}${r.license_number ? ' · No. ' + clean(r.license_number) : ''}. You can change anything that’s wrong.</span>` : ''), json.ok && r.confidence === 'high' ? 'ok' : 'warn');
        } catch (e) {
            say('We couldn’t read this copy automatically – please type the dates from your licence.', 'warn');
        }
    });
});

/* ---------- Child clerking: BMI from weight/height, clearing grid rows ---------- */
(() => {
    const w = document.querySelector('[data-child-field="weight"]');
    const h = document.querySelector('[data-child-field="height"]');
    const bmi = document.querySelector('[data-child-field="bmi"]');
    if (w && h && bmi) {
        const calc = () => {
            const kg = parseFloat(w.value);
            const m = parseFloat(h.value) / 100;
            bmi.value = kg > 0 && m > 0 ? (kg / (m * m)).toFixed(1) : '';
        };
        w.addEventListener('input', calc);
        h.addEventListener('input', calc);
        calc();
    }
    document.querySelectorAll('[data-grid-clear]').forEach((btn) => btn.addEventListener('click', () => {
        btn.parentElement.querySelectorAll('input[type="radio"]').forEach((r) => { r.checked = false; });
        typeof clerkingDirty === 'function' && clerkingDirty();
    }));
})();

/* ---------- Virtual waiting room: live position, chime when called ---------- */
(() => {
    const room = document.querySelector('[data-waiting-room]');
    if (!room) return;
    const url = room.dataset.statusUrl;
    let lastState = null;
    let flashTimer = null;
    const baseTitle = document.title;

    const chime = () => {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            [0, 0.25, 0.5].forEach((t, i) => {
                const o = ctx.createOscillator();
                const g = ctx.createGain();
                o.frequency.value = [660, 880, 990][i];
                g.gain.setValueAtTime(0.0001, ctx.currentTime + t);
                g.gain.exponentialRampToValueAtTime(0.3, ctx.currentTime + t + 0.02);
                g.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + t + 0.4);
                o.connect(g).connect(ctx.destination);
                o.start(ctx.currentTime + t);
                o.stop(ctx.currentTime + t + 0.45);
            });
        } catch (e) { /* audio blocked */ }
        navigator.vibrate?.([300, 150, 300, 150, 600]);
        clearInterval(flashTimer);
        let on = false;
        flashTimer = setInterval(() => { document.title = (on = !on) ? '🔔 It’s your turn!' : baseTitle; }, 1000);
        if ('Notification' in window && Notification.permission === 'granted') {
            new Notification('It’s your turn', { body: 'Your doctor is ready to see you now.' });
        }
    };

    const render = (s) => {
        const state = ['called', 'waiting', 'not_checked_in'].includes(s.state) ? s.state : 'done';
        room.querySelectorAll('[data-state]').forEach((el) => el.classList.toggle('hidden', el.dataset.state !== state));
        const pos = room.querySelector('[data-position]');
        if (pos) pos.textContent = s.position ?? '–';
        const wait = room.querySelector('[data-wait]');
        if (wait) wait.textContent = (s.position === 1 ? 'You’re next. ' : '') + (s.wait_minutes !== null && s.wait_minutes !== undefined ? `About ${s.wait_minutes} min.` : '');
        const join = room.querySelector('[data-join]');
        if (join) { join.classList.toggle('hidden', !s.join_url); if (s.join_url) join.href = s.join_url; }
        room.querySelector('[data-no-link]')?.classList.toggle('hidden', !!s.join_url);
        const pw = room.querySelector('[data-password]');
        if (pw) pw.textContent = s.password ? `Passcode: ${s.password}` : '';
        room.querySelector('[data-checkin-form]')?.classList.toggle('hidden', !s.can_check_in);
        room.querySelector('[data-checkin-later]')?.classList.toggle('hidden', !!s.can_check_in);
        const doneText = room.querySelector('[data-done-text]');
        if (doneText && state === 'done') doneText.textContent = s.state === 'done' ? 'Your consultation is complete. Thank you!' : (s.state === 'pending' ? 'Your appointment is not confirmed yet – we’ll send the time soon.' : 'This appointment is no longer active.');
        if (state === 'called' && lastState !== null && lastState !== 'called') chime();
        if (state !== 'called') { clearInterval(flashTimer); document.title = baseTitle; }
        lastState = state;
    };

    const poll = async () => {
        try {
            const res = await fetch(url, { headers: { Accept: 'application/json' }, cache: 'no-store' });
            if (res.ok) render(await res.json());
        } catch (e) { /* offline – try again */ }
    };

    room.querySelector('[data-checkin-form]')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        if ('Notification' in window && Notification.permission === 'default') Notification.requestPermission();
        const form = e.currentTarget;
        try {
            const res = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
            if (res.ok) render(await res.json());
        } catch (err) { form.submit(); }
    });

    lastState = room.querySelector('[data-state]:not(.hidden)')?.dataset.state ?? null;
    setInterval(poll, 10000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) poll(); });
})();

/* ---------- Doctor queue board: refresh every 20 s (pauses while you're typing or a menu is open) ---------- */
(() => {
    const board = document.querySelector('[data-queue-board]');
    if (!board) return;
    setInterval(async () => {
        if (document.hidden || board.contains(document.activeElement) && document.activeElement.matches('input, textarea, select')) return;
        if (board.querySelector('details[open]')) return;
        try {
            const res = await fetch(board.dataset.url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, cache: 'no-store' });
            if (res.ok) board.innerHTML = await res.text();
        } catch (e) { /* ignore */ }
    }, 20000);
})();

/* ---------- Portal sidebar: foldable groups, search, mini rail, tooltips, account menu ---------- */
(() => {
    const aside = document.querySelector('[data-sidebar]');
    if (!aside) return;
    const store = {
        get: (k) => { try { return localStorage.getItem(k); } catch (e) { return null; } },
        set: (k, v) => { try { localStorage.setItem(k, v); } catch (e) { /* private mode */ } },
    };
    const groups = [...aside.querySelectorAll('[data-nav-group]')];
    const search = aside.querySelector('[data-nav-search]');
    const empty = aside.querySelector('[data-nav-empty]');
    const tip = document.querySelector('[data-nav-tooltip]');
    const isMini = () => document.documentElement.classList.contains('sidebar-mini') && window.matchMedia('(min-width: 64rem)').matches;

    const setOpen = (g, open, remember = true) => {
        const items = g.querySelector('[data-nav-items]');
        const btn = g.querySelector('[data-nav-toggle]');
        items?.classList.toggle('hidden', !open);
        btn?.setAttribute('aria-expanded', open ? 'true' : 'false');
        g.querySelector('[data-nav-chevron]')?.classList.toggle('rotate-90', open);
        g.querySelector('[data-group-badge]')?.classList.toggle('hidden', open);
        if (remember) store.set('pa.nav.' + g.dataset.navGroup, open ? '1' : '0');
    };

    // Restore folded/unfolded groups (the group with the current page always opens).
    groups.forEach((g) => {
        const saved = store.get('pa.nav.' + g.dataset.navGroup);
        if (saved !== null && !g.hasAttribute('data-has-active')) setOpen(g, saved === '1', false);
        g.querySelector('[data-nav-toggle]')?.addEventListener('click', () => {
            const open = g.querySelector('[data-nav-toggle]').getAttribute('aria-expanded') !== 'true';
            setOpen(g, open);
        });
    });

    // Keep the current page visible in a long menu.
    const navEl = aside.querySelector('[data-nav]');
    const current = navEl?.querySelector('[aria-current="page"]');
    if (navEl && current) {
        const top = current.getBoundingClientRect().top - navEl.getBoundingClientRect().top + navEl.scrollTop;
        if (top > navEl.clientHeight - 60) navEl.scrollTop = top - navEl.clientHeight / 2;
    }

    // Search the menu (arrow keys move through the results, Enter opens one).
    let cursor = -1;
    const visibleLinks = () => groups.flatMap((g) => [...g.querySelectorAll('[data-nav-row]:not(.hidden) [data-nav-link]')]);
    const highlight = (i) => {
        const links = visibleLinks();
        links.forEach((a) => a.classList.remove('ring-2', 'ring-brand-300', 'bg-white/10'));
        cursor = links.length ? (i + links.length) % links.length : -1;
        if (cursor >= 0) {
            links[cursor].classList.add('ring-2', 'ring-brand-300', 'bg-white/10');
            const nav = aside.querySelector('[data-nav]');
            const r = links[cursor].getBoundingClientRect(); const n = nav.getBoundingClientRect();
            if (r.top < n.top) nav.scrollTop -= n.top - r.top + 8; else if (r.bottom > n.bottom) nav.scrollTop += r.bottom - n.bottom + 8;
        }
    };
    const filter = () => {
        const q = (search?.value || '').trim().toLowerCase();
        let shown = 0;
        groups.forEach((g) => {
            let any = false;
            g.querySelectorAll('[data-nav-row]').forEach((row) => {
                const a = row.querySelector('[data-nav-link]');
                const hit = !q || q.split(/\s+/).every((t) => a.dataset.search.includes(t));
                row.classList.toggle('hidden', !hit);
                if (hit) { any = true; shown++; }
            });
            g.querySelectorAll('[data-nav-children]').forEach((box) => {
                box.classList.toggle('hidden', !box.querySelector('[data-nav-row]:not(.hidden)'));
            });
            g.classList.toggle('hidden', !any);
            if (q) {
                g.querySelector('[data-nav-items]')?.classList.toggle('hidden', !any);
            } else {
                // back to the remembered state
                const saved = store.get('pa.nav.' + g.dataset.navGroup);
                const open = g.hasAttribute('data-has-active') || (saved !== null ? saved === '1' : g.dataset.defaultOpen === '1');
                setOpen(g, open, false);
            }
        });
        aside.querySelector('[data-pinned]')?.classList.toggle('hidden', !!q || !pins().length);
        empty?.classList.toggle('hidden', shown > 0);
        highlight(q ? 0 : -1);
        if (!q) visibleLinks().forEach((a) => a.classList.remove('ring-2', 'ring-brand-300', 'bg-white/10'));
    };
    search?.addEventListener('input', filter);
    search?.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            highlight(cursor + (e.key === 'ArrowDown' ? 1 : -1));
        } else if (e.key === 'Enter') {
            const target = visibleLinks()[Math.max(0, cursor)];
            if (target) { e.preventDefault(); window.location = target.href; }
        } else if (e.key === 'Escape') {
            search.value = ''; filter(); search.blur();
        }
    });

    // Pinned links (saved in this browser).
    const pinBox = aside.querySelector('[data-pinned]');
    const pinItems = aside.querySelector('[data-pinned-items]');
    const pins = () => { try { return JSON.parse(store.get('pa.nav.pins') || '[]'); } catch (e) { return []; } };
    const renderPins = () => {
        if (!pinBox || !pinItems) return;
        const list = pins().filter((id) => aside.querySelector('[data-nav-group] [data-pin-id="' + CSS.escape(id) + '"]'));
        pinItems.innerHTML = '';
        list.forEach((id) => {
            const row = aside.querySelector('[data-nav-group] [data-pin-id="' + CSS.escape(id) + '"]').closest('[data-nav-row]');
            const copy = row.cloneNode(true);
            copy.querySelector('[data-nav-link]').classList.remove('py-1.5', 'text-[13px]', 'hidden');
            copy.querySelector('[data-nav-link]').classList.add('py-2');
            copy.classList.remove('hidden');
            copy.dataset.pinnedCopy = '1';
            pinItems.appendChild(copy);
        });
        aside.querySelectorAll('[data-pin-toggle]').forEach((b) => {
            const id = b.closest('[data-nav-row]').querySelector('[data-nav-link]').dataset.pinId;
            const on = list.includes(id);
            b.classList.toggle('text-amber-300', on);
            b.classList.toggle('opacity-100', on);
            b.setAttribute('aria-pressed', on ? 'true' : 'false');
            b.title = on ? 'Unpin' : 'Pin to the top';
        });
        pinBox.classList.toggle('hidden', !list.length || !!(search && search.value.trim()));
    };
    aside.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-pin-toggle]');
        if (!btn) return;
        e.preventDefault();
        const id = btn.closest('[data-nav-row]').querySelector('[data-nav-link]').dataset.pinId;
        const list = pins();
        const next = list.includes(id) ? list.filter((x) => x !== id) : [...list, id].slice(-8);
        store.set('pa.nav.pins', JSON.stringify(next));
        renderPins();
    });
    renderPins();

    // Mini rail (desktop).
    const setMini = (on) => {
        document.documentElement.classList.toggle('sidebar-mini', on);
        store.set('pa.sidebar.mini', on ? '1' : '0');
        aside.querySelectorAll('[data-mini-label]').forEach((el) => { el.textContent = on ? 'Expand menu' : 'Collapse menu'; });
        aside.querySelector('[data-sidebar-head] [data-sidebar-mini]')?.setAttribute('aria-label', on ? 'Expand menu' : 'Collapse menu');
        tip?.classList.add('hidden');
    };
    aside.querySelectorAll('[data-sidebar-mini]').forEach((b) => b.addEventListener('click', () => setMini(!document.documentElement.classList.contains('sidebar-mini'))));
    if (document.documentElement.classList.contains('sidebar-mini')) setMini(true);

    // Keyboard: "/" focuses the menu search, "[" toggles the rail.
    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k' && search) {
            e.preventDefault();
            if (isMini()) setMini(false);
            if (!window.matchMedia('(min-width: 64rem)').matches) document.querySelector('[data-sidebar-open]')?.click();
            search.focus();
            search.select();
            return;
        }
        if (e.target.closest('input, textarea, select, [contenteditable="true"]') || e.metaKey || e.ctrlKey || e.altKey) return;
        if (e.key === '/' && search) {
            e.preventDefault();
            if (isMini()) setMini(false);
            search.focus();
        } else if (e.key === '[' && window.matchMedia('(min-width: 64rem)').matches) {
            setMini(!document.documentElement.classList.contains('sidebar-mini'));
        }
    });

    // Tooltips for the icon-only rail (delegated, so pinned copies get them too).
    const showTip = (a) => {
        if (!isMini() || !tip) return;
        const r = a.getBoundingClientRect();
        tip.textContent = a.dataset.label + (a.querySelector('[data-mini-dot]') ? ' •' : '');
        tip.style.left = (r.right + 10) + 'px';
        tip.style.top = (r.top + r.height / 2) + 'px';
        tip.style.transform = 'translateY(-50%)';
        tip.classList.remove('hidden');
    };
    aside.addEventListener('mouseover', (e) => { const a = e.target.closest('[data-nav-link]'); if (a) showTip(a); });
    aside.addEventListener('mouseout', (e) => { if (e.target.closest('[data-nav-link]')) tip?.classList.add('hidden'); });
    aside.addEventListener('focusin', (e) => { const a = e.target.closest('[data-nav-link]'); if (a) showTip(a); });
    aside.addEventListener('focusout', () => tip?.classList.add('hidden'));
    aside.querySelector('[data-nav]')?.addEventListener('scroll', () => tip?.classList.add('hidden'));

    // Account menu.
    const accBtn = aside.querySelector('[data-account-toggle]');
    const accMenu = aside.querySelector('[data-account-menu]');
    accBtn?.addEventListener('click', (e) => {
        e.stopPropagation();
        const open = accMenu.classList.contains('hidden');
        accMenu.classList.toggle('hidden', !open);
        accBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    document.addEventListener('click', (e) => {
        if (accMenu && !accMenu.contains(e.target) && !accBtn.contains(e.target)) {
            accMenu.classList.add('hidden');
            accBtn.setAttribute('aria-expanded', 'false');
        }
    });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') accMenu?.classList.add('hidden'); });
})();

/* ---------- Clerking form preview: "Try filling it in" unlocks the read-only preview (nothing is saved) ---------- */
(() => {
    const btn = document.querySelector('[data-preview-try]');
    const fs = document.querySelector('[data-preview-fieldset]');
    if (!btn || !fs) return;
    btn.addEventListener('click', () => {
        const unlock = fs.disabled;
        fs.disabled = !unlock;
        btn.querySelector('span').textContent = unlock ? 'Back to read-only' : 'Try filling it in';
        const note = document.querySelector('[data-preview-note]');
        if (note) note.innerHTML = unlock
            ? '<strong>Practice mode</strong> – type, tick and search freely. Nothing is saved; reload the page to clear it.'
            : 'This is read-only. Click <strong>Try filling it in</strong> to type and tick things – nothing is saved.';
    });
})();

/* ---------- Clerking form builder ---------- */
(() => {
    const root = document.querySelector('[data-builder]');
    const dataEl = document.getElementById('builder-data');
    if (!root || !dataEl) return;
    const cfg = JSON.parse(dataEl.textContent);
    const state = cfg.old && cfg.old.sections ? cfg.old : cfg.definition;
    state.sections = state.sections || [];
    const open = new Set();
    let dirty = false;
    const esc = (t) => String(t ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const hasChoices = (t) => ['radio', 'checks', 'grid', 'milestones'].includes(t);
    const letter = (i) => (i < 26 ? String.fromCharCode(65 + i) : 'S' + (i + 1));
    const usedCols = () => state.sections.flatMap((s) => s.fields.map((f) => f.col).filter(Boolean));
    const iconBtn = (act, title, path) => `<button type="button" class="grid size-8 place-items-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700" data-act="${act}" title="${title}" aria-label="${title}"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">${path}</svg></button>`;
    const UP = '<path d="m18 15-6-6-6 6"/>', DOWN = '<path d="m6 9 6 6 6-6"/>', COPY = '<rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>', DEL = '<path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>', GEAR = '<path d="M12 20a8 8 0 1 0 0-16 8 8 0 0 0 0 16Z"/><path d="M12 14a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z"/>';

    const lines = (list) => (list || []).map((c) => c.label).join('\n');
    const fromLines = (text, old) => {
        const pool = [...(old || [])];
        return text.split('\n').map((l) => l.trim()).filter(Boolean).map((label) => {
            const i = pool.findIndex((c) => c.label.toLowerCase() === label.toLowerCase());
            const key = i >= 0 ? pool.splice(i, 1)[0].key : null;
            return { key, label };
        });
    };

    const fieldHtml = (f, si, fi) => {
        const id = `${si}-${fi}`;
        const isOpen = open.has(id);
        const typeSel = `<select class="rounded-lg border border-slate-200 bg-slate-50 py-1.5 pl-2 text-xs font-medium text-slate-700" data-fk="type" aria-label="Field type">${Object.entries(cfg.types).map(([k, l]) => `<option value="${k}" ${k === f.type ? 'selected' : ''}>${esc(l)}</option>`).join('')}</select>`;
        let main;
        if (f.type === 'info') {
            main = `<select class="input py-2 text-sm" data-fk="key"><option value="">Choose a standard block…</option>${Object.entries(cfg.blocks).map(([k, l]) => `<option value="${k}" ${k === f.key ? 'selected' : ''}>${esc(l)}</option>`).join('')}</select>`;
        } else if (f.type === 'note') {
            main = `<textarea class="input py-2 text-sm" rows="2" data-fk="label" placeholder="Guidance text shown to the clinician">${esc(f.label)}</textarea>`;
        } else {
            main = `<input class="input py-2 text-sm ${f.type === 'heading' ? 'font-semibold uppercase tracking-wide' : 'font-medium'}" data-fk="label" value="${esc(f.label)}" placeholder="${f.type === 'heading' ? 'Sub-heading text' : 'Question / label'}">`;
        }
        const badges = [f.required ? '<span class="pill bg-rose-50 text-rose-700 ring-rose-600/20">Required</span>' : '', f.col ? `<span class="pill bg-brand-50 text-brand-800 ring-brand-600/20">→ ${esc(cfg.columns[f.col] || f.col)}</span>` : '', hasChoices(f.type) ? `<span class="pill bg-slate-100 text-slate-600 ring-slate-500/20">${(f.choices || []).length} ${f.type === 'grid' || f.type === 'milestones' ? 'rows' : 'options'}</span>` : ''].join(' ');

        let settings = '';
        if (isOpen && !['heading', 'note', 'info'].includes(f.type)) {
            const cols = usedCols();
            const colOptions = Object.entries(cfg.columns).filter(([k]) => (k === 'risk_level' ? f.type === 'radio' : ['text', 'textarea'].includes(f.type)) && (!cols.includes(k) || k === f.col));
            settings = `
                <div class="mt-3 grid gap-3 border-t border-slate-100 pt-3 sm:grid-cols-2">
                    <div class="sm:col-span-2"><label class="label text-xs">Hint / placeholder</label><input class="input py-2 text-sm" data-fk="hint" value="${esc(f.hint)}" placeholder="Optional guidance shown inside the field"></div>
                    ${hasChoices(f.type) && f.col !== 'risk_level' ? `<div class="${f.type === 'grid' ? '' : 'sm:col-span-2'}"><label class="label text-xs">${f.type === 'grid' || f.type === 'milestones' ? 'Rows' : 'Options'} – one per line</label><textarea class="input py-2 text-sm" rows="${Math.min(10, Math.max(3, (f.choices || []).length + 1))}" data-fk="choices" placeholder="${f.type === 'grid' ? 'Auditory hallucinations\nVisual hallucinations' : 'Yes\nNo'}">${esc(lines(f.choices))}</textarea></div>` : ''}
                    ${f.type === 'grid' ? `<div><label class="label text-xs">Answer columns – one per line (2–6)</label><textarea class="input py-2 text-sm" rows="3" data-fk="options" placeholder="Present\nAbsent">${esc(lines(f.options))}</textarea><label class="label mt-2 text-xs">Details column title</label><input class="input py-2 text-sm" data-fk="detail" value="${esc(f.detail || 'Details')}"></div>` : ''}
                    ${f.col === 'risk_level' ? '<p class="text-xs text-slate-500 sm:col-span-2">Options are fixed: Low / Moderate / High.</p>' : ''}
                    ${colOptions.length ? `<div><label class="label text-xs">Link to standard field</label><select class="input py-2 text-sm" data-fk="col"><option value="">— Not linked —</option>${colOptions.map(([k, l]) => `<option value="${k}" ${k === f.col ? 'selected' : ''}>${esc(l)}</option>`).join('')}</select></div>` : ''}
                    ${f.type === 'textarea' ? `<div><label class="label text-xs">Height (lines)</label><input type="number" min="2" max="12" class="input py-2 text-sm" data-fk="rows" value="${esc(f.rows || 3)}"></div>` : ''}
                    <div class="flex flex-wrap items-center gap-4 text-sm sm:col-span-2">
                        <label class="flex items-center gap-2"><input type="checkbox" class="size-4" data-fk="required" ${f.required ? 'checked' : ''}> Required before signing</label>
                        <label class="flex items-center gap-2"><input type="checkbox" class="size-4" data-fk="wide" ${f.wide ? 'checked' : ''}> Full width</label>
                    </div>
                </div>`;
        }

        return `<div class="rounded-xl border ${isOpen ? 'border-brand-300 bg-brand-50/30' : 'border-slate-200 bg-white'} p-3" data-f="${fi}">
            <div class="flex flex-wrap items-center gap-2">
                <span class="cursor-default text-xs font-semibold text-slate-400">${fi + 1}</span>
                ${typeSel}
                <div class="min-w-48 flex-1">${main}</div>
                <div class="flex items-center">
                    ${['heading', 'note', 'info'].includes(f.type) ? '' : iconBtn('toggle', 'Settings', GEAR)}
                    ${iconBtn('fup', 'Move up', UP)}${iconBtn('fdown', 'Move down', DOWN)}${iconBtn('fcopy', 'Duplicate field', COPY)}${iconBtn('fdel', 'Delete field', DEL)}
                </div>
            </div>
            ${badges.trim() ? `<div class="mt-2 flex flex-wrap gap-1.5 pl-5">${badges}</div>` : ''}
            ${settings}
        </div>`;
    };

    const render = () => {
        root.innerHTML = state.sections.map((s, si) => `
            <section class="card overflow-hidden" data-s="${si}">
                <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 bg-slate-50/70 px-4 py-3">
                    <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-brand-100 text-sm font-bold text-brand-800">${letter(si)}</span>
                    <input class="input min-w-48 flex-1 py-2 font-semibold" data-sk="title" value="${esc(s.title)}" placeholder="Section title">
                    <select class="input w-auto py-2 text-sm" data-sk="component" title="Add a shared block after this section's fields">
                        <option value="">No shared block</option>
                        <option value="diagnosis" ${s.component === 'diagnosis' ? 'selected' : ''}>+ ICD-11 diagnosis block</option>
                        <option value="plan" ${s.component === 'plan' ? 'selected' : ''}>+ Prescribing & plan block</option>
                    </select>
                    <div class="flex">${iconBtn('sup', 'Move section up', UP)}${iconBtn('sdown', 'Move section down', DOWN)}${iconBtn('sdel', 'Delete section', DEL)}</div>
                </div>
                <div class="space-y-2 p-4">
                    ${s.fields.map((f, fi) => fieldHtml(f, si, fi)).join('') || '<p class="rounded-xl border border-dashed border-slate-300 p-4 text-center text-sm text-slate-500">No fields yet.</p>'}
                    ${s.component ? `<p class="rounded-xl bg-sky-50 px-3 py-2 text-xs text-sky-800">${s.component === 'diagnosis' ? 'The ICD-11 diagnosis search appears here.' : 'Prescribing from stock, medication plan, advice and follow-up appear here.'}</p>` : ''}
                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        <select class="rounded-lg border border-dashed border-slate-300 bg-white py-2 pl-3 text-sm font-medium text-brand-700" data-add-field>
                            <option value="">+ Add field…</option>
                            ${Object.entries(cfg.types).map(([k, l]) => `<option value="${k}">${esc(l)}</option>`).join('')}
                        </select>
                    </div>
                </div>
            </section>`).join('') || '<p class="card p-8 text-center text-sm text-slate-500">This form has no sections yet.</p>';
        const fieldCount = state.sections.reduce((n, s) => n + s.fields.filter((f) => !['heading', 'note', 'info'].includes(f.type)).length, 0);
        const counter = document.querySelector('[data-builder-count]');
        if (counter) counter.textContent = `${state.sections.length} sections · ${fieldCount} fields`;
    };

    const newField = (type) => {
        const f = { type, key: null, label: '', hint: '', required: false, wide: ['textarea', 'grid', 'checks', 'milestones'].includes(type), choices: [], options: [] };
        if (type === 'radio') f.choices = [{ key: null, label: 'Yes' }, { key: null, label: 'No' }];
        if (type === 'grid') { f.options = [{ key: null, label: 'Present' }, { key: null, label: 'Absent' }]; f.detail = 'Details'; }
        if (type === 'textarea') f.rows = 3;
        return f;
    };
    const swap = (arr, i, j) => { if (j < 0 || j >= arr.length) return; [arr[i], arr[j]] = [arr[j], arr[i]]; };

    root.addEventListener('input', (e) => {
        const sEl = e.target.closest('[data-s]');
        if (!sEl) return;
        const s = state.sections[+sEl.dataset.s];
        dirty = true;
        if (e.target.dataset.sk === 'title') { s.title = e.target.value; return; }
        const fEl = e.target.closest('[data-f]');
        if (!fEl) return;
        const f = s.fields[+fEl.dataset.f];
        const k = e.target.dataset.fk;
        if (['label', 'hint', 'detail'].includes(k)) f[k] = e.target.value;
        if (k === 'rows') f.rows = +e.target.value || 3;
        if (k === 'choices') f.choices = fromLines(e.target.value, f.choices);
        if (k === 'options') f.options = fromLines(e.target.value, f.options);
    });

    root.addEventListener('change', (e) => {
        const sEl = e.target.closest('[data-s]');
        if (!sEl) return;
        const si = +sEl.dataset.s;
        const s = state.sections[si];
        dirty = true;
        if (e.target.dataset.sk === 'component') {
            const v = e.target.value;
            if (v) state.sections.forEach((o, oi) => { if (oi !== si && o.component === v) o.component = ''; });
            s.component = v;
            render();
            return;
        }
        if (e.target.matches('[data-add-field]')) {
            if (!e.target.value) return;
            s.fields.push(newField(e.target.value));
            if (!['heading', 'note', 'info'].includes(e.target.value)) open.add(`${si}-${s.fields.length - 1}`);
            render();
            root.querySelector(`[data-s="${si}"] [data-f="${s.fields.length - 1}"] [data-fk="label"], [data-s="${si}"] [data-f="${s.fields.length - 1}"] [data-fk="key"]`)?.focus();
            return;
        }
        const fEl = e.target.closest('[data-f]');
        if (!fEl) return;
        const f = s.fields[+fEl.dataset.f];
        const k = e.target.dataset.fk;
        if (k === 'type') {
            f.type = e.target.value;
            if (f.type === 'info') f.key = null;
            if (f.col && !(f.col === 'risk_level' ? f.type === 'radio' : ['text', 'textarea'].includes(f.type))) f.col = '';
            if (hasChoices(f.type) && !(f.choices || []).length) f.choices = newField(f.type).choices;
            if (f.type === 'grid' && !(f.options || []).length) { f.options = newField('grid').options; f.detail = 'Details'; }
            render();
        } else if (k === 'required' || k === 'wide') {
            f[k] = e.target.checked;
            render();
        } else if (k === 'col') {
            f.col = e.target.value;
            if (f.col === 'risk_level') f.choices = [{ key: 'low', label: 'Low' }, { key: 'moderate', label: 'Moderate' }, { key: 'high', label: 'High' }];
            if (f.col && !f.label) f.label = cfg.columns[f.col];
            render();
        } else if (k === 'key') {
            f.key = e.target.value;
            f.label = cfg.blocks[f.key] || '';
        }
    });

    root.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-act]');
        if (!btn) return;
        const si = +btn.closest('[data-s]').dataset.s;
        const s = state.sections[si];
        const fEl = btn.closest('[data-f]');
        const fi = fEl ? +fEl.dataset.f : null;
        dirty = true;
        switch (btn.dataset.act) {
            case 'sup': swap(state.sections, si, si - 1); open.clear(); break;
            case 'sdown': swap(state.sections, si, si + 1); open.clear(); break;
            case 'sdel':
                if (s.fields.length && !window.confirm(`Delete section “${s.title || letter(si)}” and its ${s.fields.length} field(s)?`)) return;
                state.sections.splice(si, 1); open.clear(); break;
            case 'toggle': { const id = `${si}-${fi}`; open.has(id) ? open.delete(id) : open.add(id); break; }
            case 'fup': swap(s.fields, fi, fi - 1); open.clear(); break;
            case 'fdown': swap(s.fields, fi, fi + 1); open.clear(); break;
            case 'fcopy': {
                const copy = JSON.parse(JSON.stringify(s.fields[fi]));
                copy.key = null; copy.col = '';
                (copy.choices || []).forEach((c) => { c.key = c.key; });
                s.fields.splice(fi + 1, 0, copy); open.clear(); open.add(`${si}-${fi + 1}`); break;
            }
            case 'fdel': s.fields.splice(fi, 1); open.clear(); break;
        }
        render();
    });

    document.querySelector('[data-add-section]')?.addEventListener('click', () => {
        state.sections.push({ title: '', component: '', fields: [] });
        dirty = true;
        render();
        root.querySelector(`[data-s="${state.sections.length - 1}"] [data-sk="title"]`)?.focus();
    });

    const form = document.querySelector('[data-builder-form]');
    form?.addEventListener('submit', () => {
        dirty = false;
        document.querySelector('[data-builder-output]').value = JSON.stringify({
            sections: state.sections.map((s) => ({
                title: s.title, component: s.component || '',
                fields: s.fields.map((f) => ({ type: f.type, key: f.key || null, label: f.label, hint: f.hint || '', required: !!f.required, wide: !!f.wide, rows: f.rows || null, choices: f.choices || [], options: f.options || [], detail: f.detail || '', col: f.col || '', step: f.step || null })),
            })),
        });
    });
    form?.addEventListener('input', () => { dirty = true; });
    window.addEventListener('beforeunload', (e) => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });

    render();
})();


/* ---------- Clerking: fold sections, fold all, wide view, "answered" counts ---------- */
(() => {
    const sections = [...document.querySelectorAll('[data-form-section]')];
    const layout = document.querySelector('[data-clerk-layout]');
    const store = {
        get: (k) => { try { return localStorage.getItem(k); } catch (e) { return null; } },
        set: (k, v) => { try { localStorage.setItem(k, v); } catch (e) { /* private mode */ } },
    };

    const filledCount = (sec) => {
        const body = sec.querySelector('[data-section-body]');
        if (!body) return 0;
        const names = new Set();
        body.querySelectorAll('input, textarea, select').forEach((el) => {
            if (!el.name || el.type === 'hidden' || el.readOnly) return;
            const filled = (el.type === 'radio' || el.type === 'checkbox') ? el.checked : el.value.trim() !== '';
            if (filled) names.add(el.name.replace(/\[\]$/, '').replace(/\[[dv]\]$/, ''));
        });
        return names.size;
    };
    const setFolded = (sec, folded) => {
        sec.classList.toggle('is-folded', folded);
        sec.querySelector('[data-section-toggle]')?.setAttribute('aria-expanded', folded ? 'false' : 'true');
        const badge = sec.querySelector('[data-section-filled]');
        if (badge) {
            const n = filledCount(sec);
            badge.textContent = n ? n + ' answered' : 'Not started';
        }
    };
    sections.forEach((sec) => {
        const t = sec.querySelector('[data-section-toggle]');
        t?.addEventListener('click', () => setFolded(sec, !sec.classList.contains('is-folded')));
        t?.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); t.click(); } });
    });
    // Jumping to a section from the tabs unfolds it.
    document.querySelectorAll('[data-section-link]').forEach((a) => a.addEventListener('click', () => {
        const sec = document.querySelector(a.getAttribute('href'));
        if (sec && sec.matches('[data-form-section]')) setFolded(sec, false);
    }));
    // Errors: make sure sections with a problem are open.
    sections.forEach((sec) => { if (sec.querySelector('.field-error, .input-error')) setFolded(sec, false); });

    const allBtn = document.querySelector('[data-sections-all]');
    allBtn?.addEventListener('click', () => {
        const fold = sections.some((s) => !s.classList.contains('is-folded'));
        sections.forEach((s) => setFolded(s, fold));
        allBtn.textContent = fold ? 'Unfold all' : 'Fold all';
    });

    // Wide view: hide the triage / history panel so the form gets the whole width (remembered).
    const wideBtn = document.querySelector('[data-clerk-wide]');
    const setWide = (on) => {
        layout?.classList.toggle('clerk-wide', on);
        wideBtn?.setAttribute('aria-pressed', on ? 'true' : 'false');
        wideBtn?.classList.toggle('bg-brand-50', on);
        wideBtn?.classList.toggle('text-brand-700', on);
        store.set('pa.clerk.wide', on ? '1' : '0');
    };
    if (layout && wideBtn) {
        if (store.get('pa.clerk.wide') === '1') setWide(true);
        wideBtn.addEventListener('click', () => setWide(!layout.classList.contains('clerk-wide')));
    }
})();

/* ---------- Clerking: section column – choose a section and only that part of the form shows ---------- */
(() => {
    const wrap = document.querySelector('[data-steps]');
    if (!wrap) return;
    const steps = [...wrap.querySelectorAll('[data-form-step]')];
    const links = [...wrap.querySelectorAll('[data-step-link]')];
    const pager = wrap.querySelector('[data-step-pager]');
    const prev = wrap.querySelector('[data-step-prev]');
    const next = wrap.querySelector('[data-step-next]');
    const pos = wrap.querySelector('[data-step-pos]');
    const modeBtn = wrap.querySelector('[data-steps-mode]');
    if (!steps.length) return;
    const store = {
        get: (k) => { try { return localStorage.getItem(k); } catch (e) { return null; } },
        set: (k, v) => { try { localStorage.setItem(k, v); } catch (e) { /* private mode */ } },
    };
    const pageKey = 'pa.clerk.step.' + location.pathname;
    let mode = store.get('pa.clerk.mode') === 'all' ? 'all' : 'step';
    let current = steps[0].dataset.formStep;
    const idx = (l) => steps.findIndex((s) => s.dataset.formStep === l);

    const answered = (step) => {
        const names = new Set();
        step.querySelectorAll('[data-section-body] input, [data-section-body] textarea, [data-section-body] select').forEach((el) => {
            if (!el.name || el.type === 'hidden' || el.readOnly) return;
            const on = (el.type === 'radio' || el.type === 'checkbox') ? el.checked : el.value.trim() !== '';
            if (on) names.add(el.name.replace(/\[\]$/, '').replace(/\[[dv]\]$/, ''));
        });
        return names.size;
    };
    const refreshCounts = () => {
        steps.forEach((step) => {
            const link = links.find((a) => a.dataset.stepLink === step.dataset.formStep);
            if (!link) return;
            const n = answered(step);
            const badge = link.querySelector('[data-step-count]');
            if (badge) { badge.textContent = n || ''; badge.classList.toggle('hidden', !n); }
            link.classList.toggle('is-done', n > 0);
            link.classList.toggle('has-error', !!step.querySelector('.field-error, .input-error'));
        });
    };

    const scrollToForm = () => {
        const top = wrap.getBoundingClientRect().top + window.scrollY - 80;
        if (window.scrollY > top) window.scrollTo({ top, behavior: 'smooth' });
    };

    const show = (letter, scroll = true) => {
        if (idx(letter) < 0) letter = steps[0].dataset.formStep;
        current = letter;
        try { sessionStorage.setItem(pageKey, letter); } catch (e) { /* ignore */ }
        links.forEach((a) => {
            const on = a.dataset.stepLink === letter;
            a.classList.toggle('is-current', on);
            if (on) a.setAttribute('aria-current', 'step'); else a.removeAttribute('aria-current');
            if (on && !window.matchMedia('(min-width: 64rem)').matches) a.scrollIntoView({ inline: 'center', block: 'nearest' });
        });
        if (mode === 'all') {
            if (scroll) document.getElementById('step-' + letter)?.scrollIntoView({ behavior: 'smooth' });
            return;
        }
        steps.forEach((s) => {
            s.classList.toggle('hidden', s.dataset.formStep !== letter);
            s.querySelector('[data-form-section]')?.classList.remove('is-folded');
        });
        const i = idx(letter);
        prev.classList.toggle('invisible', i === 0);
        next.classList.toggle('invisible', i === steps.length - 1);
        pos.textContent = 'Section ' + (i + 1) + ' of ' + steps.length + (i === steps.length - 1 ? ' – the last one: save or sign below' : '');
        if (scroll) scrollToForm();
    };

    const setMode = (m) => {
        mode = m;
        store.set('pa.clerk.mode', m);
        wrap.classList.toggle('steps-on', m === 'step');
        pager.classList.toggle('hidden', m === 'all');
        modeBtn.textContent = m === 'all' ? 'One section at a time' : 'Show all sections';
        if (m === 'all') steps.forEach((s) => s.classList.remove('hidden'));
        show(current, false);
    };

    links.forEach((a) => a.addEventListener('click', (e) => { e.preventDefault(); show(a.dataset.stepLink); }));
    prev.addEventListener('click', (e) => { e.preventDefault(); const i = idx(current); if (i > 0) show(steps[i - 1].dataset.formStep); });
    next.addEventListener('click', (e) => { e.preventDefault(); refreshCounts(); const i = idx(current); if (i < steps.length - 1) show(steps[i + 1].dataset.formStep); });
    modeBtn?.addEventListener('click', (e) => { e.preventDefault(); setMode(mode === 'all' ? 'step' : 'all'); });

    let t = null;
    wrap.addEventListener('input', () => { clearTimeout(t); t = setTimeout(refreshCounts, 300); });
    wrap.addEventListener('change', () => { clearTimeout(t); t = setTimeout(refreshCounts, 100); });

    // Start on: the section in the link (#step-X), else the first with an error, else where you were, else the first.
    const fromHash = location.hash.startsWith('#step-') ? location.hash.slice(6) : null;
    const withError = steps.find((s) => s.querySelector('.field-error, .input-error'))?.dataset.formStep;
    let saved = null;
    try { saved = sessionStorage.getItem(pageKey); } catch (e) { /* ignore */ }
    current = withError || fromHash || saved || steps[0].dataset.formStep;
    refreshCounts();
    setMode(mode);
})();

/* ---------- Login: show / hide password, Caps Lock warning ---------- */
document.querySelectorAll('[data-password-toggle]').forEach((btn) => {
    const input = btn.parentElement.querySelector('[data-password-input]');
    if (!input) return;
    btn.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.setAttribute('aria-pressed', show ? 'true' : 'false');
        btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        btn.querySelector('[data-eye]')?.classList.toggle('hidden', show);
        btn.querySelector('[data-eye-off]')?.classList.toggle('hidden', !show);
        input.focus();
    });
    const warn = input.closest('div')?.parentElement?.querySelector('[data-caps-warning]');
    const caps = (e) => {
        if (!warn || typeof e.getModifierState !== 'function') return;
        const on = e.getModifierState('CapsLock');
        warn.classList.toggle('hidden', !on);
        warn.classList.toggle('flex', on);
    };
    input.addEventListener('keydown', caps);
    input.addEventListener('keyup', caps);
    input.addEventListener('blur', () => { warn?.classList.add('hidden'); warn?.classList.remove('flex'); });
});

/* ---------- Login: count down a temporary lock-out, then re-enable the button ---------- */
(() => {
    const box = document.querySelector('[data-lockout]');
    const btn = document.querySelector('[data-lockout-button]');
    if (!box) return;
    let left = parseInt(box.dataset.lockout, 10) || 0;
    const out = box.querySelector('[data-lockout-count]');
    const timer = setInterval(() => {
        left -= 1;
        if (out) out.textContent = Math.max(0, left);
        if (left <= 0) {
            clearInterval(timer);
            box.className = 'mt-6 rounded-xl border border-brand-100 bg-brand-50 p-4 text-sm text-brand-800';
            box.textContent = 'You can try again now.';
            if (btn) btn.disabled = false;
        }
    }, 1000);
})();

/* ---------- Booking: consent to treatment confirmed with a one-time code (SMS + email) ---------- */
(() => {
    const box = document.querySelector('[data-consent-otp]');
    const tick = document.querySelector('[data-consent-box]');
    if (!box || !tick) return;
    const form = box.closest('form');
    const $ = (s) => box.querySelector(s);
    const sendBtn = $('[data-otp-send]'), verifyBtn = $('[data-otp-verify]'), codeIn = $('[data-otp-code]'), msg = $('[data-otp-msg]');
    const field = (n) => form.querySelector(`[name="${n}"]`)?.value?.trim() || '';
    let timer = null;

    const say = (text, tone = 'muted') => {
        msg.textContent = text;
        msg.className = 'mt-2 text-xs ' + ({ ok: 'text-emerald-700', err: 'text-rose-700' }[tone] || 'text-slate-600');
    };
    const post = async (url, body) => {
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': field('_token'), 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(body),
        });
        let data = {};
        try { data = await res.json(); } catch (e) { /* ignore */ }
        if (res.status === 419) data.message = 'This page has been open too long. Please refresh the page and try again.';
        if (res.status === 429) data.message = 'Too many tries. Please wait a few minutes and try again.';
        const firstError = data.errors ? Object.values(data.errors)[0]?.[0] : null;
        return { ok: res.ok && data.ok !== false, message: firstError || data.message || 'Something went wrong. Please try again.', wait: data.wait };
    };
    const countdown = (secs) => {
        clearInterval(timer);
        sendBtn.disabled = true;
        const tickDown = () => {
            if (secs <= 0) { clearInterval(timer); sendBtn.disabled = false; sendBtn.textContent = 'Send a new code'; return; }
            sendBtn.textContent = `Resend in ${secs--}s`;
        };
        tickDown();
        timer = setInterval(tickDown, 1000);
    };
    const done = (text) => {
        box.dataset.verified = '1';
        $('[data-otp-steps]').classList.add('hidden');
        const d = $('[data-otp-done]');
        d.classList.remove('hidden');
        d.lastChild.textContent = ' ' + (text || 'Consent confirmed');
    };

    tick.addEventListener('change', () => {
        box.classList.toggle('hidden', !tick.checked);
        if (tick.checked && !box.dataset.verified) setTimeout(() => sendBtn.focus(), 50);
    });

    // A changed phone number needs a new code.
    form.querySelector('[name="phone"]')?.addEventListener('change', () => {
        if (!box.dataset.verified) return;
        box.dataset.verified = '';
        $('[data-otp-done]').classList.add('hidden');
        $('[data-otp-steps]').classList.remove('hidden');
        say('You changed your phone number – please send a new code.');
    });

    sendBtn.addEventListener('click', async () => {
        if (!field('phone')) { say('Enter your phone number above first.', 'err'); form.querySelector('[name="phone"]')?.focus(); return; }
        sendBtn.disabled = true;
        sendBtn.textContent = 'Sending…';
        const r = await post(box.dataset.sendUrl, { phone: field('phone'), email: field('email'), full_name: field('full_name') });
        say(r.message, r.ok ? 'ok' : 'err');
        if (r.ok) { countdown(60); codeIn.focus(); }
        else if (r.wait) countdown(r.wait);
        else { sendBtn.disabled = false; sendBtn.textContent = 'Send code'; }
    });

    const verify = async () => {
        const code = codeIn.value.replace(/\D/g, '');
        if (code.length !== 6) { say('Enter the 6-digit code.', 'err'); codeIn.focus(); return; }
        verifyBtn.disabled = true;
        const r = await post(box.dataset.verifyUrl, { code, phone: field('phone') });
        verifyBtn.disabled = false;
        if (r.ok) done(r.message); else { say(r.message, 'err'); codeIn.select(); }
    };
    verifyBtn.addEventListener('click', verify);
    codeIn.addEventListener('input', () => {
        codeIn.value = codeIn.value.replace(/\D/g, '').slice(0, 6);
        if (codeIn.value.length === 6) verify();
    });
    codeIn.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); verify(); } });

    // Don't let the form go without the code (the server checks again anyway).
    form.addEventListener('submit', (e) => {
        if (tick.checked && !box.dataset.verified && codeIn.value.replace(/\D/g, '').length !== 6) {
            e.preventDefault();
            box.classList.remove('hidden');
            say('Please confirm your consent with the code we send to your phone and email.', 'err');
            box.scrollIntoView({ behavior: 'smooth', block: 'center' });
            form.querySelectorAll('[data-loading-text]').forEach((b) => { b.disabled = false; });
        }
    });
})();

/* ---------- Clerking: scored questionnaires (PHQ-9, GAD-7, WHO-5, AUDIT-C, SAD PERSONS…) – live total & interpretation ---------- */
(() => {
    const TONES = {
        emerald: 'bg-emerald-50 text-emerald-800 ring-emerald-600/20',
        sky: 'bg-sky-50 text-sky-800 ring-sky-600/20',
        amber: 'bg-amber-50 text-amber-900 ring-amber-600/20',
        rose: 'bg-rose-50 text-rose-800 ring-rose-600/20',
    };
    const update = (box) => {
        let cfg = {};
        try { cfg = JSON.parse(box.dataset.scaleCfg || '{}'); } catch (e) { /* ignore */ }
        const checked = [...box.querySelectorAll('[data-scale-input]:checked')];
        const answered = checked.length;
        const score = answered ? checked.reduce((t, i) => t + parseInt(i.value, 10), 0) : null;
        const complete = answered === cfg.total;
        const pct = score !== null && cfg.percent ? score * cfg.percent : null;

        box.querySelector('[data-scale-total]').textContent = score ?? '–';
        const p = box.querySelector('[data-scale-percent]');
        if (p) p.textContent = pct !== null ? `· ${pct} / 100` : '';
        box.querySelector('[data-scale-count]').textContent = complete ? '' : `${answered} of ${cfg.total} answered`;

        let band = null;
        if (complete && score !== null) {
            const basis = pct ?? score;
            for (const [min, max, label, tone] of cfg.bands || []) {
                if (basis >= min && basis <= max) { band = [label, tone]; break; }
            }
            if (!band && cfg.cutoff) {
                band = score >= cfg.cutoff ? [`Positive screen (cut-off ${cfg.cutoff}+)`, 'rose'] : [`Negative screen (cut-off ${cfg.cutoff}+)`, 'emerald'];
            }
        }
        const b = box.querySelector('[data-scale-band]');
        b.className = 'inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset ' + (band ? TONES[band[1]] || '' : 'hidden');
        b.textContent = band ? band[0] : '';

        const flags = Object.entries(cfg.flag || {})
            .filter(([row]) => parseInt(box.querySelector(`[data-scale-input][data-row="${row}"]:checked`)?.value || '0', 10) > 0)
            .map(([, msg]) => msg);
        const fl = box.querySelector('[data-scale-flag]');
        fl.textContent = flags.join(' ');
        fl.classList.toggle('hidden', !flags.length);
    };

    document.addEventListener('change', (e) => {
        const box = e.target.closest?.('[data-scale]');
        if (box && e.target.matches('[data-scale-input]')) update(box);
    });
    document.addEventListener('click', (e) => {
        const btn = e.target.closest?.('[data-scale-clear]');
        if (!btn) return;
        const box = btn.closest('[data-scale]');
        box.querySelectorAll('[data-scale-input]:checked').forEach((i) => { i.checked = false; });
        update(box);
        box.closest('form')?.dispatchEvent(new Event('input', { bubbles: true }));
    });
})();

/* ---------- Admin → Services: several clerking forms, one default ---------- */
document.querySelectorAll('[data-service-forms]').forEach((box) => {
    box.addEventListener('change', (e) => {
        if (e.target.matches('[data-form-default]') && e.target.value !== 'auto') {
            const tick = box.querySelector(`[data-form-tick][value="${CSS.escape(e.target.value)}"]`);
            if (tick) tick.checked = true;               // the default must be one of the ticked forms
        }
        if (e.target.matches('[data-form-tick]') && !e.target.checked) {
            const def = box.querySelector(`[data-form-default][value="${CSS.escape(e.target.value)}"]`);
            if (def?.checked) box.querySelector('[data-form-default][value="auto"]').checked = true;
        }
    });
});
// Clinic forms panel on the clerking screen: close when clicking elsewhere or pressing Escape.
document.addEventListener('click', (e) => {
    document.querySelectorAll('[data-clinic-forms][open]').forEach((d) => { if (!d.contains(e.target)) d.removeAttribute('open'); });
});
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') document.querySelectorAll('[data-clinic-forms][open]').forEach((d) => d.removeAttribute('open'));
});

/* ---------- Our clinics: "Near me" and "use my location" (browser geolocation, not stored unless the form is sent) ---------- */
(() => {
    const locate = (onOk, onErr) => {
        if (!navigator.geolocation) { onErr('Your browser can’t share its location.'); return; }
        navigator.geolocation.getCurrentPosition(
            (p) => onOk(p.coords.latitude.toFixed(6), p.coords.longitude.toFixed(6)),
            () => onErr('We couldn’t get your location. Choose your county and town instead.'),
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 300000 },
        );
    };
    const near = document.querySelector('[data-near-me]');
    if (near) {
        const form = near.closest('form'), msg = form.querySelector('[data-near-msg]');
        near.addEventListener('click', () => {
            near.disabled = true; msg.textContent = 'Finding your location…';
            locate((lat, lng) => {
                form.querySelector('[data-lat]').value = lat;
                form.querySelector('[data-lng]').value = lng;
                form.submit();
            }, (e) => { near.disabled = false; msg.textContent = e; });
        });
    }
    const geo = document.querySelector('[data-geo-fill]');
    if (geo) {
        const btn = geo.querySelector('[data-geo-btn]'), msg = geo.querySelector('[data-geo-msg]');
        btn.addEventListener('click', () => {
            btn.disabled = true; msg.textContent = 'Finding your location…';
            locate((lat, lng) => {
                geo.querySelector('[data-geo-lat]').value = lat;
                geo.querySelector('[data-geo-lng]').value = lng;
                msg.textContent = `Location added (${lat}, ${lng}).`;
                btn.disabled = false;
            }, (e) => { msg.textContent = e; btn.disabled = false; });
        });
    }
})();

/* ---------- Booking: ticking "I consent" opens the clinic's consent form; the box is ticked only after "I agree" ---------- */
(() => {
    const dlg = document.querySelector('[data-consent-dialog]');
    const box = document.querySelector('[data-consent-box]');
    if (!dlg || !box) return;
    const form = box.closest('form');
    const body = dlg.querySelector('[data-consent-body]');
    const read = dlg.querySelector('[data-consent-read]');
    const agree = dlg.querySelector('[data-consent-agree]');
    let texts = {};
    try { texts = JSON.parse(dlg.dataset.texts || '{}'); } catch (e) { /* ignore */ }

    const open = () => {
        const sel = form.querySelector('[name="service_id"]');
        const id = sel?.value || '';
        body.textContent = texts[id] || dlg.dataset.default || '';
        dlg.querySelector('[data-consent-clinic]').textContent = sel && sel.selectedIndex > 0 ? `For: ${sel.options[sel.selectedIndex].text}` : '';
        read.checked = false;
        agree.disabled = true;
        body.scrollTop = 0;
        if (typeof dlg.showModal === 'function') dlg.showModal(); else dlg.setAttribute('open', '');
    };
    const close = () => { if (typeof dlg.close === 'function') dlg.close(); else dlg.removeAttribute('open'); };

    box.addEventListener('click', (e) => {
        if (box.checked) {              // trying to tick it → read the form first
            e.preventDefault();
            open();
        }
    });
    dlg.querySelector('[data-consent-open]')?.addEventListener('click', open);
    document.querySelector('[data-consent-open]')?.addEventListener('click', open);
    read.addEventListener('change', () => { agree.disabled = !read.checked; });
    agree.addEventListener('click', () => {
        close();
        box.checked = true;
        box.dispatchEvent(new Event('change', { bubbles: true }));
    });
    dlg.querySelector('[data-consent-cancel]').addEventListener('click', close);

    // A different clinic has a different consent form: ask again.
    form.querySelector('[name="service_id"]')?.addEventListener('change', () => {
        if (box.checked && texts[form.querySelector('[name="service_id"]').value] !== body.textContent && body.textContent) {
            box.checked = false;
            box.dispatchEvent(new Event('change', { bubbles: true }));
        }
    });
})();

/* ---------- Clinician portal → Profile & fees: show fields for ticked services, live share split ---------- */
(() => {
    const form = document.querySelector('[data-fees-form]');
    if (!form) return;
    const share = parseInt(form.dataset.share || '80', 10);
    const ksh = (n) => 'KSh ' + Math.round(n).toLocaleString('en-KE');
    const update = (row) => {
        const on = row.querySelector('[data-fee-toggle]').checked;
        row.querySelector('[data-fee-fields]')?.classList.toggle('hidden', !on);
        const out = row.querySelector('[data-fee-split]');
        if (!out) return;
        const input = row.querySelector('[data-fee-input]');
        const own = input && input.value !== '' ? parseFloat(input.value) : null;
        const fee = own ?? parseFloat(row.dataset.clinicFee || '0');
        out.textContent = fee > 0
            ? `${own === null ? 'Clinic fee ' + ksh(fee) + ' · ' : ''}Your ${share}% · ${ksh(fee * share / 100)} / Clinic ${100 - share}% · ${ksh(fee * (100 - share) / 100)}`
            : 'Set a fee, or leave blank to use the clinic’s fee.';
    };
    form.querySelectorAll('[data-fee-row]').forEach((row) => {
        update(row);
        row.addEventListener('input', () => update(row));
        row.addEventListener('change', () => update(row));
    });
})();

/* ---------- "Urgent help" pop-up (crisis numbers) ---------- */
(() => {
    const dlg = document.querySelector('[data-urgent-dialog]');
    if (!dlg) return;
    const open = () => { if (typeof dlg.showModal === 'function') dlg.showModal(); else dlg.setAttribute('open', ''); };
    const close = () => { if (typeof dlg.close === 'function') dlg.close(); else dlg.removeAttribute('open'); };
    document.addEventListener('click', (e) => {
        if (e.target.closest('[data-urgent-open]')) { e.preventDefault(); open(); }
        else if (e.target.closest('[data-urgent-close]')) close();
        else if (e.target === dlg) close();            // click on the dimmed background
    });
    if (location.hash === '#urgent-help') open();
})();

/* ---------- One minute pause: breathe in 4s · hold 2s · out 6s, for 60 seconds ---------- */
(() => {
    const box = document.querySelector('[data-pause]');
    if (!box) return;
    const orb = box.querySelector('[data-pause-orb]'), cue = box.querySelector('[data-pause-cue]'), clock = box.querySelector('[data-pause-time]');
    const startBtn = box.querySelector('[data-pause-start]'), done = box.querySelector('[data-pause-done]');
    const steps = [['Breathe in', 4, '92%'], ['Hold', 2, '92%'], ['Breathe out', 6, '40%']];
    let running = false, left = 60, stepIdx = 0, stepLeft = 0, timer = null;
    const fmt = (s) => `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}`;
    const setStep = () => {
        const [label, secs, size] = steps[stepIdx];
        stepLeft = secs;
        cue.textContent = label;
        orb.style.transitionDuration = `${secs}s`;
        orb.style.width = orb.style.height = size;
    };
    const stop = (finished) => {
        clearInterval(timer); running = false;
        startBtn.textContent = finished ? 'Again' : 'Resume';
        if (finished) {
            cue.textContent = 'Done'; orb.style.transitionDuration = '2s'; orb.style.width = orb.style.height = '40%';
            done.classList.remove('hidden'); left = 60;
        }
    };
    const tick = () => {
        left -= 1; stepLeft -= 1;
        clock.textContent = fmt(Math.max(0, left));
        if (left <= 0) return stop(true);
        if (stepLeft <= 0) { stepIdx = (stepIdx + 1) % steps.length; setStep(); }
    };
    startBtn.addEventListener('click', () => {
        if (running) return stop(false);
        done.classList.add('hidden');
        if (left === 60) { stepIdx = 0; clock.textContent = fmt(60); }
        setStep();
        running = true; startBtn.textContent = 'Pause';
        timer = setInterval(tick, 1000);
    });
    box.querySelector('[data-pause-reset]').addEventListener('click', () => {
        clearInterval(timer); running = false; left = 60; stepIdx = 0;
        cue.textContent = 'Ready?'; clock.textContent = '1:00'; startBtn.textContent = 'Start';
        orb.style.transitionDuration = '1s'; orb.style.width = orb.style.height = '40%';
        done.classList.add('hidden');
    });
})();

/* ---------- Admin top bar: notification & account drop-downs, Ctrl+K search ---------- */
(() => {
    const toggles = [...document.querySelectorAll('[data-menu-toggle]')];
    const search = document.querySelector('[data-top-search]');
    if (!toggles.length && !search) return;
    const closeAll = (except) => toggles.forEach((b) => {
        if (b === except) return;
        document.querySelector(`[data-menu="${b.dataset.menuToggle}"]`)?.classList.add('hidden');
        b.setAttribute('aria-expanded', 'false');
    });
    toggles.forEach((b) => b.addEventListener('click', (e) => {
        e.stopPropagation();
        const menu = document.querySelector(`[data-menu="${b.dataset.menuToggle}"]`);
        const open = menu.classList.contains('hidden');
        closeAll(b);
        menu.classList.toggle('hidden', !open);
        b.setAttribute('aria-expanded', open ? 'true' : 'false');
    }));
    document.addEventListener('click', (e) => { if (!e.target.closest('[data-menu]')) closeAll(); });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeAll();
        if (search && (e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); search.focus(); search.select(); }
    });
    document.querySelector('[data-sidebar-mini-proxy]')?.addEventListener('click', () => document.querySelector('[data-sidebar] [data-sidebar-mini]')?.click());
})();

/* ---------- Selects that submit their form on change (dashboard period pickers) ---------- */
document.querySelectorAll('select[data-autosubmit]').forEach((s) => s.addEventListener('change', () => s.form?.submit()));

/* ---------- Hero photo pause + "4D view" room dialog ---------- */
(() => {
    const swap = (btn, paused) => {
        btn.querySelector('[data-icon-pause]')?.classList.toggle('hidden', paused);
        btn.querySelector('[data-icon-play]')?.classList.toggle('hidden', !paused);
        btn.setAttribute('aria-label', paused ? 'Play' : 'Pause');
    };
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Hero: pause the slow drift.
    const photo = document.querySelector('[data-hero-photo]');
    const heroBtn = document.querySelector('[data-hero-pause]');
    heroBtn?.addEventListener('click', () => {
        const paused = !photo.classList.contains('is-paused');
        photo.classList.toggle('is-paused', paused);
        swap(heroBtn, paused);
    });

    const dlg = document.querySelector('[data-room]');
    if (!dlg) return;
    const img = dlg.querySelector('[data-room-img]'), tint = dlg.querySelector('[data-room-tint]'), shade = dlg.querySelector('[data-room-shade]');
    const view = dlg.querySelector('[data-room-view]'), time = dlg.querySelector('[data-room-time]'), clock = dlg.querySelector('[data-room-clock]');
    const playBtn = dlg.querySelector('[data-room-play]');
    let playing = !reduce, raf = null, t0 = null, dir = 1;

    const fill = (r) => r.style.setProperty('--fill', ((r.value - r.min) / (r.max - r.min) * 100) + '%');
    const lerp = (a, b, k) => a + (b - a) * k;

    // Viewpoint: walk across the room (pan, a little turn and zoom).
    const applyView = () => {
        const k = view.value / 100;                // 0 = left of the room, 1 = right
        const x = lerp(7, -7, k), rot = lerp(-2.5, 2.5, k), z = 1.2 + Math.sin(k * Math.PI) * 0.04;
        img.style.transform = `perspective(1200px) translateX(${x}%) rotateY(${rot}deg) scale(${z})`;
        fill(view);
    };

    // Time of day: 6am cool dawn → noon neutral → golden evening → 8pm dusk.
    const applyTime = () => {
        const m = Number(time.value), h = Math.floor(m / 60), min = m % 60;
        clock.textContent = `${((h + 11) % 12) + 1}:${String(min).padStart(2, '0')} ${h < 12 ? 'am' : 'pm'}`;
        const day = Math.sin(((m - 360) / 840) * Math.PI);          // 0 at 6am & 8pm, 1 at 1pm
        const evening = Math.max(0, (m - 900) / 300);                 // 3pm → 8pm
        const morning = Math.max(0, (600 - m) / 240);                 // 6am → 10am
        const bright = lerp(0.62, 1.04, day), sat = lerp(0.75, 1.05, day);
        img.style.filter = `brightness(${bright.toFixed(3)}) saturate(${sat.toFixed(3)}) sepia(${(evening * 0.35).toFixed(3)}) hue-rotate(${(-morning * 8).toFixed(1)}deg)`;
        tint.style.background = evening > 0
            ? `linear-gradient(110deg, rgba(255,170,80,${(evening * 0.55).toFixed(3)}), rgba(255,120,60,${(evening * 0.2).toFixed(3)}) 70%)`
            : `linear-gradient(110deg, rgba(150,190,255,${(morning * 0.45).toFixed(3)}), transparent 70%)`;
        shade.style.background = `rgba(15,23,42,${(Math.max(0, 1 - day * 1.6) * 0.35).toFixed(3)})`;
        fill(time);
    };

    // Auto camera: drift slowly back and forth across the room.
    const step = (ts) => {
        if (!playing) return;
        if (t0 !== null) {
            let v = Number(view.value) + dir * (ts - t0) * 0.004;
            if (v >= 100) { v = 100; dir = -1; } else if (v <= 0) { v = 0; dir = 1; }
            view.value = v; applyView();
        }
        t0 = ts; raf = requestAnimationFrame(step);
    };
    const setPlaying = (on) => {
        playing = on; t0 = null; cancelAnimationFrame(raf);
        dlg.classList.toggle('is-paused', !on);
        swap(playBtn, !on);
        if (on) raf = requestAnimationFrame(step);
    };
    const reset = () => { view.value = 10; time.value = 720; dir = 1; applyView(); applyTime(); };

    view.addEventListener('input', () => { setPlaying(false); applyView(); });
    time.addEventListener('input', applyTime);
    playBtn.addEventListener('click', () => setPlaying(!playing));
    dlg.querySelector('[data-room-reset]').addEventListener('click', () => { reset(); setPlaying(!reduce); });

    // Drag across the photo to move the viewpoint.
    const stage = dlg.querySelector('[data-room-stage]');
    let dragX = null;
    stage.addEventListener('pointerdown', (e) => { if (e.target.closest('button')) return; dragX = e.clientX; stage.setPointerCapture(e.pointerId); setPlaying(false); });
    stage.addEventListener('pointermove', (e) => {
        if (dragX === null) return;
        view.value = Math.min(100, Math.max(0, Number(view.value) - (e.clientX - dragX) / stage.clientWidth * 100));
        dragX = e.clientX; applyView();
    });
    ['pointerup', 'pointercancel'].forEach((ev) => stage.addEventListener(ev, () => { dragX = null; }));
    stage.style.cursor = 'grab';

    document.querySelectorAll('[data-room-open]').forEach((b) => b.addEventListener('click', () => {
        reset(); dlg.showModal(); setPlaying(!reduce);
    }));
    dlg.querySelector('[data-room-close]').addEventListener('click', () => dlg.close());
    dlg.addEventListener('click', (e) => { if (e.target === dlg) dlg.close(); });
    dlg.addEventListener('close', () => setPlaying(false));
    reset();
})();

/* ---------- Donate: amount chips, impact line and button label ---------- */
(() => {
    const form = document.querySelector('[data-donate]');
    if (!form) return;
    const cfg = window.donateConfig || { cost: 2500, min: 50 };
    const hidden = form.querySelector('[data-donate-amount]'), custom = form.querySelector('[data-donate-custom]');
    const impact = form.querySelector('[data-donate-impact]'), label = form.querySelector('[data-donate-label]');
    const fmt = (n) => Number(n).toLocaleString('en-KE');
    const describe = (n) => {
        if (!n) return '';
        const k = n / cfg.cost;
        if (k >= 1) { const w = Math.floor(k); return `Funds ${w} full therapy ${w === 1 ? 'session' : 'sessions'}.`; }
        return k >= 0.5 ? 'Funds more than half a therapy session.' : 'Every shilling goes towards a therapy session.';
    };
    const update = () => {
        const n = parseInt(hidden.value, 10) || 0;
        impact.textContent = n && n < cfg.min ? `The smallest gift is KES ${fmt(cfg.min)}.` : describe(n);
        const monthly = form.querySelector('[data-donate-frequency]:checked')?.value === 'monthly';
        label.textContent = n ? `Donate KES ${fmt(n)}${monthly ? ' monthly' : ''}` : 'Donate';
        form.querySelector('[data-donate-monthly-note]')?.classList.toggle('hidden', !monthly);
    };
    form.querySelectorAll('[data-donate-preset]').forEach((r) => r.addEventListener('change', () => { custom.value = ''; hidden.value = r.value; update(); }));
    custom.addEventListener('input', () => {
        const n = parseInt(custom.value, 10);
        if (custom.value !== '') form.querySelectorAll('[data-donate-preset]').forEach((r) => { r.checked = false; });
        hidden.value = Number.isFinite(n) && n > 0 ? n : '';
        update();
    });
    form.querySelectorAll('[data-donate-frequency]').forEach((r) => r.addEventListener('change', update));
    // Pay with: M-Pesa or card/bank – swap the wording.
    const syncPay = () => {
        const pay = form.querySelector('[data-donate-pay]:checked')?.value || form.querySelector('input[name="pay_with"]')?.value || 'mpesa';
        form.querySelectorAll('[data-pay-show]').forEach((el) => el.classList.toggle('hidden', el.dataset.payShow !== pay));
        const phone = form.querySelector('#d-phone');
        if (phone) phone.placeholder = pay === 'card' ? 'Optional' : '0712 345 678';
    };
    form.querySelectorAll('[data-donate-pay]').forEach((r) => r.addEventListener('change', syncPay));
    syncPay();
    const anon = form.querySelector('[data-donate-anon]'), nameBox = form.querySelector('[data-donate-name]');
    const syncAnon = () => { nameBox.classList.toggle('opacity-40', anon.checked); nameBox.querySelector('input').disabled = anon.checked; };
    anon.addEventListener('change', syncAnon); syncAnon();
    form.addEventListener('submit', (e) => {
        const n = parseInt(hidden.value, 10) || 0;
        if (n < cfg.min) { e.preventDefault(); custom.focus(); update(); return; }
        const card = form.querySelector('[data-donate-pay]:checked')?.value === 'card';
        const btn = form.querySelector('[data-donate-submit]'); btn.disabled = true; label.textContent = card ? 'Opening the secure payment page…' : 'Sending the M-Pesa request…';
    });
    update();
})();

/* ---------- Donate: wait for the M-Pesa PIN ---------- */
(() => {
    const box = document.querySelector('[data-donation-status]');
    if (!box || box.dataset.donationStatus !== 'pending') return;
    const show = (state) => box.querySelectorAll('[data-state]').forEach((el) => el.classList.toggle('hidden', el.dataset.state !== state));
    let tries = 0;
    const poll = async () => {
        tries++;
        try {
            const r = await fetch(box.dataset.donationUrl, { headers: { Accept: 'application/json' } });
            const d = await r.json();
            if (d.status === 'paid') { window.location.reload(); return; }
            if (d.status === 'failed' || d.status === 'cancelled') {
                if (d.message) box.querySelector('[data-failed-message]').textContent = d.message;
                show('failed'); return;
            }
        } catch (e) { /* try again */ }
        if (tries < 80) setTimeout(poll, tries < 10 ? 3000 : 6000);
    };
    setTimeout(poll, 4000);
})();

/* ---------- Generic dialogs: <button data-dialog-open="id"> / [data-dialog-close] ---------- */
document.querySelectorAll('[data-dialog-open]').forEach((b) => b.addEventListener('click', () => document.getElementById(b.dataset.dialogOpen)?.showModal()));
document.querySelectorAll('dialog [data-dialog-close]').forEach((b) => b.addEventListener('click', () => b.closest('dialog').close()));

/* ---------- Embedded pages (clerking inside the consultation room): stay embedded ---------- */
if (document.querySelector('[data-embedded]')) {
    document.querySelectorAll('form').forEach((f) => {
        if (!f.querySelector('input[name="embed"]')) {
            const i = document.createElement('input');
            i.type = 'hidden'; i.name = 'embed'; i.value = '1';
            f.appendChild(i);
        }
    });
    document.querySelectorAll('a[href]').forEach((a) => {
        try {
            const u = new URL(a.href, location.href);
            if (u.origin === location.origin && a.target !== '_blank' && !u.searchParams.has('embed')) {
                u.searchParams.set('embed', '1');
                a.href = u.toString();
            }
        } catch (e) { /* ignore */ }
    });
}

/* ---------- Consultation room: Zoom Meeting SDK (Component View), loaded only on this page ---------- */
(() => {
    const room = document.querySelector('[data-zoom-room]');
    if (!room) return;
    const $ = (s) => room.querySelector(s);
    const lobby = $('[data-room-lobby]'), rootEl = $('[data-room-root]'), startBtn = $('[data-room-start]');
    const errorBox = $('[data-room-error]'), bar = $('[data-room-bar]'), stateText = $('[data-room-state]'), dot = $('[data-room-dot]');
    const isHost = room.dataset.role === 'host';
    let client = null;

    // Zoom's SDK comes from Zoom's CDN (it needs its own React 18, separate from this site's build).
    const loadScript = (src) => new Promise((resolve, reject) => {
        const s = document.createElement('script');
        s.src = src; s.async = false;
        s.onload = resolve;
        s.onerror = () => reject(new Error(`could not load ${src}`));
        document.head.appendChild(s);
    });
    const loadZoomSdk = async (v) => {
        if (window.ZoomMtgEmbedded) return window.ZoomMtgEmbedded;
        const base = `https://source.zoom.us/${v}/lib/vendor`;
        for (const lib of ['react', 'react-dom', 'redux', 'redux-thunk', 'react-redux', 'lodash']) {
            await loadScript(`${base}/${lib}.min.js`);
        }
        await loadScript(`https://source.zoom.us/zoom-meeting-embedded-${v}.min.js`);
        if (!window.ZoomMtgEmbedded) throw new Error('the Zoom video library did not load');
        return window.ZoomMtgEmbedded;
    };

    if (window.matchMedia('(pointer: coarse)').matches || window.innerWidth < 800) {
        $('[data-room-mobile]')?.classList.remove('hidden');
    }

    const showError = (msg) => {
        errorBox.textContent = msg;
        errorBox.classList.remove('hidden');
        startBtn.disabled = false;
        startBtn.lastChild.textContent = isHost ? ' Try again' : ' Try again';
    };

    const size = () => {
        const w = Math.max(320, Math.floor(rootEl.clientWidth));
        const h = Math.max(240, Math.floor(rootEl.clientHeight || (w * 9) / 16));
        return { width: w, height: h };
    };

    startBtn.addEventListener('click', async () => {
        startBtn.disabled = true;
        errorBox.classList.add('hidden');
        startBtn.lastChild.textContent = ' Connecting…';
        try {
            const res = await fetch(room.dataset.joinUrl, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
            });
            const cfg = await res.json().catch(() => ({}));
            if (!res.ok) throw new Error(cfg.message || 'The video room could not be opened.');

            const ZoomMtgEmbedded = await loadZoomSdk(room.dataset.sdkVersion || '6.2.0');
            client = ZoomMtgEmbedded.createClient();
            await client.init({
                zoomAppRoot: rootEl,
                language: 'en-US',
                patchJsMedia: true,
                leaveOnPageUnload: true,
                customize: { video: { isResizable: true, viewSizes: { default: size() } } },
            });
            client.on('connection-change', (p) => {
                const s = p?.state || '';
                stateText.textContent = s === 'Connected' ? 'Connected' : s === 'Reconnecting' ? 'Reconnecting…' : s === 'Closed' ? 'Session ended' : s;
                dot.className = `size-2 rounded-full ${s === 'Connected' ? 'bg-emerald-400' : s === 'Reconnecting' ? 'bg-amber-400' : 'bg-slate-400'}`;
                if (s === 'Closed') {
                    lobby.classList.remove('hidden');
                    startBtn.disabled = false;
                    startBtn.lastChild.textContent = isHost ? ' Start again' : ' Join again';
                }
            });
            await client.join({
                signature: cfg.signature,
                meetingNumber: cfg.meetingNumber,
                password: cfg.password,
                userName: cfg.userName,
                userEmail: cfg.userEmail,
                ...(cfg.zak ? { zak: cfg.zak } : {}),
            });
            lobby.classList.add('hidden');
            bar.classList.remove('hidden');
            bar.classList.add('flex');
        } catch (e) {
            console.error(e);
            const reason = String(e?.reason || e?.message || 'Unknown error');
            let msg = `Could not ${isHost ? 'start' : 'join'} the video: ${reason.replace(/\.+$/, '')}. You can use the Zoom app link below.`;
            if (/other meetings in progress/i.test(reason)) {
                msg = isHost
                    ? 'Your Zoom host account is already running another meeting (one host can only run one meeting at a time). End it in the Zoom app or at zoom.us → Meetings, then press Try again. To run sessions at the same time, give each clinician their own Zoom user (Clinicians → Edit → Zoom host email).'
                    : 'Your clinician is finishing another session. Please wait a minute and press Try again.';
            } else if (/not started|host has not joined|waiting for the host/i.test(reason)) {
                msg = 'Your clinician hasn’t started the session yet. Please wait a moment and press Try again.';
            } else if (/signature/i.test(reason)) {
                msg = 'Zoom rejected the connection key. Check the Meeting SDK Client ID and secret in Settings → Telepsychiatry & Zoom.';
            }
            showError(msg);
        }
    });

    $('[data-room-leave]')?.addEventListener('click', async () => {
        try { await client?.leaveMeeting(); } catch (e) { /* ignore */ }
        lobby.classList.remove('hidden');
        bar.classList.add('hidden');
        bar.classList.remove('flex');
        startBtn.disabled = false;
        startBtn.lastChild.textContent = isHost ? ' Start again' : ' Join again';
    });

    // Clinician: switch between side-by-side and stacked.
    document.querySelector('[data-room-layout]')?.addEventListener('click', () => {
        document.querySelector('[data-room-grid]')?.classList.toggle('lg:grid-cols-[minmax(0,1.15fr)_minmax(26rem,1fr)]');
    });
})();

/* ---------- Suggestions & complaints: anonymous hides the contact fields ---------- */
document.querySelectorAll('[data-feedback-form]').forEach((form) => {
    const anon = form.querySelector('[data-fb-anon]'), contact = form.querySelector('[data-fb-contact]');
    const sync = () => {
        contact.classList.toggle('hidden', anon.checked);
        contact.querySelectorAll('input').forEach((i) => { i.disabled = anon.checked; });
    };
    anon.addEventListener('change', sync);
    sync();
});
