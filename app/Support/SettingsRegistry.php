<?php

namespace App\Support;

/**
 * Every setting the admin can edit, grouped into tabs and sections.
 * Keys are dot paths inside config('psychoafia').
 *
 * Field types: text, textarea, textarea-lg, email, url, number, toggle, select, secret, image
 */
class SettingsRegistry
{
    /** Values stored encrypted in the database. */
    public const SECRETS = ['email.password', 'sms.api_key', 'zoom.client_secret', 'zoom.sdk_client_secret', 'mpesa.passkey', 'mpesa.consumer_secret', 'pesapal.consumer_secret', 'ai.api_key', 'google.client_secret'];

    public static function tabs(): array
    {
        return [
            'general' => [
                'permission' => 'settings.manage',
                'label' => 'General',
                'icon' => 'sparkles',
                'intro' => 'Clinic identity, branding, time zone and social media links.',
                'sections' => [
                    'Clinic identity' => [
                        'name' => self::f('text', 'Clinic name', 'required|string|max:80'),
                        'tagline' => self::f('text', 'Tagline', 'nullable|string|max:120', 'Shown under the logo.'),
                        'description' => self::f('textarea', 'Website description', 'nullable|string|max:300', 'Used by Google and in link previews on WhatsApp and Facebook.', wide: true),
                    ],
                    'Branding' => [
                        'branding.logo' => self::f('image', 'Logo', 'nullable|image:allow_svg|mimes:png,jpg,jpeg,webp,svg|max:2048', 'PNG or SVG with a transparent background works best. Shown about 44px tall.'),
                        'branding.favicon' => self::f('image', 'Browser tab icon (favicon)', 'nullable|file|mimes:png,ico,svg|max:512', 'Square PNG, 64×64 or larger.'),
                    ],
                    'Regional' => [
                        'timezone' => self::f('select', 'Time zone', 'required|timezone', null, ['Africa/Nairobi' => 'Africa/Nairobi (EAT)', 'Africa/Kampala' => 'Africa/Kampala', 'Africa/Dar_es_Salaam' => 'Africa/Dar_es_Salaam', 'Africa/Kigali' => 'Africa/Kigali', 'Africa/Lagos' => 'Africa/Lagos', 'Africa/Johannesburg' => 'Africa/Johannesburg', 'Europe/London' => 'Europe/London', 'UTC' => 'UTC']),
                        'currency' => self::f('text', 'Currency code', 'required|string|max:5', 'Shown before service fees, e.g. KES.'),
                    ],
                    'Social media' => [
                        'social.facebook' => self::f('url', 'Facebook page URL', 'nullable|url|max:255'),
                        'social.instagram' => self::f('url', 'Instagram URL', 'nullable|url|max:255'),
                        'social.x' => self::f('url', 'X (Twitter) URL', 'nullable|url|max:255'),
                        'social.linkedin' => self::f('url', 'LinkedIn URL', 'nullable|url|max:255'),
                        'social.tiktok' => self::f('url', 'TikTok URL', 'nullable|url|max:255'),
                        'social.youtube' => self::f('url', 'YouTube URL', 'nullable|url|max:255'),
                    ],
                ],
            ],

            'content' => [
                'permission' => 'content.manage',
                'label' => 'Website content',
                'icon' => 'pencil',
                'intro' => 'Text and images on the public website.',
                'sections' => [
                    'Announcement bar' => [
                        'announcement.enabled' => self::f('toggle', 'Show announcement bar', 'boolean', 'A slim banner above the menu on every page.'),
                        'announcement.text' => self::f('text', 'Message', 'nullable|string|max:160', null, wide: true),
                        'announcement.link_text' => self::f('text', 'Link text', 'nullable|string|max:40'),
                        'announcement.link_url' => self::f('text', 'Link address', 'nullable|string|max:255', 'A page on this site such as /book or /telepsychiatry, or a full address starting with https://. Leave empty to link to the booking page.'),
                    ],
                    'Home page' => [
                        'home.hero_eyebrow' => self::f('text', 'Small label above headline', 'nullable|string|max:80'),
                        'home.hero_highlight' => self::f('text', 'Headline – highlighted ending', 'nullable|string|max:80', 'Optional – shown in green after the headline.'),
                        'home.hero_title' => self::f('text', 'Headline', 'required|string|max:120', null, wide: true),
                        'home.hero_text' => self::f('textarea', 'Intro paragraph', 'nullable|string|max:600', null, wide: true),
                        'home.hero_image' => self::f('image', 'Hero photo', 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096', 'Shown on the right of the green hero panel, cropped to fill it. At least 1200px wide; a calm consultation works well.', wide: true),
                        'home.hero_view' => self::f('toggle', 'Show the “4D view” on the hero photo', 'boolean', 'Adds a 4D view button: a slow moving view of the room with viewpoint and time-of-day sliders.'),
                        'home.hero_view_title' => self::f('text', '4D view – room name', 'nullable|string|max:60', 'Shown as the pop-up title, e.g. “Counselling room”.'),
                        'home.about_image' => self::f('image', 'About section picture', 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096', 'Shown beside “About …” on the home page. A PNG with a transparent background looks best. Leave empty to use the built-in illustration.', wide: true),
                    ],
                    'About page' => [
                        'about.intro' => self::f('textarea', 'Intro', 'nullable|string|max:400', null, wide: true),
                        'about.body' => self::f('textarea-lg', 'Our approach', 'nullable|string|max:5000', 'Leave a blank line between paragraphs.', wide: true),
                    ],
                    'Footer' => [
                        'footer_blurb' => self::f('textarea', 'Footer text', 'nullable|string|max:300', null, wide: true),
                    ],
                ],
            ],

            'contact' => [
                'permission' => 'content.manage',
                'label' => 'Contact & crisis lines',
                'icon' => 'phone',
                'intro' => 'How patients reach you, and the emergency numbers shown on every page.',
                'sections' => [
                    'Contact details' => [
                        'contact.phone' => self::f('text', 'Phone', 'required|string|max:40'),
                        'contact.whatsapp' => self::f('text', 'WhatsApp number', 'nullable|regex:/^[0-9]{9,15}$/', 'Digits only with country code, e.g. 254712345678. Blank hides the WhatsApp button.'),
                        'contact.email' => self::f('email', 'Email', 'required|email|max:150'),
                        'contact.hours' => self::f('text', 'Opening hours', 'nullable|string|max:200'),
                        'contact.address' => self::f('text', 'Address', 'nullable|string|max:200', null, wide: true),
                        'contact.map_embed' => self::f('url', 'Google Maps embed link', 'nullable|url|starts_with:https://www.google.com/maps/embed|max:1000', 'In Google Maps: Share → Embed a map → copy only the src="…" link.', wide: true),
                    ],
                ],
                'crisis' => true,
            ],

            'booking' => [
                'permission' => 'settings.manage',
                'label' => 'Booking & accounts',
                'icon' => 'calendar',
                'intro' => 'Control online booking and who can create accounts.',
                'sections' => [
                    'Online booking' => [
                        'booking.enabled' => self::f('toggle', 'Accept online booking requests', 'boolean', 'When off, the booking page asks people to call instead.'),
                        'booking.allow_guest' => self::f('toggle', 'Allow booking without an account', 'boolean', 'When off, patients must log in or register first.'),
                        'booking.max_days_ahead' => self::f('number', 'How far ahead can people book (days)', 'required|integer|min:1|max:365'),
                        'booking.consent_text' => self::f('textarea', 'Consent form (default for every clinic)', 'nullable|string|max:20000', 'Shown when the patient ticks “I consent…” on the booking form. A clinic (service) can have its own consent form in Admin → Services.'),
                        'booking.consent_otp' => self::f('toggle', 'Consent to treatment confirmed by code', 'boolean', 'Patients tick “I consent to assessment and treatment” and enter a 6-digit code sent to their phone (SMS) and email before the booking is sent.'),
                        'booking.notice' => self::f('textarea', 'Notice on booking page', 'nullable|string|max:400', 'Optional, e.g. holiday closures.', wide: true),
                    ],
                    'Accounts' => [
                        'registration.patients_open' => self::f('toggle', 'Patients can create accounts', 'boolean'),
                        'registration.doctors_open' => self::f('toggle', 'Clinicians can apply to join', 'boolean', 'New clinician accounts always need admin approval.'),
                    ],
                    'Sign in with Google' => [
                        'google.enabled' => self::f('toggle', 'Show “Continue with Google”', 'boolean', 'On the sign-in and create-account pages. Needs the Client ID and secret below.'),
                        'google.client_id' => self::f('text', 'Google Client ID', 'nullable|string|max:255', 'Google Cloud Console → APIs & Services → Credentials → Create OAuth client ID (Web application). Authorised redirect URI: '.url('/auth/google/callback'), wide: true),
                        'google.client_secret' => self::f('secret', 'Google Client secret', 'nullable|string|max:255', null, wide: true),
                        'google.allow_signup' => self::f('toggle', 'New patients can create an account with Google', 'boolean', 'They confirm their phone number and the privacy notice first. Off = only existing accounts can use Google.'),
                        'google.staff' => self::f('toggle', 'Staff and clinicians can sign in with Google', 'boolean', 'Only into their existing account, matched by email. Approval and suspension rules still apply.'),
                    ],
                    'Account activation by email' => [
                        'registration.verify_patients' => self::f('toggle', 'Patients must activate their account by email', 'boolean', 'New patients get an activation link and can’t use the portal until they click it. Set up Email first.'),
                        'registration.verify_doctors' => self::f('toggle', 'Clinicians must confirm their email', 'boolean', 'Clinicians confirm their email before they can sign in. They still need your approval as well.'),
                        'registration.verify_expiry_hours' => self::f('number', 'Activation link valid for (hours)', 'required|integer|min:1|max:720', 'They can always request a new link.'),
                    ],
                    'Outpatient queue' => [
                        'queue.enabled' => self::f('toggle', 'Use the queue (check-in, “Call next”, waiting room)', 'boolean'),
                        'queue.avg_consult_minutes' => self::f('number', 'Average consultation (minutes)', 'required|integer|min:5|max:180', 'Used for the estimated wait shown to patients.'),
                        'queue.checkin_opens_minutes' => self::f('number', 'Check-in opens (minutes before booked time)', 'required|integer|min:0|max:720'),
                        'queue.referral_enabled' => self::f('toggle', 'Offer referral to another consultant when not seen in time', 'boolean'),
                        'queue.referral_after_hours' => self::f('number', 'Offer referral after (hours past the booked time)', 'required|integer|min:1|max:48'),
                    ],
                    'One-time prescriptions' => [
                        'prescriptions.enabled' => self::f('toggle', 'Issue a one-time prescription when a clerking is signed', 'boolean', 'The pharmacist verifies the code online and ticks “Dispensed”, which cancels it.'),
                        'prescriptions.valid_days' => self::f('number', 'Valid for (days)', 'required|integer|min:1|max:365'),
                    ],
                    'Partner pharmacies' => [
                        'pharmacies.enabled' => self::f('toggle', 'Send prescriptions to partner pharmacies', 'boolean', 'After signing, the clinician picks an approved pharmacy near the patient and the prescription goes to its portal (with email and SMS).'),
                        'pharmacies.applications_open' => self::f('toggle', 'Pharmacies can apply to join online', 'boolean', 'Application form at /pharmacies/join. Every application is approved under Pharmacy → Partner pharmacies.'),
                    ],
                    'Clinical forms' => [
                        'doctors.earnings_enabled' => self::f('toggle', 'Show “My earnings” to clinicians', 'boolean', 'Earnings are worked out from fees paid for each clinician’s appointments.'),
                        'doctors.own_fees' => self::f('toggle', 'Clinicians set their own fees', 'boolean', 'Each clinician sets a fee and visit format per service under Profile & fees. Bookings with that clinician use their fee; “any clinician” bookings use the clinic’s fee.'),
                        'doctors.fee_min' => self::f('number', 'Lowest fee a clinician may set (KSh)', 'nullable|integer|min:0'),
                        'doctors.fee_max' => self::f('number', 'Highest fee a clinician may set (KSh)', 'nullable|integer|min:0'),
                        'doctors.earnings_share' => self::f('number', 'Clinician share of paid fees (%)', 'required|integer|min:0|max:100'),
                        'clinical.doctors_set_clinic_forms' => self::f('toggle', 'Clinicians can choose a clinic’s forms', 'boolean', 'Shows “Clinic forms” on the clerking screen, where the clinician ticks which forms the clinic (service) uses and which opens first. When off, only Admin → Services can change them.'),
                        'clinical.adult_form' => self::f('select', 'Form for adults (services set to Automatic)', 'required|in:general,adult', 'Individual services can use a different form – see Admin → Services.', ['general' => 'General psychiatry clerkship (Part 4A)', 'adult' => 'Adult psychiatric clerking (short)']),
                        'clinical.child_form' => self::f('select', 'Form for children (services set to Automatic)', 'required|in:child,child_4b', 'Which child & adolescent form opens for patients at or under the age below.', ['child' => 'Child & adolescent psychiatric clerking (detailed)', 'child_4b' => 'Child & adolescent psychiatry clerking (Part 4B)']),
                        'clinical.child_max_age' => self::f('number', 'Child & adolescent clerking form up to age', 'required|integer|min:1|max:25', 'Patients this age or younger on the day of the visit get the child & adolescent form (default 16). Date of birth is required when booking or registering.'),
                    ],
                    'Clinician practising licences' => [
                        'licenses.enabled' => self::f('toggle', 'Track clinicians’ licences', 'boolean', 'Every licence must be verified by an admin. A clinician without a verified, in-date licence is stopped at every sign-in and hidden from booking.'),
                        'licenses.required_at_signup' => self::f('toggle', 'Licence copy required when applying', 'boolean', 'Applicants upload a copy (PDF or photo) with the activation and expiry dates.'),
                        'licenses.ai_read' => self::f('toggle', 'Read the dates from the licence copy with AI', 'boolean', 'When a licence is uploaded, the AI reads the licence number, activation and expiry dates and fills them in for the clinician to confirm. Uses the API key under Self-assessment & AI.'),
                        'licenses.warn_days' => self::f('number', 'Show “renew soon” warning (days before expiry)', 'required|integer|min:1|max:180'),
                        'licenses.reminder_days' => self::f('text', 'Send reminders on these days before expiry', 'required|string|max:40|regex:/^[0-9]+( *, *[0-9]+)*$/', 'Comma-separated, e.g. 30,14,7,1. A notice is also sent on the day it expires. Edit the wording under Notifications.'),
                    ],
                ],
            ],

            'payments' => [
                'permission' => 'settings.payments',
                'label' => 'Payments, M-Pesa & card',
                'icon' => 'wallet',
                'intro' => 'Collect service charges when patients book: M-Pesa (STK push to their phone), card or bank through Pesapal, or cash at the clinic. Set each service’s charge, or mark it exempt, in Services.',
                'sections' => [
                    'Payments' => [
                        'payments.enabled' => self::f('toggle', 'Collect payment for appointments', 'boolean', 'When off, nobody is asked to pay online.'),
                        'payments.require_at_booking' => self::f('toggle', 'Ask for payment when the appointment is created', 'boolean', 'Patients go straight to the payment step after the booking form.'),
                        'payments.mpesa' => self::f('toggle', 'Offer M-Pesa', 'boolean'),
                        'payments.card' => self::f('toggle', 'Offer card or bank (Pesapal)', 'boolean', 'Visa, Mastercard and bank payments on Pesapal’s secure page. Needs the Pesapal keys below.'),
                        'payments.cash' => self::f('toggle', 'Offer cash (pay at the clinic)', 'boolean'),
                        'payments.default_method' => self::f('select', 'Default payment method', 'required|in:mpesa,card,cash', 'Pre-selected on the payment page. If only one method is on, that one is used.', ['mpesa' => 'M-Pesa', 'card' => 'Card or bank', 'cash' => 'Cash at the clinic']),
                        'payments.guest_cash' => self::f('toggle', 'Guests (no account) may choose cash', 'boolean', 'Turn off to require M-Pesa from people who book without an account.'),
                    ],
                    'M-Pesa Daraja (M-Pesa Express)' => [
                        'mpesa.environment' => self::f('select', 'Environment', 'required|in:sandbox,live', 'Use Sandbox with the Daraja test credentials until you go live.', ['sandbox' => 'Sandbox (testing)', 'live' => 'Live (real money)']),
                        'mpesa.type' => self::f('select', 'Account type', 'required|in:paybill,till', null, ['paybill' => 'Paybill', 'till' => 'Buy Goods (till number)']),
                        'mpesa.shortcode' => self::f('text', 'Business shortcode', 'nullable|digits_between:5,7', 'Your Paybill number, or for a till the store / head-office number.'),
                        'mpesa.till_number' => self::f('text', 'Till number', 'nullable|digits_between:5,7', 'Only for Buy Goods (till). Leave blank for Paybill.'),
                        'mpesa.account_reference' => self::f('text', 'Account reference', 'required|string|max:12', 'Shown on the customer’s M-Pesa prompt (max 12 characters).'),
                        'mpesa.consumer_key' => self::f('text', 'Consumer key', 'nullable|string|max:150', null, wide: true),
                        'mpesa.consumer_secret' => self::f('secret', 'Consumer secret', 'nullable|string|max:150'),
                        'mpesa.passkey' => self::f('secret', 'Lipa na M-Pesa passkey', 'nullable|string|max:200'),
                        'mpesa.callback_base_url' => self::f('url', 'Public website address for callbacks', 'nullable|url|max:255', 'Leave blank to use your site address. Safaricom must reach it over HTTPS – when testing on XAMPP use a tunnel such as ngrok and paste its https:// address here.', wide: true),
                    ],
                    'Card & bank (Pesapal)' => [
                        'pesapal.environment' => self::f('select', 'Environment', 'required|in:sandbox,live', 'Use Sandbox with Pesapal’s demo keys until your merchant account is approved.', ['sandbox' => 'Sandbox (testing)', 'live' => 'Live (real money)']),
                        'pesapal.consumer_key' => self::f('text', 'Consumer key', 'nullable|string|max:150', null, wide: true),
                        'pesapal.consumer_secret' => self::f('secret', 'Consumer secret', 'nullable|string|max:150'),
                        'pesapal.label' => self::f('text', 'Name shown to patients and donors', 'required|string|max:40', 'e.g. “Card or bank”.'),
                        'pesapal.callback_base_url' => self::f('url', 'Public website address for notifications', 'nullable|url|max:255', 'Leave blank to use the M-Pesa callback address or your site address.', wide: true),
                    ],
                ],
                'test' => 'mpesa',
            ],

            'donations' => [
                'permission' => 'settings.payments',
                'label' => 'Donations',
                'icon' => 'heart',
                'intro' => 'The Donate page: people sponsor therapy for someone who cannot afford it and give with M-Pesa or card/bank (uses the details in Payments, M-Pesa & card).',
                'sections' => [
                    'Donate page' => [
                        'donations.enabled' => self::f('toggle', 'Show the Donate page and menu', 'boolean'),
                        'donations.fund_name' => self::f('text', 'Fund name', 'nullable|string|max:80', 'Leave empty for “'.config('psychoafia.name').' Care Fund”.'),
                        'donations.title' => self::f('text', 'Headline', 'required|string|max:120', null, wide: true),
                        'donations.intro' => self::f('textarea', 'Introduction', 'required|string|max:600', '“KES … funds one full session.” is added at the end.', wide: true),
                        'donations.uses' => self::f('textarea', 'Where your money goes', 'nullable|string|max:1500', 'One item per line.', wide: true),
                        'donations.show_stats' => self::f('toggle', 'Show “Raised so far”, sessions funded and donors', 'boolean'),
                    ],
                    'Amounts' => [
                        'donations.session_cost' => self::f('number', 'Cost of one therapy session (KES)', 'required|integer|min:1|max:1000000', 'Used for “sessions funded” and “Funds 1 full therapy session”.'),
                        'donations.amounts' => self::f('text', 'Amount buttons (KES)', 'required|string|max:80|regex:/^ *[0-9]+( *, *[0-9]+)* *$/', 'Separate with commas, e.g. 500,1500,2500,5000,10000.'),
                        'donations.default_amount' => self::f('number', 'Amount selected at first (KES)', 'required|integer|min:1|max:250000'),
                        'donations.min_amount' => self::f('number', 'Smallest gift (KES)', 'required|integer|min:1|max:100000'),
                        'donations.card' => self::f('toggle', 'Offer card or bank (Pesapal)', 'boolean', 'Shown when the Pesapal keys are saved in Payments, M-Pesa & card.'),
                        'donations.monthly' => self::f('toggle', 'Offer monthly giving', 'boolean', 'Monthly givers get an SMS and email reminder each month with a link to give again. Nothing is taken automatically.'),
                        'donations.opening_total' => self::f('number', 'Raised before going online (KES)', 'required|integer|min:0|max:100000000', 'Added to “Raised so far”.'),
                    ],
                ],
            ],

            'express' => [
                'permission' => 'settings.payments',
                'label' => 'Express (VIP) service',
                'icon' => 'zap',
                'intro' => 'An optional priority add-on patients can choose when booking. They pay extra and get priority everywhere: confirmed first, priority places in full sessions, top of every list. Per-service prices can be set in Services.',
                'sections' => [
                    'Express service' => [
                        'express.enabled' => self::f('toggle', 'Offer Express (VIP) service when booking', 'boolean'),
                        'express.name' => self::f('text', 'Name shown to patients', 'required|string|max:40', 'e.g. Express, VIP, Priority care.'),
                        'express.description' => self::f('textarea', 'What patients get', 'required|string|max:400', null, wide: true),
                        'express.response_promise' => self::f('text', 'Response promise', 'nullable|string|max:150', 'Shown at booking and in the confirmation, e.g. “We will contact you within 2 hours.”', wide: true),
                    ],
                    'Price' => [
                        'express.surcharge_type' => self::f('select', 'Extra charge type', 'required|in:fixed,percent', null, ['fixed' => 'Fixed amount', 'percent' => 'Percentage of the service charge']),
                        'express.surcharge' => self::f('number', 'Extra charge', 'required|integer|min:0|max:1000000', 'KES for a fixed amount, or % for a percentage. A service can have its own Express price in Services.'),
                        'express.require_online_payment' => self::f('toggle', 'Express must be paid online (M-Pesa)', 'boolean', 'Hides “cash at the clinic” for Express bookings.'),
                    ],
                    'Priority rules' => [
                        'express.bypass_capacity' => self::f('toggle', 'Express can book full sessions and days', 'boolean', 'Express bookings take a priority place even when normal places are gone.'),
                        'express.min_notice_hours' => self::f('number', 'Express minimum notice (hours)', 'required|integer|min:0|max:168', 'Usually shorter than normal bookings, so patients can be seen sooner.'),
                    ],
                ],
            ],

            'screening' => [
                'permission' => 'settings.manage',
                'label' => 'Self-assessment & AI',
                'icon' => 'sparkles',
                'intro' => 'Wellness and symptom self-checks in the patient portal, and optional AI-written summaries. Results are summaries, never diagnoses.',
                'sections' => [
                    'Self-assessment tools' => [
                        'screening.enabled' => self::f('toggle', 'Show the Self-assessment and Screening tabs in the patient portal', 'boolean'),
                        'screening.wellness' => self::f('toggle', 'Self-assessment tab: wellness check-in', 'boolean', 'Sleep, stress, energy, mood, relationships and coping, plus an optional “in your own words” box. Uses AI for the summary when available, otherwise a standard summary.'),
                        'screening.who5' => self::f('toggle', 'Screening tab: Wellbeing (WHO-5)', 'boolean'),
                        'screening.phq9' => self::f('toggle', 'Screening tab: Mood (PHQ-9)', 'boolean'),
                        'screening.gad7' => self::f('toggle', 'Screening tab: Anxiety (GAD-7)', 'boolean'),
                        'screening.public' => self::f('toggle', 'Free screening on the website for anyone', 'boolean', 'Adds “Free screening” to the menu and the home page. Visitors don’t need an account and their answers are not saved.'),
                        'facilities.enabled' => self::f('toggle', 'Show “Our clinics” (facilities near the patient)', 'boolean', 'Anyone can suggest a facility; it is listed only after you verify it under Clinics & facilities.'),
                        'screening.allow_share' => self::f('toggle', 'Patients can share results with the clinic', 'boolean', 'Shared results appear for clinicians on that patient’s appointments.'),
                        'screening.disclaimer' => self::f('textarea', 'Disclaimer shown with every result', 'required|string|max:500', null, wide: true),
                    ],
                    'AI summaries (Anthropic Claude)' => [
                        'ai.enabled' => self::f('toggle', 'Offer AI-written summaries', 'boolean', 'Patients choose whether to use it each time. Their answers (not their name) are sent to the AI provider to write the summary.'),
                        'ai.api_key' => self::f('secret', 'Anthropic API key', 'nullable|string|max:255', 'From console.anthropic.com → API keys.', wide: true),
                        'ai.model' => self::f('text', 'Model', 'required|string|max:60', 'e.g. claude-haiku-5-5 (fast, low cost) or claude-sonnet-5-5.'),
                        'ai.max_tokens' => self::f('number', 'Maximum summary length (tokens)', 'required|integer|min:200|max:2000'),
                    ],
                ],
                'test' => 'ai',
            ],

            'telepsychiatry' => [
                'permission' => 'settings.messaging',
                'label' => 'Telepsychiatry & Zoom',
                'icon' => 'video',
                'intro' => 'Remote (video) consultations: what patients see, and how meeting links are created.',
                'sections' => [
                    'Remote consultations' => [
                        'telepsychiatry.enabled' => self::f('toggle', 'Accept video consultation requests', 'boolean', 'When off, patients can only book in-person visits.'),
                        'telepsychiatry.show_page' => self::f('toggle', 'Show the Telepsychiatry page and menu link', 'boolean'),
                        'telepsychiatry.require_location' => self::f('toggle', 'Ask where the patient will be during the session', 'boolean', 'Recommended for safety, so you know where to send help in an emergency.'),
                        'telepsychiatry.default_duration' => self::f('number', 'Default session length (minutes)', 'required|integer|min:10|max:240', 'Used when a service has no duration set.'),
                        'telepsychiatry.join_opens_minutes' => self::f('number', 'Join button appears (minutes before start)', 'required|integer|min:0|max:120'),
                    ],
                    'Telepsychiatry page' => [
                        'telepsychiatry.page_title' => self::f('text', 'Page headline', 'required|string|max:150', null, wide: true),
                        'telepsychiatry.page_intro' => self::f('textarea', 'Introduction', 'nullable|string|max:800', null, wide: true),
                        'telepsychiatry.requirements' => self::f('textarea', 'What patients need (one per line)', 'nullable|string|max:1000', null, wide: true),
                        'telepsychiatry.not_suitable' => self::f('textarea', 'When video is not suitable', 'nullable|string|max:600', null, wide: true),
                    ],
                    'Meeting links' => [
                        'telepsychiatry.provider' => self::f('select', 'How are video links created?', 'required|in:zoom,manual', 'Zoom: links are created automatically when an appointment is confirmed. Manual: staff paste a link (Zoom, Google Meet, Teams…).', ['zoom' => 'Automatically with Zoom', 'manual' => 'Manually – staff paste a link']),
                    ],
                    'Zoom account (Server-to-Server OAuth app)' => [
                        'zoom.account_id' => self::f('text', 'Account ID', 'nullable|string|max:100'),
                        'zoom.client_id' => self::f('text', 'Client ID', 'nullable|string|max:100'),
                        'zoom.client_secret' => self::f('secret', 'Client secret', 'nullable|string|max:255', null, wide: true),
                        'zoom.host_user' => self::f('email', 'Default host (Zoom user email)', 'nullable|email|max:150', 'Meetings are created under this Zoom user unless the clinician has their own Zoom email in their profile.', wide: true),
                    ],
                    'Zoom meeting options' => [
                        'zoom.waiting_room' => self::f('toggle', 'Waiting room', 'boolean', 'Patients wait until the clinician lets them in. Recommended.'),
                        'zoom.passcode' => self::f('toggle', 'Require a passcode', 'boolean', 'The passcode is included in the join link and the confirmation message.'),
                        'zoom.join_before_host' => self::f('toggle', 'Allow joining before the clinician', 'boolean'),
                        'zoom.mute_on_entry' => self::f('toggle', 'Mute patients when they join', 'boolean'),
                        'zoom.auto_recording' => self::f('select', 'Automatic recording', 'required|in:none,cloud,local', 'Only record with the patient’s explicit consent.', ['none' => 'Off (recommended)', 'cloud' => 'Cloud recording', 'local' => 'Local recording']),
                    ],
                    'Consultation room (video inside the system)' => [
                        'zoom.embed' => self::f('toggle', 'Use the in-system consultation room', 'boolean', 'Clinicians see the video and the clerking form side by side; patients join from their portal without the Zoom app. Works best on a computer.'),
                        'zoom.sdk_client_id' => self::f('text', 'Meeting SDK – Client ID', 'nullable|string|max:100', 'From the Zoom “General app” with Meeting SDK switched on (not the Server-to-Server app).', wide: true),
                        'zoom.sdk_client_secret' => self::f('secret', 'Meeting SDK – Client secret', 'nullable|string|max:255', null, wide: true),
                    ],
                ],
                'test' => 'zoom',
            ],

            'email' => [
                'permission' => 'settings.messaging',
                'label' => 'Email',
                'icon' => 'mail',
                'intro' => 'Outgoing email (SMTP) for confirmations, password resets and staff alerts.',
                'sections' => [
                    'Sending' => [
                        'email.enabled' => self::f('toggle', 'Send real emails', 'boolean', 'When off, emails are only written to storage/logs/laravel.log (useful for testing).'),
                        'email.from_name' => self::f('text', 'From name', 'required|string|max:80'),
                        'email.from_address' => self::f('email', 'From address', 'required|email|max:150', 'Must be allowed by your SMTP server (often the same as the username).'),
                    ],
                    'SMTP server' => [
                        'email.host' => self::f('text', 'SMTP host', 'nullable|string|max:150', 'Gmail: smtp.gmail.com · cPanel/DirectAdmin: mail.yourdomain.com'),
                        'email.port' => self::f('number', 'Port', 'nullable|integer|min:1|max:65535', '587 for TLS, 465 for SSL.'),
                        'email.encryption' => self::f('select', 'Encryption', 'required|in:tls,ssl,none', null, ['tls' => 'TLS (port 587)', 'ssl' => 'SSL (port 465)', 'none' => 'None']),
                        'email.username' => self::f('text', 'Username', 'nullable|string|max:150'),
                        'email.password' => self::f('secret', 'Password', 'nullable|string|max:255', 'For Gmail use an App Password, not your normal password.'),
                    ],
                    'Staff alerts' => [
                        'notify_email' => self::f('email', 'Send staff alerts to', 'nullable|email|max:150', 'New bookings, contact messages, cancellations and clinician sign-ups.'),
                    ],
                ],
                'test' => 'email',
            ],

            'sms' => [
                'permission' => 'settings.messaging',
                'label' => 'SMS',
                'icon' => 'message-circle',
                'intro' => 'Text message notifications to patients and staff.',
                'sections' => [
                    'Provider' => [
                        'sms.enabled' => self::f('toggle', 'Send SMS', 'boolean'),
                        'sms.provider' => self::f('select', 'Provider', 'required|in:advanta,log', 'Celcom Africa and other providers using the same API also work with the Advanta option – just change the endpoint.', ['advanta' => 'Advanta SMS (or compatible)', 'log' => 'Test mode – write to log only']),
                        'sms.endpoint' => self::f('url', 'API endpoint', 'nullable|url|max:255', null, wide: true),
                        'sms.partner_id' => self::f('text', 'Partner ID', 'nullable|string|max:50'),
                        'sms.sender_id' => self::f('text', 'Sender ID / shortcode', 'nullable|string|max:20', 'The approved sender name, e.g. PSYCHOAFIA.'),
                        'sms.api_key' => self::f('secret', 'API key', 'nullable|string|max:255', null, wide: true),
                    ],
                    'Staff alerts' => [
                        'notify_sms' => self::f('text', 'SMS staff alerts to', 'nullable|string|max:30', 'Optional phone number that gets a text for every new booking.'),
                    ],
                ],
                'test' => 'sms',
            ],

            'notifications' => [
                'permission' => 'settings.messaging',
                'label' => 'Notifications',
                'icon' => 'inbox',
                'intro' => 'What patients receive, and the wording. Placeholders: {name} {reference} {service} {doctor} {date} {time} {mode} {clinic} {phone} {link}',
                'sections' => [
                    'Booking request received' => [
                        'notify.received.sms' => self::f('toggle', 'Send SMS', 'boolean'),
                        'notify.received.email' => self::f('toggle', 'Send email', 'boolean'),
                        'notify.received.sms_text' => self::f('textarea', 'SMS text', 'required|string|max:320', 'Keep under 160 characters for a single SMS.', wide: true, counter: true),
                        'notify.received.email_subject' => self::f('text', 'Email subject', 'required|string|max:150', null, wide: true),
                        'notify.received.email_body' => self::f('textarea-lg', 'Email message', 'required|string|max:3000', null, wide: true),
                    ],
                    'Appointment confirmed' => [
                        'notify.confirmed.sms' => self::f('toggle', 'Send SMS', 'boolean'),
                        'notify.confirmed.email' => self::f('toggle', 'Send email', 'boolean'),
                        'notify.confirmed.sms_text' => self::f('textarea', 'SMS text', 'required|string|max:320', null, wide: true, counter: true),
                        'notify.confirmed.email_subject' => self::f('text', 'Email subject', 'required|string|max:150', null, wide: true),
                        'notify.confirmed.email_body' => self::f('textarea-lg', 'Email message', 'required|string|max:3000', null, wide: true),
                    ],
                    'Video consultation confirmed' => [
                        'notify.confirmed_video.sms_text' => self::f('textarea', 'SMS text', 'required|string|max:480', 'Sent instead of the normal confirmation for video appointments with a link. Extra placeholders: {join_link} {meeting_password_line}', wide: true, counter: true),
                        'notify.confirmed_video.email_subject' => self::f('text', 'Email subject', 'required|string|max:150', null, wide: true),
                        'notify.confirmed_video.email_body' => self::f('textarea-lg', 'Email message', 'required|string|max:3000', null, wide: true),
                    ],
                    'Appointment cancelled' => [
                        'notify.cancelled.sms' => self::f('toggle', 'Send SMS', 'boolean'),
                        'notify.cancelled.email' => self::f('toggle', 'Send email', 'boolean'),
                        'notify.cancelled.sms_text' => self::f('textarea', 'SMS text', 'required|string|max:320', null, wide: true, counter: true),
                        'notify.cancelled.email_subject' => self::f('text', 'Email subject', 'required|string|max:150', null, wide: true),
                        'notify.cancelled.email_body' => self::f('textarea-lg', 'Email message', 'required|string|max:3000', null, wide: true),
                    ],
                    'Account activation email' => [
                        'notify.verify.email_subject' => self::f('text', 'Email subject', 'required|string|max:150', 'Placeholders: {name} {link} {hours} {clinic} {phone}. The activation button is added automatically.', wide: true),
                        'notify.verify.email_body' => self::f('textarea-lg', 'Email message', 'required|string|max:3000', null, wide: true),
                    ],
                    'Clinician: new appointment' => [
                        'notify.doctor_booking.sms' => self::f('toggle', 'Send SMS', 'boolean'),
                        'notify.doctor_booking.email' => self::f('toggle', 'Send email', 'boolean'),
                        'notify.doctor_booking.sms_text' => self::f('textarea', 'SMS text', 'required|string|max:320', 'Sent to the chosen (or automatically assigned) clinician once the booking is submitted/paid. Placeholders: {doctor} {patient} {reference} {service} {date} {time} {mode} {link} {express}', wide: true, counter: true),
                        'notify.doctor_booking.email_subject' => self::f('text', 'Email subject', 'required|string|max:150', null, wide: true),
                        'notify.doctor_booking.email_body' => self::f('textarea-lg', 'Email message', 'required|string|max:3000', null, wide: true),
                    ],
                    'Clinician: open request in their session' => [
                        'notify.doctor_open.email' => self::f('toggle', 'Email the clinicians on the session rota when nobody was chosen', 'boolean'),
                        'notify.doctor_open.email_subject' => self::f('text', 'Email subject', 'required|string|max:150', null, wide: true),
                        'notify.doctor_open.email_body' => self::f('textarea', 'Email message', 'required|string|max:2000', null, wide: true),
                    ],
                    'Clinician: patient transferred to them' => [
                        'notify.doctor_transfer.sms' => self::f('toggle', 'Send SMS', 'boolean'),
                        'notify.doctor_transfer.email' => self::f('toggle', 'Send email', 'boolean'),
                        'notify.doctor_transfer.sms_text' => self::f('textarea', 'SMS text', 'required|string|max:320', 'Extra placeholders: {from_doctor} {reason}', wide: true, counter: true),
                        'notify.doctor_transfer.email_subject' => self::f('text', 'Email subject', 'required|string|max:150', null, wide: true),
                        'notify.doctor_transfer.email_body' => self::f('textarea-lg', 'Email message', 'required|string|max:3000', null, wide: true),
                    ],
                    'Clinician: licence expiring / expired' => [
                        'notify.license_expiry.email' => self::f('toggle', 'Send email', 'boolean'),
                        'notify.license_expiry.sms' => self::f('toggle', 'Send SMS', 'boolean'),
                        'notify.license_expiry.sms_text' => self::f('textarea', 'SMS text', 'required|string|max:320', 'Placeholders: {doctor} {clinic} {status_text} {expiry_date} {days_left} {license_number} {link}', wide: true, counter: true),
                        'notify.license_expiry.email_subject' => self::f('text', 'Email subject', 'required|string|max:150', null, wide: true),
                        'notify.license_expiry.email_body' => self::f('textarea-lg', 'Email message', 'required|string|max:3000', null, wide: true),
                    ],
                    'Patient: called from the queue' => [
                        'notify.queue_call.sms' => self::f('toggle', 'Send SMS', 'boolean'),
                        'notify.queue_call.email' => self::f('toggle', 'Send email', 'boolean'),
                        'notify.queue_call.sms_text' => self::f('textarea', 'SMS text', 'required|string|max:320', 'Placeholders: {name} {doctor} {join_line} {reference}', wide: true, counter: true),
                        'notify.queue_call.email_subject' => self::f('text', 'Email subject', 'required|string|max:150', null, wide: true),
                        'notify.queue_call.email_body' => self::f('textarea-lg', 'Email message', 'required|string|max:3000', null, wide: true),
                        'notify.queue_call.join_remote' => self::f('text', '{join_line} for video patients', 'required|string|max:200', 'Placeholders: {join_url} {password_line}', wide: true),
                        'notify.queue_call.join_in_person' => self::f('text', '{join_line} for in-person patients', 'required|string|max:200', null, wide: true),
                    ],
                    'Patient: not seen – offer referral' => [
                        'notify.referral_offer.sms' => self::f('toggle', 'Send SMS', 'boolean'),
                        'notify.referral_offer.email' => self::f('toggle', 'Send email', 'boolean'),
                        'notify.referral_offer.sms_text' => self::f('textarea', 'SMS text', 'required|string|max:400', 'Placeholders: {name} {doctor} {reference} {booked_time} {yes_link} {no_link}', wide: true, counter: true),
                        'notify.referral_offer.email_subject' => self::f('text', 'Email subject', 'required|string|max:150', null, wide: true),
                        'notify.referral_offer.email_body' => self::f('textarea-lg', 'Email message', 'required|string|max:3000', null, wide: true),
                    ],
                    'Patient: referred to another consultant' => [
                        'notify.referral_done.sms' => self::f('toggle', 'Send SMS', 'boolean'),
                        'notify.referral_done.email' => self::f('toggle', 'Send email', 'boolean'),
                        'notify.referral_done.sms_text' => self::f('textarea', 'SMS text', 'required|string|max:320', 'Placeholders: {name} {doctor} {room_link}', wide: true, counter: true),
                        'notify.referral_done.email_subject' => self::f('text', 'Email subject', 'required|string|max:150', null, wide: true),
                        'notify.referral_done.email_body' => self::f('textarea-lg', 'Email message', 'required|string|max:3000', null, wide: true),
                    ],
                    'Patient: medication plan & follow-up date' => [
                        'notify.plan.email' => self::f('toggle', 'Send email (with the medication table)', 'boolean'),
                        'notify.plan.sms' => self::f('toggle', 'Send SMS', 'boolean'),
                        'notify.plan.sms_text' => self::f('textarea', 'SMS text', 'required|string|max:320', 'Extra placeholders: {follow_up_date} {follow_up_line} {visit_date}', wide: true, counter: true),
                        'notify.plan.email_subject' => self::f('text', 'Email subject', 'required|string|max:150', null, wide: true),
                        'notify.plan.email_body' => self::f('textarea-lg', 'Email message', 'required|string|max:3000', 'The medication table and the clinician’s advice are added below this message automatically.', wide: true),
                    ],
                    'Patient: follow-up reminder' => [
                        'notify.follow_up_reminder.email' => self::f('toggle', 'Send email', 'boolean'),
                        'notify.follow_up_reminder.sms' => self::f('toggle', 'Send SMS', 'boolean'),
                        'notify.follow_up_reminder.days_before' => self::f('number', 'Days before the follow-up', 'required|integer|min:0|max:14', 'Sent each morning by the scheduler (see README).'),
                        'notify.follow_up_reminder.sms_text' => self::f('textarea', 'SMS text', 'required|string|max:320', null, wide: true, counter: true),
                        'notify.follow_up_reminder.email_subject' => self::f('text', 'Email subject', 'required|string|max:150', null, wide: true),
                        'notify.follow_up_reminder.email_body' => self::f('textarea-lg', 'Email message', 'required|string|max:3000', null, wide: true),
                    ],
                    'Clinician: Emergency or Urgent triage' => [
                        'notify.doctor_triage.sms' => self::f('toggle', 'Send SMS', 'boolean'),
                        'notify.doctor_triage.email' => self::f('toggle', 'Send email', 'boolean'),
                        'notify.doctor_triage.sms_text' => self::f('textarea', 'SMS text', 'required|string|max:320', 'Sent to the assigned clinician (or the clinic alert contacts if none). Extra placeholders: {triage} {when} {flags} {complaint} {vitals} {nurse}', wide: true, counter: true),
                        'notify.doctor_triage.email_subject' => self::f('text', 'Email subject', 'required|string|max:150', null, wide: true),
                        'notify.doctor_triage.email_body' => self::f('textarea-lg', 'Email message', 'required|string|max:3000', null, wide: true),
                    ],
                    'Patient: change of clinician' => [
                        'notify.patient_transfer.sms' => self::f('toggle', 'Send SMS', 'boolean'),
                        'notify.patient_transfer.email' => self::f('toggle', 'Send email', 'boolean'),
                        'notify.patient_transfer.sms_text' => self::f('textarea', 'SMS text', 'required|string|max:320', null, wide: true, counter: true),
                        'notify.patient_transfer.email_subject' => self::f('text', 'Email subject', 'required|string|max:150', null, wide: true),
                        'notify.patient_transfer.email_body' => self::f('textarea', 'Email message', 'required|string|max:2000', null, wide: true),
                    ],
                    'Clinicians' => [
                        'notify.doctor_approved.email' => self::f('toggle', 'Email clinicians when their account is approved', 'boolean'),
                    ],
                ],
            ],
        ];
    }

    /** Tabs the given user is allowed to open. */
    public static function allowedTabs(\App\Models\User $user): array
    {
        return array_filter(self::tabs(), fn ($tab) => $user->can($tab['permission']));
    }

    public static function tab(string $key): ?array
    {
        return self::tabs()[$key] ?? null;
    }

    /** All fields of a tab, flattened: key => definition */
    public static function fields(string $tab): array
    {
        return collect(self::tab($tab)['sections'] ?? [])->collapse()->all();
    }

    /** "contact.phone" → "contact__phone" (HTML form field name) */
    public static function input(string $key): string
    {
        return str_replace('.', '__', $key);
    }

    private static function f(string $type, string $label, string $rules, ?string $help = null, array $options = [], bool $wide = false, bool $counter = false): array
    {
        return compact('type', 'label', 'rules', 'help', 'options', 'wide', 'counter');
    }
}
