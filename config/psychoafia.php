<?php

/*
|--------------------------------------------------------------------------
| Psycho Afia – default site settings
|--------------------------------------------------------------------------
| These are the defaults. Almost everything here can be changed from
| Admin → Settings; saved values override this file on every request
| (see App\Providers\AppServiceProvider).
*/

return [

    /* ---------------- General ---------------- */
    'name' => env('CLINIC_NAME', 'Psycho Afia'),
    'tagline' => env('CLINIC_TAGLINE', 'Psychiatry · Psychotherapy · Wellness'),
    'description' => 'Specialist psychiatric assessment, psychotherapy, addiction care and secure telepsychiatry, delivered by qualified psychiatrists and clinical psychologists.',
    'currency' => 'KES',
    'timezone' => 'Africa/Nairobi',

    'branding' => [
        'logo' => null,      // path on the public disk, uploaded in Settings → General
        'favicon' => null,
    ],

    'social' => [
        'facebook' => null,
        'instagram' => null,
        'x' => null,
        'linkedin' => null,
        'tiktok' => null,
        'youtube' => null,
    ],

    /* ---------------- Website content ---------------- */
    'announcement' => [
        'enabled' => false,
        'text' => 'Now offering evening video consultations.',
        'link_text' => 'Book now',
        'link_url' => '/book',
    ],

    'home' => [
        'hero_eyebrow' => 'Mental health care in Kenya',
        'hero_title' => 'Mental health care at your own pace',
        'hero_highlight' => null,
        'hero_text' => 'Find a psychiatrist, psychologist or psychiatric clinical officer. Meet online or visit a clinic near you.',
        'about_image' => null,
        'hero_image' => null,
        'hero_view' => true,
        'hero_view_title' => 'Counselling room',
    ],

    'about' => [
        'intro' => 'We bring together psychiatrists and clinical psychologists to offer assessment, treatment and ongoing support, in the clinic and online.',
        'body' => "Mental health conditions are common and treatable. We believe everyone deserves care that is respectful, private and grounded in the best available evidence.\n\nEvery person we see gets time to be heard. We explain options clearly, involve you in decisions and, with your permission, the people who support you.\n\nWhether you need a diagnosis, a second opinion, medication review, therapy or help with addiction, our team works together so your care is joined up.",
    ],

    'footer_blurb' => 'Confidential, evidence-based mental health care for adults and families, in person and online.',

    /* ---------------- Contact ---------------- */
    'contact' => [
        'phone' => env('CLINIC_PHONE', '+254 700 000 000'),
        'whatsapp' => env('CLINIC_WHATSAPP', '254700000000'), // digits only, used for wa.me link
        'email' => env('CLINIC_EMAIL', 'info@example.com'),
        'address' => env('CLINIC_ADDRESS', 'Kisumu, Kenya'),
        'hours' => env('CLINIC_HOURS', 'Mon – Fri 8:00am – 5:00pm · Sat 9:00am – 1:00pm'),
        'map_embed' => null, // Google Maps "Embed a map" src URL
    ],

    // Shown in the crisis strip, footer and booking page. Verify periodically.
    'crisis_lines' => [
        ['name' => 'Emergency services', 'number' => '999 / 112', 'tel' => '999', 'note' => '24/7'],
        ['name' => 'Kenya Red Cross', 'number' => '1199', 'tel' => '1199', 'note' => 'Toll-free, 24/7'],
        ['name' => 'Befrienders Kenya Suicide Prevention Helpline', 'number' => '+254 722 178 177', 'tel' => '+254722178177', 'note' => 'Call, SMS or WhatsApp'],
        ['name' => 'Childline Kenya', 'number' => '116', 'tel' => '116', 'note' => 'Toll-free, 24/7 – for children and young people'],
        ['name' => 'Gender-based violence helpline', 'number' => '1195', 'tel' => '1195', 'note' => 'Toll-free, 24/7'],
        ['name' => 'NACADA alcohol & drugs helpline', 'number' => '1192', 'tel' => '1192', 'note' => 'Toll-free'],
    ],

    /* ---------------- Booking & accounts ---------------- */
    'booking' => [
        'enabled' => true,
        'allow_guest' => true,
        'max_days_ahead' => 180,
        'notice' => null,   // optional message shown at the top of the booking form
        'consent_otp' => true,
        'consent_text' => "CONSENT TO ASSESSMENT AND TREATMENT\n\nI agree to be assessed and, where appropriate, treated by the clinicians of this clinic (psychiatrists, psychologists, counsellors and nurses).\n\nWhat this means\n• The clinician will ask about my symptoms, history, family and social circumstances, and may examine me or ask for tests.\n• Treatment options (medication, talking therapies, counselling or referral) will be explained to me, including their benefits, risks and alternatives, before I agree to them.\n• I may ask questions at any time and may refuse or stop any treatment.\n\nConfidentiality\n• What I share is confidential and is kept in a secure medical record.\n• It will only be shared without my permission where the law requires it, or where there is a serious risk of harm to me or to others.\n• With my permission, information may be shared with other health workers involved in my care.\n\nVideo consultations\n• If my consultation is by video, I will take part from a private place, and the session will not be recorded without my agreement.\n\nMy rights\n• I can withdraw this consent at any time by telling the clinic.\n• I can ask to see my records, and to correct anything that is wrong.\n\nBy ticking the box and confirming with the code sent to my phone, I confirm that I have read and understood this consent and agree to it.", // patient consents to assessment & treatment and confirms with a code sent by SMS + email
    ],

    'registration' => [
        'patients_open' => true,
        'doctors_open' => true,
        // Email activation: new accounts must click a link before they can use their account.
        'verify_patients' => false,
        'verify_doctors' => false,
        'verify_expiry_hours' => 48,
    ],

    // Clinic days, capacity and overbooking (Admin → Clinic schedule). Sessions live in the database.
    'queue' => [
        'enabled' => true,
        'avg_consult_minutes' => 20,    // used for the estimated wait shown to patients
        'checkin_opens_minutes' => 60,  // patients can check in this long before their booked time
        'referral_enabled' => true,     // offer referral to another consultant when not seen in time
        'referral_after_hours' => 6,    // hours after the booked time
    ],

    'prescriptions' => [
        'enabled' => true,
        'valid_days' => 30,             // a one-time prescription can be dispensed within this many days
    ],

    'google' => [
        'enabled' => false,             // "Continue with Google" on sign-in / create account
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'allow_signup' => true,         // new patients can create an account with Google
        'staff' => true,                // staff & clinicians may use Google for their existing account
    ],

    'doctors' => [
        'earnings_enabled' => true,     // show "My earnings" in the clinician portal
        'earnings_share' => 80,         // % of paid fees shown as the clinician's earnings
        'own_fees' => true,             // clinicians set their own fee per service (Profile & fees)
        'fee_min' => null,              // optional lowest fee a clinician may set (KSh)
        'fee_max' => null,              // optional highest fee a clinician may set (KSh)
    ],

    'facilities' => [
        'enabled' => true,              // "Our clinics" menu: facilities near the patient; suggestions listed after verification
    ],

    'audit' => [
        'enabled' => true,              // record who opens / changes / prints patient records (Admin → Audit trail)
    ],

    'pharmacies' => [
        'enabled' => true,              // send prescriptions to registered partner pharmacies
        'applications_open' => true,    // pharmacies can apply to join at /pharmacies/join
    ],

    'clinical' => [
        'child_max_age' => 16,
        'doctors_set_clinic_forms' => true, // clinicians can tick a clinic's forms from the clerking screen
        'child_form' => 'child',        // child (JOOTRH detailed) | child_4b (Part 4B)
        'adult_form' => 'general',      // general (JOOTRH Part 4A) | adult (short form)          // patients up to this age (in years, on the visit date) get the child & adolescent clerking form
    ],

    'licenses' => [
        'enabled' => true,              // track clinicians' practising licences
        'required_at_signup' => true,   // doctors must upload a licence copy when registering
        'warn_days' => 30,              // show a "renew soon" banner this many days before expiry
        'reminder_days' => '30,14,7,1', // email/SMS the doctor on these days before expiry (and on expiry)
        'max_upload_kb' => 5120,
        'max_grace_days' => 60,         // longest "keep working while renewing" allowance an admin can give
        'ai_read' => true,              // let the AI read the licence number and dates from the uploaded copy (needs Self-assessment & AI set up)
    ],

    'schedule' => [
        'days' => [1, 2, 3, 4, 5, 6],      // ISO weekdays the clinic is open: 1 = Monday … 7 = Sunday
        'daily_capacity' => 25,            // max bookings per day across all sessions (null = no daily limit)
        'allow_overbooking' => false,      // let people book a full session/day (flagged for staff)
        'min_notice_hours' => 2,           // a session must start at least this many hours after booking
        'hold_minutes' => 30,              // unpaid bookings hold a place for this long
        'slot_minutes' => 30,              // time steps offered when confirming an appointment
    ],

    // Fallback labels for bookings made before sessions were configurable.
    'preferred_times' => [
        'morning' => 'Morning (8am – 12pm)',
        'afternoon' => 'Afternoon (12pm – 4pm)',
        'evening' => 'Late afternoon (4pm – 6pm)',
    ],

    'modes' => [
        'in_person' => 'In person at the clinic',
        'telepsychiatry' => 'Telepsychiatry (secure video)',
    ],

    /* ---------------- Telepsychiatry ---------------- */
    'telepsychiatry' => [
        'enabled' => true,                 // accept video consultation requests
        'show_page' => true,               // public /telepsychiatry page + menu link
        'page_title' => 'Telepsychiatry: specialist care by secure video',
        'page_intro' => 'See a psychiatrist or clinical psychologist from home, work or wherever you feel comfortable. Our video consultations are private, secure and just as thorough as an in-person visit.',
        'requirements' => "A smartphone, tablet or computer with a camera and microphone\nA stable internet connection (Wi-Fi or 4G)\nA private, quiet room where you won’t be overheard\nYour phone nearby, in case the connection drops",
        'not_suitable' => 'Video consultations are not suitable in an emergency or if you are at immediate risk of harm. In that case please call 999 / 112 or Kenya Red Cross on 1199, or go to the nearest hospital.',
        'require_location' => true,        // ask where the patient will be during the session
        'join_opens_minutes' => 15,        // join button appears this many minutes before the start
        'default_duration' => 45,          // minutes, when the service has no duration
        'provider' => 'manual',            // zoom | manual
    ],

    /* ---------------- Zoom (Server-to-Server OAuth) ---------------- */
    'zoom' => [
        'account_id' => null,
        'client_id' => null,
        'client_secret' => null,           // stored encrypted
        'host_user' => null,               // email of the Zoom user who hosts meetings by default
        'waiting_room' => true,
        'passcode' => true,
        'join_before_host' => false,
        'mute_on_entry' => false,
        'auto_recording' => 'none',        // none | cloud | local  (recording needs patient consent)
        // In-system consultation room (Zoom Meeting SDK – a "General app" with Meeting SDK switched on)
        'embed' => true,
        'sdk_version' => '6.2.0',          // Zoom Meeting SDK for Web, loaded from source.zoom.us
        'sdk_client_id' => null,
        'sdk_client_secret' => null,       // stored encrypted
    ],

    /* ---------------- Payments ---------------- */
    'payments' => [
        'enabled' => false,            // collect booking fees online / record cash
        'require_at_booking' => true,  // ask for payment straight after the booking form
        'mpesa' => true,               // offer M-Pesa (STK push)
        'cash' => true,                // offer "pay cash at the clinic"
        'card' => false,               // offer card / bank through Pesapal
        'default_method' => 'mpesa',   // mpesa | card | cash – pre-selected on the payment page
        'guest_cash' => true,          // guests (no account) may choose cash
    ],

    /* ---------------- Card & bank payments (Pesapal API 3.0) ---------------- */
    'pesapal' => [
        'environment' => 'sandbox',    // sandbox | live
        'consumer_key' => null,
        'consumer_secret' => null,     // stored encrypted
        'currency' => 'KES',
        'label' => 'Card or bank',
        'callback_base_url' => null,   // public https address for notifications; blank = M-Pesa callback address / APP_URL
    ],

    // Donate: the care fund that sponsors therapy for people who cannot afford it.
    'donations' => [
        'enabled' => true,
        'fund_name' => null,             // empty = "{clinic name} Care Fund"
        'title' => 'Sponsor therapy for someone who cannot afford it',
        'intro' => 'Many Kenyans reach out for help and stop at the cost. Your gift pays directly for therapy sessions with our verified clinicians – no commission is taken from donations.',
        'session_cost' => 2500,          // KES – used for "sessions funded"
        'amounts' => '500,1500,2500,5000,10000',
        'default_amount' => 2500,
        'min_amount' => 50,
        'monthly' => true,               // offer "Monthly giving" (monthly SMS/email reminder)
        'show_stats' => true,
        'card' => true,                  // offer card / bank (Pesapal) on the Donate page when Pesapal is set up
        'opening_total' => 0,            // money raised before going online (KES), added to "Raised so far"
        'uses' => "Subsidised sessions for patients who cannot afford care.\nCrisis follow-up calls for people who reached out for help.\nGroup therapy and community workshops in under-served counties.\nTransport support for patients attending in person.",
    ],

    /* ---------------- Express (VIP / priority) service ---------------- */
    'express' => [
        'enabled' => false,
        'name' => 'Express (VIP)',
        'description' => 'Priority handling: we confirm your appointment first, you get priority places even when sessions are full, and you are seen with minimal waiting.',
        'surcharge_type' => 'fixed',     // fixed | percent (of the service charge)
        'surcharge' => 2000,             // KES, or % when percent
        'bypass_capacity' => true,       // express bookings may take a place in a full session/day
        'min_notice_hours' => 0,         // express can book at shorter notice (0 = any upcoming session today)
        'response_promise' => 'We will contact you within 2 hours during clinic hours.',
        'require_online_payment' => true, // express must be paid by M-Pesa (no "cash at clinic")
    ],

    /* ---------------- M-Pesa Daraja (M-Pesa Express / STK push) ---------------- */
    'mpesa' => [
        'environment' => 'sandbox',    // sandbox | live
        'type' => 'paybill',           // paybill | till
        'shortcode' => '174379',       // Business shortcode (paybill, or store/HO number for a till)
        'till_number' => null,         // Buy Goods till number (only for type = till)
        'passkey' => null,             // stored encrypted
        'consumer_key' => null,
        'consumer_secret' => null,     // stored encrypted
        'account_reference' => 'PSYCHOAFIA',
        'callback_base_url' => null,   // e.g. https://abc.ngrok-free.app when testing locally; blank = APP_URL
    ],

    /* ---------------- Self-screening & AI ---------------- */
    'screening' => [
        'enabled' => true,
        'wellness' => true,            // Wellness self-assessment (with AI summary when available)
        'who5' => true,                // WHO-5 Wellbeing Index
        'phq9' => true,                // PHQ-9 mood (depression) screen
        'gad7' => true,                // GAD-7 anxiety screen
        'allow_share' => true,         // patients can share results with the clinic
        'public' => true,              // free screening on the home page for anyone (not saved)
        'disclaimer' => 'Self-screening tools give a summary of how you have been feeling. They are not a diagnosis and do not replace a consultation with a qualified clinician.',
    ],

    'ai' => [
        'enabled' => false,            // AI-written, plain-language summaries of screening results
        'api_key' => null,             // Anthropic API key, stored encrypted
        'model' => 'claude-haiku-5-5',
        'max_tokens' => 700,
    ],

    /* ---------------- Email (SMTP) ---------------- */
    'email' => [
        'enabled' => false,          // off = emails are written to storage/logs/laravel.log
        'host' => 'smtp.gmail.com',
        'port' => 587,
        'encryption' => 'tls',       // tls | ssl | none
        'username' => null,
        'password' => null,          // stored encrypted
        'from_address' => 'no-reply@example.com',
        'from_name' => 'Psycho Afia',
    ],

    // Staff alerts (new bookings, messages, doctor sign-ups)
    'notify_email' => env('CLINIC_NOTIFY_EMAIL'),
    'notify_sms' => null,

    /* ---------------- SMS ---------------- */
    'sms' => [
        'enabled' => false,
        'provider' => 'advanta',     // advanta | log
        'endpoint' => 'https://quicksms.advantasms.com/api/services/sendsms/',
        'api_key' => null,           // stored encrypted
        'partner_id' => null,
        'sender_id' => null,         // shortcode / sender name, e.g. PSYCHOAFIA
    ],

    /* ---------------- Patient notifications ---------------- */
    // Placeholders: {name} {reference} {service} {doctor} {date} {time} {mode} {clinic} {phone} {link}
    'notify' => [
        'received' => [
            'sms' => true,
            'email' => true,
            'sms_text' => 'Hi {name}, {clinic} has received your appointment request {reference}. We will call you to confirm a time. Help: {phone}',
            'email_subject' => 'We received your appointment request ({reference})',
            'email_body' => "Hello {name},\n\nThank you for contacting {clinic}. We have received your request for {service} ({mode}) on {date}.\n\nOur team will contact you shortly to confirm the exact time.\n\nYour reference is {reference}.\n\nIf you need help sooner, call us on {phone}.",
        ],
        'confirmed' => [
            'sms' => true,
            'email' => true,
            'sms_text' => 'Hi {name}, your {clinic} appointment is confirmed for {date} at {time} with {doctor} ({mode}). Ref {reference}. Help: {phone}',
            'email_subject' => 'Your appointment is confirmed – {date} at {time}',
            'email_body' => "Hello {name},\n\nYour appointment is confirmed.\n\nDate: {date}\nTime: {time}\nClinician: {doctor}\nType: {mode}\nReference: {reference}\n\nOn the day, check in and follow your place in the queue here (the doctor will call you from it):\n{room_link}\n\nIf you need to change or cancel, please call {phone} or manage it here: {link}",
        ],
        // Used instead of "confirmed" for video appointments that have a join link.
        'confirmed_video' => [
            'sms_text' => 'Hi {name}, your {clinic} video consultation is confirmed for {date} at {time} with {doctor}. Join: {join_link} {meeting_password_line}Ref {reference}',
            'email_subject' => 'Your video consultation is confirmed – {date} at {time}',
            'email_body' => "Hello {name},\n\nYour video consultation is confirmed.\n\nDate: {date}\nTime: {time}\nClinician: {doctor}\nReference: {reference}\n\nJoin link: {join_link}\n{meeting_password_line}\nBefore your session:\n• Find a private, quiet room\n• Charge your phone or laptop and check your internet\n• Join 5 minutes early – you may wait briefly in the waiting room\n• Keep your phone nearby in case we need to call you\n\nIf you need to change or cancel, call {phone}.",
        ],
        'cancelled' => [
            'sms' => true,
            'email' => true,
            'sms_text' => 'Hi {name}, your {clinic} appointment {reference} has been cancelled. To rebook call {phone}.',
            'email_subject' => 'Appointment {reference} cancelled',
            'email_body' => "Hello {name},\n\nYour appointment {reference} has been cancelled.\n\nIf this is unexpected, or you would like to rebook, please call us on {phone}.",
        ],
        'doctor_approved' => [
            'email' => true,
        ],
        // ---- Clinician notifications. Placeholders: {doctor} {patient} {reference} {service} {date} {time} {mode} {clinic} {link} {express} {reason} {from_doctor}
        'doctor_booking' => [          // a paid/submitted booking assigned to them
            'sms' => true,
            'email' => true,
            'sms_text' => '{express}New appointment: {patient}, {service} ({mode}) on {date}, {time}. Ref {reference}. Please confirm: {link}',
            'email_subject' => '{express}New appointment request – {patient}, {date}',
            'email_body' => "Hello {doctor},\n\nYou have a new appointment request.\n\nPatient: {patient}\nService: {service}\nType: {mode}\nRequested: {date}, {time}\nReference: {reference}\n\nPlease review and confirm a time, or transfer it if you're not available.",
        ],
        'doctor_open' => [             // no clinician chosen: tell the clinicians on that session's rota
            'sms' => false,
            'email' => true,
            'email_subject' => 'Open appointment request in your session – {date}, {time}',
            'email_body' => "Hello {doctor},\n\nA patient has booked {service} ({mode}) in your session on {date}, {time} without choosing a clinician.\n\nReference: {reference}\n\nOpen your doctor panel to take it.",
        ],
        'doctor_transfer' => [         // a patient transferred to them
            'sms' => true,
            'email' => true,
            'sms_text' => '{express}{from_doctor} transferred {patient} ({service}, {date} {time}) to you. Ref {reference}. {link}',
            'email_subject' => '{express}Patient transferred to you – {patient}, {date}',
            'email_body' => "Hello {doctor},\n\n{from_doctor} has transferred this appointment to you.\n\nPatient: {patient}\nService: {service}\nType: {mode}\nDate: {date}, {time}\nReference: {reference}\nReason: {reason}\n\nPlease review it in your doctor panel.",
        ],
        'queue_call' => [              // the doctor calls the patient from the queue
            'sms' => true,
            'email' => true,
            'sms_text' => '{name}, {doctor} is ready to see you now. {join_line}',
            'email_subject' => 'It’s your turn – {doctor} is ready to see you',
            'email_body' => "Hello {name},\n\n{doctor} is ready to see you now.\n\n{join_line}",
            'join_remote' => 'Join the video consultation: {join_url}{password_line}',
            'join_in_person' => 'Please proceed to the consultation room.',
        ],
        'referral_offer' => [          // patient not seen N hours after the booked time
            'sms' => true,
            'email' => true,
            'sms_text' => '{name}, sorry you have not yet been seen at {clinic} ({reference}). Would you like to be referred to another consultant? YES: {yes_link}  NO: {no_link}',
            'email_subject' => 'Would you like to see another consultant? – {reference}',
            'email_body' => "Hello {name},\n\nWe’re sorry – you were booked for {booked_time} and have not yet been seen by {doctor}.\n\nWould you like us to refer you to another available consultant? If you agree, you’ll be placed first in their queue.\n\nYes, refer me: {yes_link}\nNo, I’ll keep waiting: {no_link}",
        ],
        'referral_done' => [           // patient accepted and was moved
            'sms' => true,
            'email' => true,
            'sms_text' => '{name}, you have been referred to {doctor} and are first in the queue. Follow your waiting room: {room_link}',
            'email_subject' => 'You are first in line with {doctor}',
            'email_body' => "Hello {name},\n\nAs you asked, you have been referred to {doctor} and placed first in their queue. Keep your waiting room open – it will show the join button as soon as you are called:\n\n{room_link}",
        ],
        'license_expiry' => [          // clinician licence about to expire / expired
            'sms' => true,
            'email' => true,
            'sms_text' => 'Dear {doctor}, your practising licence on {clinic} {status_text}. Please upload your renewed licence: {link}',
            'email_subject' => 'Your practising licence {status_text}',
            'email_body' => "Dear {doctor},\n\nYour practising licence (no. {license_number}) on record with {clinic} {status_text} ({expiry_date}).\n\nPlease sign in and upload a copy of your renewed licence with its new activation and expiry dates. While a licence is expired you can't access your clinical panel or receive bookings.",
        ],
        'plan' => [                    // medication plan + follow-up date sent to the patient after clerking
            'sms' => true,
            'email' => true,
            'sms_text' => 'Hello {name}, your treatment plan from {clinic} has been sent to your email. {follow_up_line}',
            'email_subject' => 'Your treatment plan – {clinic}',
            'email_body' => "Hello {name},\n\nThank you for visiting {clinic} on {visit_date}. Below is the medication plan {doctor} prepared for you.\n\nPlease take your medicines exactly as shown and don't stop or change them without talking to us first.\n\n{follow_up_line}",
        ],
        'follow_up_reminder' => [      // reminder before the follow-up date (needs the scheduler running)
            'sms' => true,
            'email' => true,
            'days_before' => 1,
            'sms_text' => 'Reminder: {name}, your follow-up review at {clinic} is on {follow_up_date}. Call {phone} to reschedule.',
            'email_subject' => 'Reminder: your follow-up on {follow_up_date}',
            'email_body' => "Hello {name},\n\nThis is a reminder that your follow-up review with {doctor} at {clinic} is on {follow_up_date}.\n\nPlease bring your medicines and any results you have. If you can't make it, call us on {phone}.",
        ],
        'doctor_triage' => [           // patient triaged Emergency or Urgent (also goes to the clinic alert contacts)
            'sms' => true,
            'email' => true,
            'sms_text' => '{triage} TRIAGE: {patient} ({reference}) needs to be seen {when}. Flags: {flags}. {link}',
            'email_subject' => '{triage} triage – {patient}, {reference}',
            'email_body' => "Hello {doctor},\n\n{patient} has been triaged as {triage} by {nurse}.\n\nComplaint: {complaint}\nFlags: {flags}\nVitals: {vitals}\n\nPlease see the patient {when}.",
        ],
        'patient_transfer' => [        // tell the patient their clinician changed
            'sms' => true,
            'email' => true,
            'sms_text' => 'Hi {name}, your {clinic} appointment {reference} on {date} will now be with {doctor}. Questions? Call {phone}.',
            'email_subject' => 'Your appointment {reference} – change of clinician',
            'email_body' => "Hello {name},\n\nYour appointment on {date} will now be with {doctor}. Everything else stays the same.\n\nIf you have any questions, please call {phone}.",
        ],

        // Placeholders: {name} {link} {hours} {clinic} {phone}
        'verify' => [
            'email_subject' => 'Activate your {clinic} account',
            'email_body' => "Hello {name},\n\nThank you for creating an account with {clinic}.\n\nPlease confirm your email address to activate your account by clicking the button below. The link expires in {hours} hours.\n\nIf you did not create this account, you can ignore this email.",
        ],
    ],
];
