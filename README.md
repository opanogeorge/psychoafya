# Psycho Afia: Laravel site with patient and doctor portals (v17.2)

These files go on top of a fresh Laravel 12/13 install, using Tailwind CSS v4 through Vite.

## Upgrading from an earlier version

1. Copy everything in this folder into `C:\xampp\htdocs\psychoafia`, overwriting when asked.
2. Run:
   ```cmd
   php artisan migrate
   php artisan optimize:clear
   npm run build
   ```
3. Log in as admin and work through the **Finish setting up your site** checklist on the dashboard.

(Upgrading from v1? First delete `app\Http\Controllers\Admin\AuthController.php`, `app\Http\Middleware\EnsureUserIsAdmin.php`, `resources\views\admin\auth\login.blade.php` and `resources\views\layouts\admin.blade.php`, then also run `php artisan storage:link`.)

## v20.9: MAT clinic form removed

- The built-in **MAT clinic** clerking form is gone from Clerking forms, the Services “Clerking form” choice and the doctor's form switcher.
- `php artisan migrate` removes it from the database and deletes the **MAT Clinic** service added in v20 (or hides it if appointments were already booked on it). Any services set to the MAT form go back to *Automatic*, and records already clerked on it open as general psychiatry records.

## v20.8: original sign-in design restored

- Log in, Forgot password, Reset password and Activate account are back to the original design (website header and footer, single card). Delete `resources/views/layouts/auth.blade.php` if you installed v20.6/v20.7 – it is no longer used.
- Kept behind the scenes: after 5 wrong passwords a short pause with a clear message, and the friendly message instead of “419 Page Expired”.

## What's new in v20.7: sign-in pages

- **Log in, Forgot password, Reset password and Activate account** now use a full-screen sign-in design without the website menu: a brand panel with a daily “gentle reminder” and the crisis lines on the left, the form on the right, and a *Back to website* link.
- **Log in with email or phone number** (07…, 01…, +254…, 254…). If two accounts share a phone number, the email is needed.
- **Friendlier security**: after 5 wrong tries the form pauses with a live countdown (and a reset-password link) instead of an error page; it warns when only 1–2 tries are left.
- A page left open until the session expires now returns to the form with a message instead of **“419 Page Expired”** (everywhere in the system).
- After logging in you're greeted by name; logging out takes you to the login page with “You have been logged out safely”.
- “Keep me signed in” now reminds people not to tick it on shared computers; “Book without an account” link when guest booking is on.

## What's new in v20.6: new login page

- Split design: a brand panel (welcome, what patients / clinicians / staff get, privacy note and the crisis numbers) beside a clean login card. On phones only the card shows, with the emergency number underneath.
- Email and password fields with icons, **show / hide password**, a **Caps Lock is on** warning, “Keep me signed in on this device”, and a spinner while logging in.
- Clear error messages, “Forgot password?” next to the password field, and **I’m a patient / I’m a clinician** buttons for new users.

## What's new in v20.5: long forms one section at a time

- Long clerking forms (MAT clinic, forensic, child & adolescent, general psychiatry and custom forms) now have a **column of sections on the left**. Click a section and only that part of the form is shown; **Previous / Next** buttons move through them.
- Each section in the column shows how many answers it has (green when started, red when it has an error). After saving, you come back to the section you were on; if signing fails you're taken to the section with the problem.
- On phones the sections become a scrollable strip at the top.
- Prefer the long page? Click **Show all sections** under the column (remembered); **One section at a time** switches back.

## What's new in v20.4: clerking forms resize properly (MAT clinic and other long forms)

- Fields now adapt to the **space the form actually has**, not the screen size: two columns only when a section is wide enough, one column otherwise.
- **Tables** (drug-use history, urine toxicology, risk, co-morbidities…) show as a neat table on wide screens and as stacked rows with labelled buttons on narrow screens and phones – no more sideways scrolling.
- Long choice lists such as the **COWS** items flow into 2–3 columns.
- Every section of a long form can be **folded** (click its title); folded sections show how many answers they hold. **Fold all / Unfold all** is in the section bar, which now stays visible under the page header.
- The triage / previous-records panel moves below the form unless the screen is very wide; on very wide screens the **wide view** button (⤢) hides it so the form gets the full width (remembered).

## What's new in v20.3

- The sidebar is back to the dark brand colours, with the v20.2 layout and phone bottom bar kept.
- **Triage queue** is no longer in the menu. Open it from the **Triage queue** button at the top of the **Dashboard** and **Appointments** pages – it turns red with the number of patients waiting for triage today. While you are on the triage page, *Appointments* stays highlighted in the menu.

## What's new in v20.2: sidebar redesign

- **Light, cleaner menu**: white sidebar with soft grey text and icons, the current page highlighted in the brand colour, quieter group headings.
- **Tidier grouping**: *Clinician workload* sits under **Doctors**, *Contact & crisis lines* under **Website content**, stock pages under **Medicine inventory**. *Settings* no longer lights up on the website-content pages. *My profile* is only in the account menu.
- **Phones**: a bottom bar with the four main pages and a **Menu** button; the menu closes after you pick a page and can be swiped closed; it no longer jumps the page on load. The clerking Save bar sits above the bottom bar.
- Fixed: opening a page no longer scrolls the whole window to the menu item; search results scroll inside the menu only.

## What's new in v20.1: sidebar

- **Shorter menu**: the ten settings links are now one **Settings** link (the settings page has its own tabs). Settings, Staff users and Roles & permissions sit together under **Administration**.
- **Stock log, Categories and Suppliers** are nested under **Medicine inventory**.
- **Pin your favourite pages**: hover a menu item and click the ★ – it appears under *Pinned* at the top (saved in that browser, up to 8).
- **Breadcrumb** above each page title (e.g. *Pharmacy › Medicine inventory › Suppliers*).
- **Faster search**: press **Ctrl+K** (or **/**), type, use ↑ ↓ and Enter.
- *My public profile* moved to the account menu at the bottom.

## What's new in v20: MAT clinic (like the other clinics)

The **MAT Clinic (Medically Assisted Therapy)** is now a normal bookable clinic, the same way the forensic clinic works – no separate menu.

- `php artisan migrate` adds the built-in **MAT clinic** clerking form and a **MAT Clinic** service that uses it (or switches an existing service with “methadone” / “medically assisted” in its name to it). Edit the service's fee, sessions and doctors under **Services** as usual.
- Patients book the MAT clinic like any other service. When the doctor opens the clerking, the MAT form loads automatically.
- The MAT form combines the MOH tools: registration details (1E), consent and clinic rules (1A / 3E), presenting complaints and history (3A / 3J), drug-use and injecting history, medical / reproductive / family history, psychosocial assessment (2A), vital signs, breathalyzer and the **COWS** scale (total calculated on save), physical examination, MSE, urine toxicology and other labs (3Fb), HIV care and co-morbidities (3C), diagnosis (ICD-11), risk, and the MAT treatment plan (induct on methadone / buprenorphine, dose changes, psychosocial support, referrals) with prescribing, medication plan and follow-up date.
- On follow-up visits the MAT ID, registration, consent, histories and the last dose are carried forward from the previous MAT clerking.
- Preview it or print a blank copy under **Clerking forms**. Like the other built-in forms it can be duplicated or hidden but not deleted.

If you installed v19 (the separate MAT module), see the upgrade notes that came with v20.

## v18.2 fix

- Fixed *Unclosed '[' … does not match ')'* when opening **New form** / **Edit** in the form builder.

## v18.1 fix

- Fixed the error when previewing the General / Child forms (*ClinicalRecord::x(): Argument #1 must be of type string, null given*). Sub-headings and guidance notes no longer try to read a saved answer.

## What's new in v18: clerking form builder

**Clinical → Clerking forms** now lets admins (permission *Manage clerking forms*, given automatically to roles that can manage services) build their own forms.

- **New form**: name, short name, colour and description, then sections and fields. Field types: short text, long text, date, number, single choice, tick list, table (rows × answer columns, e.g. Present/Absent + details), list of short answers, sub-heading, guidance note, and standard blocks (demographics, vitals, safeguarding, screening, certification…).
- Each section can carry the shared **ICD-11 diagnosis** block or the **prescribing & plan** block (stock, medication plan, follow-up); each can be used once per form.
- Fields can be **required before signing**, full width, and **linked to a standard field** (presenting complaint, history, impression, overall risk…) so summaries, the patient record and reports keep working.
- Move fields and sections up/down, duplicate or delete them; unsaved changes are warned about.
- **Edit** custom forms at any time. Field and option keys stay the same when you rename them, so answers already saved in patient records keep their meaning.
- **Duplicate** any form – including the built-in ones – to start from it. Copies start hidden until you switch them on.
- **Hide / Show** removes a form from doctors' choices and the service list without touching old records. The child form and the adult default can't be hidden.
- **Delete** works on custom forms only. A form that's already used by records or services is hidden instead of deleted. **Built-in forms (General, Adult, Child & Adolescent, Forensic) can never be edited or deleted** – duplicate them instead.
- Custom forms appear in the Services "Clerking form" choice, in the doctor's form switcher, in Preview / Print blank, and print with the clinical record.

Run `php artisan migrate` (adds the `clerking_forms` table and seeds the built-in forms).

## What's new in v17.2: preview the clerking forms
- **Clerking forms** page: Admin → Clinical → *Clerking forms*, and Doctor → Clinic → *Clerking forms*.
  - A card for each form (General psychiatry, Adult (short), Child & adolescent, Forensic) shows the number of sections and fields, how many records use it, and **which services use it**, including *Automatic* services by age.
  - **Preview** shows the form exactly as doctors see it, for an example patient. It has a section index, and the ICD-11 search and prescribing work. It's read-only until you click **Try filling it in**; nothing is ever saved.
  - **Print blank** produces a clean A4 paper version generated from the same definition: letterhead, tick boxes, ruled lines, symptom/risk/cognition tables, diagnosis and medication tables, and signature lines. Use it as a backup when the system is down, or to review the form with the clinical team.

## What's new in v17.1: General psychiatry clerkship form (Part 4A)
- **The hospital's general psychiatry clerkship form** is now the **default form for adult patients** (services set to *Automatic*). Change it under Settings → Booking & accounts → *Clinical forms → Form for adults*. The earlier short adult form is still available.
- Each service can use any of the four forms: General psychiatry, Adult (short), Child & adolescent, Forensic.
- **Sections**:
  - **A** identification: ward/clinic, marital status, occupation, residence, religion, informant and relationship;
  - **B** presenting complaint and history of presenting complaint;
  - **C** past psychiatric history: admissions (number), treatment and response, psychotherapy (sessions), ECT, previous self-harm;
  - **D** medical and surgical history: head injury, seizures, chronic illness, medications, allergies;
  - **E** substance use: names, frequency, quantity, duration, first and last use, withdrawal and intoxication;
  - **F** family history;
  - **G** personal and developmental history: birth, education, occupation, relationships, legal;
  - **H** premorbid personality;
  - **I** **structured mental state examination**:
    - grooming, eye contact, psychomotor activity and attitude;
    - speech: rate, volume, quantity, fluency;
    - **mood** (one choice) and **affect** (several), congruence;
    - **thought form** and **thought content** tick lists;
    - **perception grid** (Present / Absent);
    - **cognition grid** of 16 domains (Normal / Impaired + comments or score) and the overall cognitive impression;
    - **insight**: Full / Partial / Poor / Absent, with the descriptions;
  - **J** physical examination, with vitals filled in from triage;
  - **K** investigations;
  - **L** formulation (predisposing / precipitating / perpetuating / protective) and the shared **ICD-11 diagnostic impression**;
  - **M** management: investigations, biological treatment (shared prescribing from stock, medication plan, follow-up), psychological, social, risk management, overall risk, further investigations.
- **Signing** also requires the overall risk and insight. Stable background (family, personal, developmental, past history) carries over to the next general clerking.

## What's new in v17: forensic psychiatry clerking & assessment form
- **Clerking form chosen by service/clinic**: Admin → Services → each service has a **Clerking form** setting: *Automatic – by age* (child & adolescent / adult), *Adult*, *Child & adolescent* or **Forensic**. Services with "forensic" in their name are set to Forensic on upgrade.
- The doctor can still change the form on a draft with **Use another form**, and sees a note when the service or the patient's age suggests a different one.
- **Forensic form** follows the JOOTRH Department of Mental Health form, sections **A–P**:
  - **A** identification and next of kin;
  - **B** court, case number, judicial officer, referral reasons and the court's questions;
  - **C** alleged offence, legal status, circumstances (with source), legal history and documents reviewed;
  - **D** presenting complaints and behaviour around the alleged offence (reported vs verified);
  - **E** past psychiatric, violence, medical, medication and substance history;
  - **F** personal and social history;
  - **G** mental status examination;
  - **H** cognitive assessment (MoCA / MMSE);
  - **I** **fitness to plead**: 7 abilities rated Intact / Impaired / Uncertain with evidence, the overall opinion and reasoning;
  - **J** **mental state at the time of the alleged offence**, with the opinion and its limitations;
  - **K** a 7-domain risk grid; the overall risk is set to the highest rating;
  - **L** physical examination and investigations (vitals from triage);
  - **M** formulation and the shared **ICD-11 diagnosis search** (primary / secondary / differential);
  - **N** recommendations, plus the shared prescribing, plan and follow-up;
  - **O** documents;
  - **P** the psychiatrist's certification: name, registration number and electronic signature are filled in automatically; designation and assessment status are entered.
- **Signing a forensic record** also requires: a referral reason; a fitness-to-plead opinion if fitness was asked; a mental-state-at-the-time opinion if that was asked; at least one risk rating; and the certification box ticked.
- Identification and court-case details carry over to the next forensic assessment of the same patient. The print view includes the certification block and the legal note.

## What's new in v16.2: general UI polish
- **Styled confirmation dialog** replaces the browser's grey confirm box everywhere (`data-confirm`). It's red with a warning icon for destructive actions (delete, cancel, reject, revoke…). Esc or Cancel closes it.
- **Toasts for everything** in the portals:
  - success (green), **errors** (red; earlier, some error messages weren't shown on every page), warnings and info;
  - errors stay up longer, and hovering pauses them;
  - when a form has errors, a toast says how many fields need attention, and **Show me →** scrolls to and highlights the first one.
- Public pages show error and warning toasts; their own success messages and form errors stay inline.
- **Loading bar** at the top while the next page loads or a form is saving.
- **Responsive portal header**: action buttons wrap and scroll on phones instead of overflowing, the header gets a shadow on scroll, and pages can add an optional subtitle with `@section('subtitle')`.
- **Design polish**:
  - the same dropdown arrow on every select in every browser;
  - hover and disabled states on fields, and read-only fields look read-only;
  - buttons give press feedback and never wrap their text;
  - a clear keyboard focus ring, slim scrollbars, brand-coloured checkboxes and radios, branded file pickers;
  - table rows highlight on hover, numbers line up in tables;
  - respects "reduce motion".
- New helper classes: `pill`, `kbd`, `card-hover`.

## What's new in v16.1: improved sidebar
- **Regrouped menu**:
  - Admin: **Front desk** (appointments, triage, patients, messages, payments), **Clinical** (doctors, schedule, workload, prescriptions), **Pharmacy**, **Website**, **Settings**, **Users & access**.
  - Doctors: **Today** (My queue, My appointments), **Clinic**, **Account**.
- **Foldable groups**: click a group title to fold it. Settings, Website and Users & access start folded. Your choices are remembered, and the group holding the current page always opens. A folded group shows the total of its badges.
- **Menu search**: press **/** or click *Search menu…*, type part of a name (e.g. "sms", "stock"), then press Enter to open the first match.
- **Icon-only rail** on desktop: use the « button at the top, *Collapse menu* in the account menu, or press **[**. Hover an icon to see its name. A badge becomes a coloured dot. This is remembered on that computer.
- **Badge colours**: red = urgent (triage waiting, low stock, licence), amber = needs action, blue = unread messages, green = patients in your queue.
- **Quick action** at the top: *Call next patient* (doctors), *Today's triage queue* (staff), *Book appointment* (patients).
- **Account menu** at the bottom: My profile, View website, Collapse menu, Log out. The current page is scrolled into view in long menus.

## What's new in v16: outpatient queue, one-time prescriptions, referral after 6 hours
- **Outpatient queue (virtual and physical)**:
  - Each confirmed patient gets a **waiting room** link. It's in the confirmation email (new `{room_link}` placeholder), on the patient's portal appointment page, and works without logging in.
  - On the day, check-in opens 60 minutes before the booked time (configurable). After checking in, the patient sees their **place in the queue** and the **estimated wait**, updated every 10 seconds.
  - Reception can check patients in from the Triage queue, and triage checks a patient in automatically.
- **Doctor → My queue today**:
  - **Now seeing** card: Start Zoom, Clerking, Call again, *Didn't join – back of queue*, **Finish** and **Finish & call next**.
  - The waiting list is ordered: patients referred in first, then triage category, then Express, then check-in time, then booked time. Each patient has a **Call** button. The screen refreshes every 20 seconds.
  - Calling a patient flips their waiting room to a big **Join the video consultation** button (in person: "please proceed to the consultation room"). It plays a chime, vibrates and flashes the tab title, and an SMS/email goes out with the Zoom link.
  - **Finish** marks the patient as seen, which counts in the workload report.
- **One-time prescription**:
  - Issued automatically when a clerking with medicines is **signed**, with a code like **RX-7K3M-Q9TD**, valid for 30 days (configurable).
  - The printable copy has the letterhead, patient, allergies and medicines (items already given at the clinic are crossed out: *do not dispense*), the prescriber's signature and registration number, and a **pharmacist box**. It tells the pharmacist to verify at `/rx`, dispense only if VALID, **tick "Dispensed" online to cancel it**, then tick, sign and stamp the paper.
  - The **pharmacist page `/rx`** takes the code and shows VALID or NOT VALID, the patient (name partly hidden), age, prescriber and the medicines. The pharmacist enters their name and pharmacy, ticks *Dispensed*, and it can never be used again. A second attempt shows *Dispensed – no longer valid* with where and when.
  - Patients download it from the portal and from the plan email. Admin → Pharmacy → **Prescriptions** lists every prescription with its status and where it was dispensed, and can **cancel** one.
- **Not seen after 6 hours → offer another consultant**:
  - Every 10 minutes (`php artisan psychoafia:referral-offers`, or on staff page loads when the scheduler isn't running), patients still not called N hours (default 6) after their booked time get an SMS/email: *"Would you like to be referred to another consultant? YES / NO"*. The clinic is told too.
  - The links open a confirmation page, so link previews can't answer for the patient. **Yes** moves the appointment to the best available consultant (offers the service, video-capable, lightest load). The patient is placed **first in that consultant's queue** and gets their waiting-room link. If no consultant is free, the clinic is alerted.
- **Settings**: Settings → Booking & accounts → *Outpatient queue* and *One-time prescriptions*. The message wording is under Notifications.

## What's new in v15: child & adolescent clerking form, and date of birth required
- **Date of birth is required** at patient sign-up, on the patient profile, and on **every booking**, guests included. Sex is optional. The booking form says *"Booking for a child? Enter the child's date of birth."* A DOB given on a booking also fills a missing DOB on the patient's profile.
- **Different clerking forms by age**:
  - The clerking form is chosen from the patient's age **on the visit date**: up to 16 gets the **Child & adolescent psychiatric clerking**, older patients get the adult form.
  - The age limit is set under Settings → Booking & accounts → *Clinical forms*.
  - The doctor can switch form while the record is a draft, and is warned if the age suggests the other form.
  - Old bookings without a DOB show a prompt on the clerking page. The DOB entered there is saved to the booking and the patient's profile.
- **Child & adolescent form** follows the JOOTRH Department of Mental Health form, sections **A–P**:
  - **A** registration and guardian details;
  - **B** consent and assent;
  - **C** referral and presenting complaints;
  - **D** pregnancy, birth and milestones;
  - **E** education and social functioning;
  - **F** past and family history;
  - **G** a 17-domain symptom review (present / absent / uncertain + details);
  - **H** safeguarding: 10 concerns (yes / no / uncertain + evidence), and the action required;
  - **I** mental status examination, including play;
  - **J** physical and developmental examination, with vitals pre-filled from triage and BMI calculated;
  - **K** formulation and the shared **ICD-11 diagnosis search**;
  - **L** a 7-domain risk grid; the overall risk is set to the highest rating;
  - **M** interventions, plus the shared **prescribing from stock, medication plan and follow-up**;
  - **N** follow-up and MDT review;
  - **O** screening tools;
  - **P** documents.
- **Signing a child record** also requires: consent or assent recorded (or the reason it wasn't), at least one risk domain rated, and a safeguarding action whenever a safeguarding concern is marked *Yes*.
- **Carry-forward**: on the next child visit, guardian, birth, development and school details are carried over, the visit is marked *Follow-up* and the visit number goes up by one.
- **Print view**: child records print section by section, with symptom, safeguarding and risk tables. Appointment pages show the patient's age, with a *Child* tag.

## What's new in v14.1: licences must be verified by an admin
- **Uploading a licence no longer lets a clinician work by itself.** Every licence copy waits as *Awaiting verification* until an admin with **Approve & suspend doctors** verifies it. A licence an admin uploads on a doctor's behalf counts as verified. The old "admin must verify" setting has been removed because verification is now always required.
- **Doctors with accounts (renewals)**:
  - If their current verified licence is still valid, they keep working while the renewal waits. They see "Renewed licence awaiting verification".
  - If it has expired, they're locked out, with the message "Your licence is awaiting verification – uploading alone doesn't activate your access", until the renewal is verified.
- **New applicants – two approvals**: **1 · Account** (approve) and **2 · Licence** (verify). They can only work when both are done, in either order.
  - The dashboard's waiting list shows both steps per clinician.
  - The Doctors list has a *Verify licence* button.
  - The sidebar badge counts accounts to approve plus licences to verify.
  - Emails explain what's still outstanding.
- The doctor's page shows the two steps. Uploads awaiting verification appear separately from the verified licence, with the AI reading and **Verify / Reject**. A verified licence can be **revoked**, for example if the regulator suspends the clinician. The clinician is emailed when a licence is verified or rejected.
- Licences made current without verification in v14 return to *Awaiting verification* when you migrate.

## What's new in v14: clinician practising licences
- **Licence at sign-up**: applicants upload a copy of their licence (PDF or photo) with its **activation** and **expiry** dates. The licence number is taken from the same section.
- **AI reads the dates from the licence**:
  - When a copy is chosen, the AI (the same API key as Self-assessment & AI) reads the licence number, activation date and expiry date and fills them in, highlighted.
  - The clinician checks the details and can correct them before submitting.
  - The admin sees what the AI read next to what was entered, with a warning if they differ.
  - If AI isn't set up, or a copy can't be read, the clinician types the dates.
  - Turn it on or off under Settings → Booking & accounts → *Clinician practising licences*.
- **Expiry tracking and lock-out**:
  - When a licence has expired (or is missing or rejected), the clinician is sent to the **Practising licence** page on every sign-in and every page. The message is "Your practising licence has expired… upload your renewed licence to continue".
  - They can't see appointments, and they're **hidden from booking**, transfers and automatic assignment until they upload a valid licence.
  - Optional: the admin must verify each licence before the clinician can continue.
- **Reminders**:
  - A "renew soon" banner appears from 30 days before expiry (configurable).
  - Email and SMS reminders go out on days 30, 14, 7 and 1 before expiry (configurable), plus a notice on the day the licence expires.
  - The clinic gets a list of expired licences.
  - The daily scheduler runs `php artisan psychoafia:licence-reminders` at 07:30. Without the scheduler, the first admin dashboard visit each day sends them.
- **Admin → Doctors**:
  - The list shows each doctor's licence status and expiry, with a filter (expired, expiring soon, awaiting verification, no licence, rejected).
  - Each doctor's page has a licence panel: open the copy, see the AI reading, **Verify** or **Reject** with a reason (emailed to the clinician), see the full renewal history, and **upload a licence on their behalf**.
- Licence copies are stored privately (`storage/app/private/licenses`) and are only viewable by the clinician and by staff with View doctors permission.
- **Note:** doctors already in the system have no licence on record, so they'll be asked to upload one at their next sign-in. Upload theirs for them from Admin → Doctors, or switch tracking off until you're ready.

## What's new in v13: medicine inventory and prescribing from stock
- **Admin → Pharmacy → Medicine inventory**:
  - Summary cards show the number of medicines, how many are low or out of stock, how many expire within 90 days, and the total stock value.
  - You can search and filter (category, low, out, expiring, active or inactive) and export to CSV.
- **Medicine catalogue**: name, strength, generic name or brand, form, unit, category, code or barcode, reorder level, unit cost, selling price, notes, and an active switch. You can enter **opening stock** when adding a medicine.
- **Batches with expiry dates**:
  - Stock is withdrawn from the batch that expires first. Expired batches are never dispensed, and you're warned when a medicine has expired stock.
  - **Add stock**: record a delivery or opening stock, with quantity, batch number, expiry, unit cost, supplier and invoice or delivery-note number.
  - **Adjust**: count correction (add or remove), returned by patient, expired (removes only expired batches) and damaged or lost. A reason is required, and you can choose a batch or let it pick automatically.
- **Stock log** (Admin → Pharmacy → Stock log):
  - Records every movement: opening, received, dispensed, returns, adjustments, expired, damaged and reversals.
  - Each entry shows the quantity, the balance after, the batch, the reference or patient appointment, the reason, and who did it.
  - Filter by date, type, medicine or user, see totals by type, and export to CSV.
- **Reverse a dispense** (dispensed in error) returns the quantity to the same batch. Each dispense can only be reversed once, and the reversal is logged.
- **Prescribing from stock** (clerking → Management plan):
  - Type a medicine name to search **clinic stock**. Each result shows the live quantity: green when in stock, amber when low, red when out. Medicines that aren't stocked can still be prescribed.
  - Picking a stocked medicine fills in the strength and shows **Qty** and **Give from clinic stock**.
  - On **Sign & finish**, the quantities are withdrawn from stock and logged against the patient's appointment.
  - If stock is **too low or out**, the medicine is still prescribed and printed, marked *Get from a pharmacy*, and **stock is not touched**. The doctor sees this before signing.
  - The printed plan and the email have a **Supply** column: *Given here: 30 tablets* or *Get from a pharmacy*.
- **Doctor → Medicine stock**: a read-only list of what's available, with quantities, grouped by category.
- **Medicine categories** (v13.1): **Pharmacy → Categories** lets you add (+), rename, hide or delete categories, with a live search. Renaming updates every medicine in that category; a category that's in use is hidden instead of deleted. The Category box on the medicine form is searchable: type to filter, or pick **+ Add "…" as a new category**. New names are saved to the list automatically. The inventory category filter is searchable too.
- **Suppliers** (v13.2): **Pharmacy → Suppliers** has a live search over name, contact, phone, email and KRA PIN; an Active/Inactive/All filter; and **+ Add supplier** (contact person, phone, email, KRA PIN, address, payment terms, notes). Each supplier's page shows their deliveries, the number of medicines supplied, the value supplied and the last delivery, with call/email buttons and an edit form. A supplier with deliveries is deactivated instead of deleted. The Supplier box on Add stock and on opening stock is searchable, with **+ Add "…" as a new supplier**. Supplier names already typed on old batches are turned into supplier records during the upgrade.
- **New permissions**: View inventory, Manage medicines & receive stock, and Adjust stock. There's a new starter role **Pharmacy / Stores**, and the Clinic Manager role gets all three permissions.

## What's new in v12: ICD-11 search, printable medication plan, follow-up notices
- **ICD-11 search box** on the clerking Diagnosis section:
  - Nothing is listed until you type. Matches are filtered as you go, by code, name or common words (e.g. *PTSD*, *depression*, *khat*, *6A7*).
  - The matching text is highlighted and each result shows its group (Mood, Anxiety, Substance use…). You can move through the list with ↑ ↓ and Enter.
  - Chosen diagnoses appear as neat rows, with a primary/secondary choice and provisional/confirmed/differential.
  - Anything not on the list can be added as free text.
- **Medication plan:**
  - Each medicine is a row: medicine (type-ahead suggestions), dose, how often, route, duration and instructions. There's also *Advice for the patient*.
  - **Print medication plan** gives a clean A4 sheet: clinic letterhead, patient details, allergies, a medicines table in plain language ("Twice a day"), advice, the follow-up date, a signature line and crisis numbers. The diagnosis and clinical notes are never on it.
  - **Email to patient:** a tick-box on *Sign & finish* (on by default), or **Send plan to patient** afterwards. The email includes the medicines table and advice. Patients with an account also see **Your treatment plan** on their appointment page.
  - Last visit's medicines are carried forward into the next clerking for easy refills.
- **Follow-up date:**
  - The date is included in the plan email and SMS.
  - Quick buttons set it for 1 week, 2 weeks, 1 month or 3 months.
  - **An automatic reminder** goes out the day before; the number of days is set in Settings → Notifications → *Patient: follow-up reminder*.
  - The reminder runs each morning from the scheduler. If the scheduler isn't set up, the first admin or doctor dashboard visit after 8 a.m. sends that day's reminders. No patient is reminded twice.
  - To use the scheduler on XAMPP, create a Windows Task Scheduler task that runs every minute:
    `C:\xampp\php\php.exe C:\xampp\htdocs\psychoafia\artisan schedule:run`
  - You can also run it by hand: `php artisan psychoafia:follow-up-reminders`.
- The new email and SMS texts can be edited under Settings → Notifications.

## What's new in v11: confirm-time picker, clerking and triage
- **Confirming is quicker.** The date is pre-filled with the day the patient chose. The time is a drop-down of time slots, grouped by session. The patient's session is marked and its start time is selected. Both can be changed, including to another session or **Other times**. Times you already have a booking at are marked. Set the time steps under **Clinic schedule → Appointment time steps** (default every 30 minutes).
- **Clerking record** (Doctor → appointment → **Start clerking**). It covers:
  - Full psychiatric history: presenting complaint, HPC, past psychiatric and medical history, medications and allergies, family, personal/social, substance use (incl. khat), forensic and premorbid personality.
  - **Mental state examination** (10 domains) and a **risk assessment**: to self, to others, from others, a safety plan and an overall Low/Moderate/High level.
  - Physical exam, investigations and formulation.
  - **Diagnoses with ICD-11 codes**: type a code or name to get suggestions; mark each as primary or secondary and provisional, confirmed or differential.
  - **Management plan**: medication, psychological/social, referrals, follow-up date.
  - **Save draft** as often as you like. **Sign & finish** locks the record and counts the patient as *clerked* in the workload report. Background history is carried forward from the patient's previous record, and earlier clerkings are listed alongside.
  - A printable read-only view is included. Staff with **See clinical notes** can read it from Admin → appointment. Patients never see it.
- **Triage**:
  - Records vital signs (BP, pulse, temp, RR, SpO₂, weight/height with BMI, blood sugar), with values outside the normal range highlighted. It also records the chief complaint, quick safety flags and a category: **Emergency / Urgent / Semi-urgent / Routine**.
  - Flags such as suicidal thoughts, aggression or acute psychosis automatically raise the category.
  - **Emergency and Urgent** alert the assigned clinician and the clinic contacts by SMS and email. Edit the message under Settings → Notifications.
  - New **Admin → Triage queue** for each clinic day: shows who is waiting for triage, then the triaged patients in the order they should be seen.
  - Doctors can triage their own patients too.
  - Lists put the most urgent category first, then Express, then by time, and show a coloured category badge.
- New permission **Triage patients**, and a starter **Triage Nurse** role. The Clinic Manager role gets the new permission.

## What's new in v10: clinician notifications, transfers and workload
- **Doctors get notified (email + SMS)** when a patient's booking is submitted, i.e. paid, cash chosen, or nothing to pay:
  - The **chosen or automatically assigned clinician** gets the patient's name, service, type, date, session and a link to confirm. Express bookings are marked ⚡.
  - If nobody was chosen, the **clinicians on that session's rota** (who offer the service) get an "open request" email so one of them can take it.
  - When staff **assign or change** the clinician, the new clinician is notified.
- **Confirming notifies the patient.** "Notify the patient" is ticked by default when you confirm, reschedule or cancel.
- **Transfers:**
  - In the doctor panel, **"Not available? Transfer to another consultant"** lists the other clinicians, best matches first: offers the service, on that session, does video if needed, and how many patients they already have that day.
  - The doctor gives a reason. The new clinician is notified, the patient is optionally told about the change, and the clinic office gets an alert.
  - If the video meeting was on Zoom, it's re-created for the new clinician.
  - Every change appears under **Clinician changes** on the appointment (who, when, why).
- **Workload:**
  - **Clerked** is counted when a clinician writes clinical notes, or ticks "I have clerked this patient".
  - **Seen** is counted when the appointment is marked **Completed**.
  - **Doctors** see their clerked, seen and booked counts for today, this week and this month on their dashboard.
  - **Admin → Clinician workload** (permission "View doctors") shows each clinician's booked, clerked and seen patients, Express patients seen, transfers in and out, and cancellations, for any date range, with a **CSV export**.
- **Message wording:** all clinician messages are editable in **Settings → Notifications**.
- **Upgrade:** copy the files over, then run `php artisan migrate`, `php artisan optimize:clear` and `npm run build`.

## What's new in v9: clinicians on sessions and Express (VIP) service

### Clinicians per service (v9.1)
- After a patient chooses a service, the **Preferred clinician** list shows **only doctors attached to that service**, under Admin → Doctors → Edit → Services, or the doctor's own profile. A short line says how many clinicians offer it.
- If none are attached, the patient sees "Any available clinician – we'll assign one".
- The server refuses a booking whose clinician doesn't offer the chosen service.

### Clinicians on clinic sessions (the rota)
- **Admin → Clinic schedule → a session → "Clinicians working in this session":** tick the doctors on that session's rota. Leave all unticked if any clinician may see patients in it.
- **On the booking form,** choosing a clinician shows only the days and sessions they work. Each session lists who is on it ("with Dr. Achieng").
- **Automatic assignment:** if a patient chooses "Any available" and exactly one clinician works in that session (and offers the service), the booking is assigned to them.
- **Doctors** see "My clinic sessions" on their dashboard.

### Express (VIP) priority service
- **Settings → Express (VIP) service:**
  - Switch it on and set its name and description.
  - The extra charge can be a **fixed amount** or a **percentage** of the service charge.
  - Choose whether it must be paid online (no cash), whether Express can book **full sessions and days**, and a **shorter minimum notice**.
  - Add a response promise, e.g. "We will contact you within 2 hours".
- **Admin → Services:** choose whether each service offers Express, and optionally set its own Express price.
- **Booking:** patients tick **Upgrade to priority care**, which shows the price for the chosen service. The calendar then offers ⚡ priority places in full sessions and allows shorter notice.
- **Payment:** the amount due is the service charge plus the Express charge, shown as two lines on the payment page. Express is charged even on otherwise exempt services.
- **Priority everywhere:**
  - Staff alerts start with "⚡ EXPRESS – PRIORITY BOOKING".
  - Express requests are **at the top** of the admin appointments list, the dashboard and the doctor's lists, highlighted, with a ⚡ badge throughout.
  - A dashboard card counts Express requests waiting, and there's an "Express only" filter.
  - The appointment page shows a priority banner.
  - Patients see the ⚡ badge on their bookings.
- **Upgrade:** copy the files over, then run `php artisan migrate`, `php artisan optimize:clear` and `npm run build`.

## What's new in v8: clinic schedule (days, sessions, limits, overbooking)
- **Admin → Clinic schedule** (in the sidebar under Clinic; permission "Manage clinic schedule"):
  - **Clinic days:** tick the weekdays you're open.
  - **Sessions:** e.g. Morning 8:00–12:00, Afternoon 12:00–16:00. Each has its own **number of places**, the **days it runs**, and whether it's for in person, video, or both. You can add, edit, switch off or remove sessions.
  - **Maximum bookings per day**, across all sessions.
  - **Allow overbooking on/off.** When off, full sessions and days can't be chosen. When on, patients can still request them, and the booking is flagged **Overbooked** for staff.
  - **Minimum notice** (hours), **how far ahead** people can book, and how long an **unpaid booking holds a place** (default 30 minutes).
  - **Closed dates** (public holidays etc.) with a reason shown to patients.
  - **A 14-day view** of bookings against each day's and session's limits.
- **The booking form** now has a **calendar**:
  - Only open days can be picked, with a green dot for available, amber for a few places left, and greyed out for full or closed.
  - Picking a day lists its **sessions with places left**. Video-only and in-person-only sessions show for the right visit type.
- **Services per session (v8.1):** tick which services each session offers, e.g. Addiction Care only in the Tuesday morning session. A session with nothing ticked offers all services.
  - The calendar then shows only days and sessions that offer the chosen service.
  - Each service's edit page lists the sessions it's attached to.
- **Limits are also checked on the server**, inside a database lock, so two people can't take the last place at once.
- **Existing bookings** keep their labels, because the starter sessions use the old Morning/Afternoon/Late afternoon keys.
- **Upgrade:** copy the files over, then run `php artisan migrate`, `php artisan optimize:clear` and `npm run build`.

## What's new in v7: payments (M-Pesa Daraja and cash) and self-assessment

### Payments
- **Settings → Payments & M-Pesa:**
  - Switch payments on, and choose whether patients pay **when the appointment is created**.
  - Choose the methods (**M-Pesa** and/or **Cash at the clinic**) and the **default method**, and whether guests may pay cash.
  - Daraja settings: environment (Sandbox/Live), Paybill or Till, shortcode, till number, passkey, consumer key and secret, account reference, and the callback address.
  - There's a **Test M-Pesa** button, and the page shows the callback URL to give Safaricom.
- **Each service's charge:** in **Admin → Services**, set the charge (KES) or tick **Exempt from payment**.
- **Booking flow:** Details → **Payment** → request sent.
  - **Patients with an account** pay **inside the patient portal**. Until payment is complete, the booking stays an **"Awaiting payment"** draft: the clinic and doctors don't see it, and no notifications go out. The patient can come back and **Pay now** from the appointment page.
  - Staff can still find drafts with Appointments → filter "Not submitted – awaiting payment". Recording a payment or waiving the charge submits the request.
  - **M-Pesa:** the patient enters their phone, gets the STK prompt, enters their PIN, and the page updates by itself.
  - **Cash:** the booking is marked "Pay at clinic".
  - The clinic and patient are only told about the booking once it is paid, cash is chosen, or nothing is payable.
- **If Safaricom's callback can't reach you** (e.g. on XAMPP without a tunnel), the site asks Daraja for the result after about 25 seconds.
- **Admin:**
  - A **Payments** page with today's and this month's totals, M-Pesa receipts, filters, and a status re-check.
  - On each appointment, staff can record cash or a direct M-Pesa payment, **send an M-Pesa prompt** to the patient's phone, get a **payment link** to send them, or **waive** the charge.
- **Patients** see the payment status, the M-Pesa receipt and a **Pay now** button in their portal.
- **New permissions:** "View payments", "Record & waive payments" and "Payment & M-Pesa settings". The starter roles have been updated.
- **Local testing:** Safaricom must reach the callback over HTTPS. Run `ngrok http 8000` and paste the https address in "Public website address for callbacks".

### Self-assessment and Screening (two separate tabs in the patient portal)
- **Self-assessment** (`/patient/self-assessment`): the wellness check-in, with an AI or standard summary.
- **Screening** (`/patient/screening`): WHO-5, PHQ-9 and GAD-7. Each tab has its own history, and the menu highlights the right tab on its question and result pages.

- **Wellness self-assessment:** sleep, energy, mood, stress, concentration, relationships, physical activity and coping, plus an optional "in your own words" box.
  - When **AI is switched on**, the patient can tick "Write my summary with AI" and gets a personal, plain-language summary from Anthropic Claude.
  - **When AI is off or unavailable,** a standard summary is produced automatically: strengths, areas that need care, practical tips, and whether to see a clinician.
- **Screening tools** patients can use on their own: **WHO-5** (wellbeing), **PHQ-9** (mood) and **GAD-7** (anxiety), scored with the standard bands.
- **Results:** every result is a **summary, never a diagnosis** (the disclaimer is editable). Results show change since last time, and history is private by default.
- **Sharing:** patients can **share** a result with the clinic, or attach it when booking. Clinicians see shared results on the appointment, and staff with the "View shared screenings" permission can too.
- **Safety:** if the PHQ-9 self-harm question is answered above "Not at all", or the free text mentions suicide or self-harm, the result shows crisis numbers prominently and an **"Ask the clinic to contact me"** button. That button sends an urgent email (and optional SMS) to staff.
- **Settings → Self-assessment & AI:** turn each tool on or off, edit the disclaimer and sharing option, and set up AI (Anthropic API key, model, length) with a **Test AI** button.
- **What goes to the AI:** only the answers and the patient's own words. Never their name or contact details.

**Upgrade:** copy the files over, then run `php artisan migrate`, `php artisan optimize:clear` and `npm run build`.

## What's new in v6: telepsychiatry (remote consultations) and Zoom
- **Telepsychiatry page:** a public page at `/telepsychiatry`, linked from the menu, explaining how remote care works. It lists **services available remotely** (any service ticked "Available by video") and the clinicians who offer video, plus what patients need, when video isn't suitable, and FAQs.
- **Patients can request remote sessions:**
  - The booking form starts with **In person / Remotely by video**. Choosing video shows only services and clinicians that offer it.
  - Patients say where they'll be during the session (for safety) and agree to have their consultation by video.
  - Patient portal links ("Request a video consultation") and buttons on the Telepsychiatry page open the form with video already selected.
- **Zoom settings:** **Settings → Telepsychiatry & Zoom** takes your Server-to-Server OAuth app (Account ID, Client ID, Client secret), a default host, and meeting options: waiting room, passcode, join before host, mute, recording. There's a **Test Zoom** button and step-by-step setup help.
  - Each clinician can have their own Zoom host email (Admin → Doctors → Edit).
  - No Zoom yet? Choose **Manual**: staff paste any meeting link (Zoom, Google Meet, Teams).
- **Automatic meetings:**
  - When a video appointment is **confirmed**, a Zoom meeting is created and the patient gets the join link and passcode by SMS and email, using the "Video consultation confirmed" template.
  - Rescheduling updates the meeting, and cancelling, or switching to in person, deletes it.
- **Join and start buttons:**
  - Patients see **Join now** in their portal from 15 minutes before the session (configurable), plus a reminder of what they need.
  - Clinicians get **Start as host** on their dashboard and the appointment page. It always fetches a fresh Zoom host link.
  - Staff can change the visit type, paste or replace a link, copy the patient link, or recreate the Zoom meeting.
- **Privacy:** Zoom meeting titles use only the booking reference, never the patient's name. Recording is off by default.
- **Upgrade:** copy the files over, then run `php artisan migrate`, `php artisan optimize:clear` and `npm run build`.

## What's new in v5: account activation by email
- **Switch it on** in **Settings → Booking & accounts → Account activation by email**. Patients and clinicians each have their own switch, and you can set how long the link stays valid (default 48 hours).
- **Patients** get an activation email when they register. Until they click the link they see a "Check your email" page, which has a resend button and lets them fix a mistyped email. They can't use the portal or book while logged in until then.
- **Clinicians** confirm their email when they register, and still need admin approval. The admin dashboard and the Doctors list show whether each clinician has confirmed.
- **Changing email:** if someone changes their email in their profile, they confirm the new address the same way.
- **Admins** can resend the link or mark an account as confirmed by hand, for example after a phone call. This is on the doctor's edit page and the patient's page.
- **The wording** of the activation email is editable in **Settings → Notifications → Account activation email**.
- **Existing accounts** count as already confirmed, so switching this on never locks anyone out.
- **Set up Email first.** Without it, activation emails only go to the log, and the Booking & accounts page warns you about this.
- **Upgrade:** copy the files over, then run `php artisan migrate`, `php artisan optimize:clear` and `npm run build`.

## What's new in v4: roles & permissions
- **Users & access** in the admin sidebar has two pages:
  - **Staff users:** add clinic staff (receptionists, managers, editors) and make each one either a Super administrator or Clinic staff with a role. You can also suspend or remove them.
  - **Roles & permissions:** create roles, tick exactly what each role can do, duplicate a role, and see a who-can-do-what table.
- **Three starter roles:** Clinic Manager, Receptionist and Content Editor. Edit or delete them as you like.
- **18 permissions** covering the dashboard, appointments (view, manage, clinical notes, delete), doctors, patients, messages, services, website content, settings, email/SMS, and staff management.
- **The sidebar shows only what each person is allowed to use.** Every page and button is also checked on the server, so typing a URL doesn't get around it.
- **You can't lock yourself out:** you can't remove your own super-admin access, and the last active super administrator can't be removed.
- **Upgrade:** copy the files over, then run `php artisan migrate`, `php artisan optimize:clear` and `npm run build`. Your existing admin account stays a Super administrator.

## What's new in v3
- **Settings, grouped in the admin sidebar:**
  - General: name, logo, favicon, time zone, currency, social links
  - Website content: announcement bar, home page text and photo, About, footer
  - Contact & crisis lines: contact details and a Google Map
  - Booking & accounts: turn booking or guest booking on and off, how far ahead people can book, open or close sign-ups
  - Email: SMTP settings plus a test button
  - SMS: Advanta or compatible gateway, plus a test button
  - Notifications: what patients receive by SMS and email, with editable wording
  - Notification log: every email and SMS sent, with errors if any failed
- **Automatic notifications:**
  - Patients hear from you when a booking is received, confirmed or rescheduled, and cancelled.
  - Staff get an email (and optionally an SMS) for new bookings, cancellations, messages and clinician sign-ups.
  - Clinicians get an email when their account is approved.
- **Forgot password:** password reset by email works once email is set up.
- **Design improvements:**
  - Grouped sidebar that slides in on mobile
  - Pop-up confirmation messages that close on their own
  - Buttons that show a spinner while saving, so nothing gets submitted twice
  - Show/hide buttons on password fields
  - Previews when you pick a photo
  - SMS character counters
  - A sticky "Call / Book" bar on phones
  - A header shadow when you scroll
  - Service photos on the home page
  - A setup checklist on the admin dashboard

## Email setup tips
- **Gmail:** host `smtp.gmail.com`, port 587, TLS. Your username is your Gmail address, and the password must be a Google *App Password*.
- **Your domain's mail server (cPanel or DirectAdmin):** host `mail.yourdomain.com`, port 465 with SSL (or 587 with TLS). Use the full mailbox address as the username.
- While "Send real emails" is off, emails are written to `storage/logs/laravel.log`, which is handy for testing.

## SMS setup (Advanta)
Get your **API key**, **Partner ID** and **Sender ID (shortcode)** from the Advanta dashboard. The default endpoint is `https://quicksms.advantasms.com/api/services/sendsms/`. Other gateways that use the same API (such as Celcom Africa) work too: just change the endpoint. Choose "Test mode" to try things without using credits.

Secrets (the SMTP password and SMS API key) are stored encrypted with your `APP_KEY`. If you change `APP_KEY`, enter them again.

## Fresh install

```cmd
cd C:\xampp\htdocs
composer create-project laravel/laravel psychoafia
cd psychoafia
```
Copy these files in, set the MySQL database in `.env`, then run:
```cmd
php artisan migrate --seed
php artisan storage:link
npm install
npm run build
php artisan serve
```

## Logins (local testing)

| Role | URL | Email | Password |
|---|---|---|---|
| Admin | /login | admin@psychoafia.test (or your `ADMIN_EMAIL`) | ChangeMe@2026 (or your `ADMIN_PASSWORD`) |
| Doctor (demo) | /login | doctor@psychoafia.test | Doctor@2026 |
| Patient (demo) | /login | patient@psychoafia.test | Patient@2026 |

All roles use the same login page, and each user is sent to their own area after signing in. The demo accounts are created only when `APP_ENV=local`. Delete them before going live.

## What each role can do

**Patients** register at `/register`, or book as a guest without an account. They can:
- See a dashboard with upcoming appointments and recent history, plus crisis numbers
- Book appointments with their details filled in automatically, and choose a clinician
- Track status (pending → confirmed with date and time → completed) and cancel upcoming appointments
- Edit their profile: name, email, phone, photo, date of birth, gender, address, insurance, emergency contact, and password

**Doctors** register at `/register/doctor`. Their account stays pending until an admin approves it. They can:
- See a dashboard with today's schedule, requests to confirm, and open requests for their services that they can take on
- View their appointments and patient details, set the confirmed time and status, and write clinical notes that patients can't see
- Edit their profile: title, specialty, qualifications, registration number, bio, languages, photo, services offered, and password
- Appear on the public **Our Team** page and their own profile page, with a "Book with Dr. X" button, once the admin publishes them

**Admin** can:
- Approve, suspend, add, edit and remove doctors, and choose whether each one appears on the website
- View and suspend patients
- Assign a clinician to any appointment, and see doctors' notes
- Configure services: name, text, icon, image, fee, duration, video option, order, visibility
- Edit **site settings**: clinic name, home page headline and text, About text, contact details, WhatsApp number, alert email and crisis numbers. Changes go live immediately.

## Notes
- **Password resets** use email, so set up Email in Settings first.
- **Privacy:** patients can see only their own appointments. Doctors see only appointments assigned to them, plus unassigned requests for services they offer.
- **Photos** are stored in `storage/app/public`, which is why `php artisan storage:link` is needed.

## Suggested next steps
- Appointment reminders the day before (needs the Laravel scheduler or a cron job)
- Doctor availability slots, so patients can pick an exact time
- Patient documents and prescriptions

## v21 – Partner pharmacies (send prescriptions to a pharmacy near the patient)

* **Pharmacies apply to join** at `/pharmacies/join`. They enter the PPB premises licence, its expiry date and a copy, the pharmacist in charge, the county, town and landmark, opening hours, and whether they deliver. Links are on the login page and in the site footer.
* **Admin → Pharmacy → Partner pharmacies** lists applications, shows the licence copy, and lets you approve, reject or suspend each pharmacy. Approving activates the pharmacy's sign-in and emails them. New permissions are `pharmacies.view` and `pharmacies.manage`.
* **After signing a clerking** with medicines to buy, the doctor goes straight to *Send to a pharmacy near the patient*.
  * Pharmacies are grouped **Same town → Same county → Neighbouring county → Further away**.
  * The doctor confirms the patient's county and town, picks a pharmacy and sends.
  * The pharmacy gets the prescription in its portal plus an email and SMS. The patient is told where to collect by SMS and email.
  * The Clinical care card also has *Send to another pharmacy* and *Withdraw*.
* **Pharmacy portal** (role `pharmacy`):
  * a dashboard and New / Preparing / Dispensed tabs;
  * **Accept**, **Ready for collection** (texts the patient), **Can't supply** (alerts the doctor and the clinic so it can be re-sent) and **Mark as dispensed** (the one-time code is then used up);
  * a page to update its details and upload a renewed licence.
* **Patients** see the pharmacy, its phone and progress on their appointment page. They can set their county and town in *My profile*.
* **Settings → Booking & accounts → Partner pharmacies** has switches to turn the feature on or off and to open or close applications.
* Migration `2026_11_17_000032_create_partner_pharmacies` adds the `partner_pharmacies` table, sending and progress columns on `prescriptions`, and `county`/`town` on `patient_profiles`.

### v21.1 – every pharmacy and patient message goes by SMS and email
Every message below is now sent by **both email and SMS**.
* **To the pharmacy:**
  * application received;
  * approved, rejected or suspended;
  * new prescription (the SMS includes the portal link);
  * prescription moved to another pharmacy;
  * prescription withdrawn.
* **To the patient:**
  * sent to a pharmacy;
  * ready for collection;
  * the pharmacy can't supply it;
  * withdrawn;
  * dispensed (a safety confirmation).
* **To the prescriber and the clinic:** the pharmacy can't supply it.

A pharmacy without its own alert email gets emails at its sign-in email. SMS only goes out when SMS is set up under Settings → SMS.

## v22 – Consent to assessment & treatment, confirmed by a one-time code (SMS + email)
* On the booking form, below the privacy-notice tick box, there is a new tick box: **“I consent to assessment and treatment…”**. It mentions confidentiality and its limits, and that consent can be withdrawn.
* Ticking it opens **Confirm your consent**:
  * **Send code** sends a 6-digit code by **SMS to the phone number and by email**, if an email was given.
  * The patient types the code, and it is checked automatically once 6 digits are in.
  * Codes expire after 10 minutes. There are 5 tries per code, a 60-second wait between codes, and requests are rate-limited.
  * Changing the phone number after verifying needs a new code.
  * Without JavaScript, the code can be typed and checked when the form is sent.
* The booking can't be sent until consent is confirmed.
* The appointment saves `treatment_consent_at`, `consent_verified_at` and `consent_verified_via` (masked destinations, e.g. “SMS to 0712•••678 + email to ge•••@x.com”). These show on the admin and doctor appointment pages. Bookings with no recorded consent show a reminder to take consent at the visit.
* The code is **never stored in the notification log**: it shows as ••••••.
* Settings → Booking & accounts → **Consent to treatment confirmed by code** turns it on or off.
* Migration `2026_11_17_000033_add_treatment_consent_to_appointments`.

## v23 – Mental Health Department clerkship forms (psychiatrist & psychologist)
The forms from *Psychiatrist and Psychologists clerkship* are now built-in forms, under Admin → Clerking forms.

| Part | Form (key) | Notes |
|---|---|---|
| A | **General mental health screening** (`screening`) | Scored questionnaires: WHO-5 (raw score, % and band), PC-PTSD-5, PHQ-9 (item 9 flags suicide risk), GAD-7, AUDIT-C (cut-off by sex: men 4+, women 3+), and SAD PERSONS. Also the suicide screen, the clinical decision grid, management and the next review date. Totals and interpretation update as you tick. The scores become the record summary. |
| 2 – Form 1 | **Initial psychotherapy clerking** (`psychotherapy`) | Presenting problem, psychosocial and psychiatric assessment, risk, therapy plan, goals and the first intervention. |
| 2 – Form 2 | **Psychotherapy session notes** (`therapy_followup`) | Opens automatically once the patient has a signed psychotherapy record. The session number is counted automatically. |
| 3 | **Counselling session** (`counselling`) | The session number is counted automatically. |
| 4A | General psychiatry clerkship (`general`) | Was already built in, unchanged. |
| 4B | **Child & adolescent psychiatry clerking** (`child_4b`) | Developmental history, school, MSE, risk and safeguarding, formulation, diagnosis, management with referrals, and follow-up. Settings → Clinical forms → *Form for children* chooses between the detailed child form and 4B. |
| 4C | MAT monthly review | **Not added**, because the MAT forms were removed in v20.9. |

* New field type **`scale`**, a scored questionnaire. Its answers are keyed by score, and items can have their own options (e.g. AUDIT-C). The total, percentage, interpretation band and flags show on screen, on the printed record and on the blank paper form.
* Migration `2026_11_17_000034_add_mental_health_department_forms`:
  * registers the forms;
  * links the **Psychotherapy** service to the psychotherapy form, if it was on *Automatic*;
  * adds two bookable services: **Mental Health Screening (free)** and **Counselling** (free for registered patients; adjust the fee under Admin → Services).
* The Plan section no longer shows *Psychological interventions* twice when the form already has that field.

## v23.1 – A service can have several clerking forms
* **Admin → Services → Edit:**
  * tick every form doctors may use for the service, and pick one as **Default** (or *Automatic – by age*);
  * picking a default ticks it, and unticking the default switches back to Automatic.
* **Clerking screen:** when a service has more than one form, they show as one-click buttons ("Psychotherapy forms: Initial · Session notes"). Any other form is still in the *Other form* list.
* **Admin → Clerking forms:** "Used for" lists every service that offers the form, marking where it is the default.
* Migration `2026_11_17_000035_add_clerking_forms_list_to_services` adds `services.clerking_forms` (JSON) and fills it from the current form. Psychotherapy services also get *Session notes*.

### v23.2 – "Clinic forms" on the clerking screen
* Next to the form dropdown there is now a **Clinic forms** button. It opens a panel where the clinician ticks the forms that clinic (the appointment's service) uses and picks the **default**, the same as in Admin → Services.
* The change applies to every patient booked for that clinic. Records already started keep their form.
* Settings → Clinical forms → **Clinicians can choose a clinic’s forms** controls it (on by default). When it's off, only Admin → Services can change a clinic's forms.

## v24 – Audit trail: who accessed patient records (day & time)
* **Admin → Administration → Audit trail** has a new permission, `audit.view` ("View the audit trail"). Super admins have it automatically.
* An entry is written every time someone **opens, changes, signs, prints or sends** a patient's record, including:
  * appointment pages (admin, doctor and the patient's own portal), the clerking record, the clinical record, triage and the care plan;
  * the patient profile;
  * prescriptions (printing, sending to a pharmacy, and the partner pharmacy's view and dispensing).
* Each entry stores:
  * the **day and time** (to the second);
  * the user, a name and role snapshot (kept even if the account is deleted);
  * the action and area;
  * the patient's name and phone and the appointment reference or prescription code;
  * the IP address and browser.
* Reloading the same page within 2 minutes counts once. Changes, signing, printing and sending are always recorded.
* **Filters:** patient (name, phone or reference), staff member, action, area and date range. **Export CSV**, and the export itself is recorded.
* **"Who accessed this record"** shows the last 8 entries, with a link to the full trail, on the admin appointment page and the patient page. Only people with `audit.view` see it.
* Entries **can't be edited or deleted** from the application.
* Migration `2026_11_17_000036_create_record_access_logs`. To switch logging off (not recommended), set `psychoafia.audit.enabled`.

### v24.1 – Audit trail also records system changes
* Every change by a signed-in user is now recorded, as well as patient records. That covers services, clerking forms, settings, staff and roles, doctors, the clinic schedule, medicines and stock, pharmacies, messages and so on. Each entry has **who, what (e.g. "Service: Psychotherapy"), the action (Added / Changed / Deleted) and the day and time**.
* More patient actions are recorded: the doctor's **clinic queue** (call, check-in, finish, requeue) and **payments** (cash, M-Pesa requests, adjustments).
* Failed attempts (a form sent back with errors) are no longer recorded as changes.
* Audit trail tabs: **Everything · Patient records · System changes**. The CSV has a "What was changed" column.
* Migration `2026_11_17_000037_add_subject_to_record_access_logs`.

## v24.2 – Headings in Raleway
* Headings and subheadings (`h1`–`h3`, `.font-display` and anything using `font-serif`) now use **Raleway**, the font on myafya.africa, instead of Fraunces. Body text stays Inter.
* It's loaded on the website, the portals, the print pages (records, plans, prescriptions, blank forms) and the email header.
* Numbers in headings use lining figures, so stats like “8,900+” line up.
* Run `npm run build` after updating.

## v25 – Tighter spacing, specialists sub-menu, Our clinics, clinic consent form, free screening on the home page
* **Spacing:**
  * public page sections went from `py-24` to `py-14 lg:py-16`, the page header from `py-16 lg:py-20` to `py-10 lg:py-14`;
  * smaller gaps between headings and grids, and the hero gap went from 14 to 10;
  * headings have a slightly tighter word spacing (Raleway's spaces are wide).
* **Menu:**
  * **Our specialists ▾** has Psychiatrists · Psychologists · Counsellors · All specialists, via `/team?type=…`. Clinicians are sorted by keywords in their *Specialty / role* or title. The team page has filter chips.
  * The desktop menu has dropdowns and now shows from the `lg` width; the phone menu shows the sub-items indented.
* **Our clinics ▾** (`/clinics`): Find a clinic near you · Add a facility.
  * Patients filter by county, town, type or search, or tap **Near me** (browser location; only used to sort, never saved). Facilities with map coordinates show "About X km away"; others are ranked same town → same county → neighbouring county.
  * Our own branches are marked *Our clinic* and shown first with **Book**. Others show *Verified*.
  * **Add a facility** (`/clinics/add`), open to anyone: facility details, an optional "use my location" button, and the details of the person suggesting it. It is **not listed until verified**. Staff get an email and SMS. The person suggesting it is told by SMS and email when it is received and when it is verified or rejected.
  * **Admin → Pharmacy → Clinics & facilities:** tabs for Awaiting verification / Verified / Not listed; Verify & list, Reject or unlist (with a reason), Edit, Remove, and **Add facility** for our own branches (listed straight away). New permissions: `facilities.view` and `facilities.manage`.
* **Consent form when booking:**
  * Ticking “I have read and agree to the consent…” **opens the full consent form** in a pop-up. The box is ticked only after “I have read…” and **I agree**. Changing clinic asks again.
  * The general consent text is in Settings → Booking & accounts → *Consent form*. Each clinic can add its own part under Admin → Services → *Consent form for this clinic*, which is shown after the general one.
  * The exact text agreed to is saved on the appointment, with “View the consent form the patient agreed to” on the admin appointment page.
  * Consent is now required for every booking. The SMS/email code step is still controlled by its own switch.
* **Free screening** (`/screening`):
  * There's a new home-page section and a **Free screening** menu item. No account is needed and answers are not saved (session only). Signed-in patients go to their portal version, which keeps their history.
  * The result page shows the band, score and summary, crisis numbers for risky answers, **Book an appointment** / **Clinics near me**, and **Request a call back**, which alerts staff by email and SMS (marked URGENT for risk answers).
  * Switch in Settings → *Free screening on the website for anyone*.
* Migration `2026_11_17_000038_create_facilities_and_clinic_consent`.

## v26 – Clinician portal redesign
* **Overview** (doctor dashboard), rebuilt to the new design:
  * "Welcome back, Dr. {surname}" with the date (EAT), plus **Call next patient** (when the queue is on) and **My appointments**;
  * **4 stat cards with 7-point mini charts:** Appointments today (bars per day), My patients (all patients, new per week), Open notes (unsigned records), My earnings (last 30 days at the clinician's share);
  * **Schedule with a week strip:** Mon–Sun with a dot on busy days, ‹ › to change week, click a day. Each row shows time · duration, avatar initials, name, service · Online/In person, triage, a **Start** video button and a status pill;
  * **Next request** (green card): the next pending request, or an open request for the doctor's services with **Take this patient**, or the next confirmed appointment;
  * **Tasks:** booking requests, notes to complete, patients waiting in the queue, practising licence (days left);
  * open requests to pick up, recently seen patients, and workload (seen and clerked today, this week and this month) with my sessions.
* **New pages:**
  * **My patients:** one row per person, with last visit, visit count and note status;
  * **Clinical notes:** *To complete* and *Signed* tabs, plus "Seen but not clerked";
  * **Earnings:** last 30 days, this month, a 6-month chart and the list of paid appointments;
  * **My sessions:** the clinic sessions you're on and the services you offer.
* **Sidebar for clinicians:**
  * *Workspace*: Overview · My queue · Appointments · My patients · Clinical notes;
  * *My practice*: Earnings · My sessions · Practising licence · Profile & services;
  * *Clinic*: Medicine stock · Clerking forms.
  * The area name is now "Clinician portal".
* Settings → Clinical forms: **Show “My earnings” to clinicians** and **Clinician share of paid fees (%)**, default 80%.
* No migration.

## v27 – Clinicians set their own fees and availability; new Earnings page
* **Profile & fees** (Clinician portal → My practice):
  * *My profile*: practice county and town, clinic and address, qualifications, languages, about me; the licence status with a link.
  * *Services and fees*: tick each service the clinician offers and set **their own patient fee** (blank = the clinic's fee) and **visit format** (Online and in person / Online only / In person only). A live line shows "Your 80% · KSh 4,000 / Clinic 20% · KSh 1,000".
  * Unticking a service stops new bookings. Existing visits keep their original fee.
  * Services moved off *My profile*, so its save no longer wipes the fees.
* **Fees at booking:**
  * a booking with a chosen clinician is charged **their** fee for the service; "Any available clinician" uses the clinic's fee;
  * Express is still added on top, and free (exempt) services stay free;
  * the booking form shows each clinician's fee next to their name and hides clinicians whose visit format doesn't match the visit type. The server checks this again.
* **Availability** (Clinician portal → My practice, which replaces *My sessions*):
  * weekly days plus start and finish time, and **time off** (block dates, with an optional private reason; it warns if appointments already exist that day). The clinic sessions the clinician is on are listed underneath.
  * New bookings with a clinician must fall on their days, inside their hours (overlapping the session), and not on a blocked date. The booking calendar hides days and sessions that don't fit, the form shows "Available: Mon–Fri · 08:00–17:00 · away 22 Dec", and `ClinicSchedule::check` enforces it.
* **Earnings** (redesigned):
  * period selector (7 / 30 / 90 days, this month, last month, this year, all time);
  * cards for **Collected** (number of payments), **My share** and **Clinic share**;
  * a payment history with the patient, date · service · method, *your share* "Of KSh X", and **Details**.
* **Public specialist profile:** each service shows that clinician's fee and visit format, their availability, and a **Book with Dr …** button.
* **Settings → Clinical forms:** *Clinicians set their own fees* (on), with an optional lowest and highest fee.
* Migrations: `2026_11_17_000039_add_doctor_fees_and_practice`, `2026_11_17_000040_create_doctor_availability`.

### v27.1 – Fix: 500 error on the clerking page
* `htmlspecialchars(): … array given` in `doctor/clerking/field.blade.php`. A record moved between forms that share a field name with a different kind of field (e.g. *intervention*: tick boxes in Counselling, a text box in Psychotherapy) held a list where text was expected.
* New `ClerkingForms::fitValue()` makes any stored value fit the field it is shown in: lists become text, text becomes a list, and a single choice is kept. It is used on the clerking screen and in printed records. The next save stores the right kind.

## v27.2 – "Urgent help" button instead of the long crisis strip
* The crisis strip at the top of the website is replaced by a slim bar with an **Urgent help** button, plus "In danger now? Call 999 or 112" on wider screens. Patients also get the button in their portal header.
* The button opens a pop-up, **Urgent help in Kenya**:
  * **Immediate danger** (red): big call buttons for the emergency numbers (any crisis line whose number is 999 / 112 / 911; "999 / 112" becomes two buttons);
  * **Crisis and emotional support**: mobile numbers (e.g. Befrienders Kenya) with **Call** and **SMS** buttons;
  * **Other services**: toll-free lines with a call button;
  * links to booking and free screening for non-urgent needs.
* The numbers come from **Settings → Contact & crisis lines**, as before. New default lines (used until you save your own list): Childline Kenya 116, gender-based violence helpline 1195, NACADA 1192.
* The pop-up also opens via `#urgent-help` in any link. It closes with ✕, Esc or a click outside.

## v28 – Sign in with Google
* **Continue with Google** on the login page, and **Sign up with Google** on the create-account page. It uses Google OAuth 2.0 / OpenID Connect directly through Laravel's HTTP client, so no new Composer package is needed.
* **Existing accounts** are matched by Google ID, then by Google-verified email, and the Google ID is linked on first use. Pending or suspended accounts are refused as with a password login. Staff and clinicians can use it only if *Staff and clinicians can sign in with Google* is on.
* **New patients** (if *New patients can create an account with Google* is on and patient sign-up is open) go to **Finish creating your account**: name (from Google), phone, date of birth, optional gender and the privacy notice. The email counts as verified.
* Accounts linked to Google can set a password under My profile without entering a current one.
* **Settings → Booking & accounts → Sign in with Google:** the switch, Client ID, Client secret (stored encrypted), and the two options. The redirect URI to register in Google is shown there: `https://psychoafya.com/auth/google/callback`.
* Migration `2026_11_17_000041_add_google_id_to_users`.

## v29 – Website redesign (Figtree, new green, new home page)
* **Font:** **Figtree** everywhere (website, portals, print pages, email header), replacing Raleway and Inter. On the website h1 is 800 weight and h2 700, with tight letter spacing.
* **Colours:** a fresher brand green (`brand-700` #10664f, `brand-50` #ecf7f2, `brand-900` #0e3d33) across the whole system. The website page background is now white.
* **Header:**
  * logo · **Free screening · Services ▾ · Clinicians ▾ · How it works** · **Register** · **Book a visit**;
  * *Services* has All services, Online consultations and Clinics near you; *Clinicians* has Psychiatrists, Psychologists, Counsellors and All clinicians;
  * Log in is in the slim green top bar (next to *Urgent help*); About and Contact are in the phone menu and the footer.
* **Home page:**
  * **Hero:** a rounded mint panel with the eyebrow "Mental health care in Kenya", the headline "Mental health care at your own pace", the intro, **Free screening** and **Book a visit**, and the hero photo filling the right half;
  * **Free Services:** three tinted cards with illustrations – Mental health screening (to `/screening`), **One minute pause** (new, `/pause`) and Message a clinician (to Contact) – plus "All screening tools";
  * **How It Works** (`#how-it-works`): three numbered steps in one bordered card;
  * **About {clinic}:** a mint panel with "Who provides care", "Your choices" and **Find a clinician**, with a picture or built-in illustration;
  * Services, Telepsychiatry, Team, FAQ and the call to action stay below.
* **One minute pause** (`/pause`): an animated breathing guide (in 4s · hold 2s · out 6s) with a 1:00 countdown, Start/Pause and Reset.
* **Settings → Website content:** new *About section picture* upload. The hero texts default to the new wording; if they were saved in Settings before, edit them there.
* No migration. Run `npm run build`.

## v29.1 – Original menus restored
* The website header and menus are back exactly as in v28. Only the **Figtree** font is new there.

## v30 – Admin panel redesign
Applies to the **admin & staff** area only. The clinician, pharmacy and patient portals are unchanged.
* **Sidebar:** dark green with a larger logo. The menu is grouped as **Workspace** (Overview, Appointments, Patients, Clinicians, Messages, Payments), **Care tools** (Video consults, Clinic schedule, Prescriptions, Clerking forms, Medicine inventory), **Partners** (Pharmacies, Clinics & facilities), then Website and Administration (folded). The current page shows as a solid green pill. Same pages and permissions as before.
* **Top bar:**
  * **search** for patients and appointments (name, phone, email or booking reference; `Ctrl K`) on a new results page, `/admin/search`;
  * a **bell** listing everything that needs attention (pending bookings, unread messages, clinicians to approve, low stock, applications);
  * the **account menu** (name, role, My profile, View website, Collapse menu, Log out).
* **Page heading:** a large title with the date or subtitle, and the page buttons on the right, on every admin page.
* **Dashboard overview:**
  * four cards with 14-day trend lines: Appointments today (vs yesterday), Total patients (+ this week), Active clinicians (+ this week), Revenue this week (vs last week, paid payments);
  * a **Partner licences** banner: clinician and partner-pharmacy licences expired or due soon, with **Review licences**;
  * **Appointment activity:** a line chart per day split by Psychiatry / Psychology / Counselling / Not assigned, over the last 7, 30 or 90 days;
  * **Service mix:** a donut of bookings by service (7/30/90 days);
  * **Today's appointments** table and **Awaiting confirmation**, plus quick chips for unassigned bookings and unread messages;
  * the clinician-approval list and the setup checklist still show at the top when needed.
* No migration. Run `npm run build`.

## v31 – "4D view" on the hero photo
* The hero photo drifts slowly. A dark pill in its corner has **4D view** and a pause/play button.
* **4D view** opens a pop-up, "{room name} · 4D view":
  * the camera moves slowly across the room, with pause/play;
  * **Viewpoint** slider (or drag across the photo) to move left/right;
  * **Time of day** slider (6:00 am – 8:00 pm): cool morning light, bright noon, golden evening, dim dusk;
  * **Reset**; floating dust in the light.
* Respects "reduce motion" settings (no automatic movement).
* Settings → Website content: **Show the "4D view"** (on/off) and **4D view – room name** (default "Counselling room"). It only appears when a hero photo is uploaded.
* No migration. Run `npm run build`.

## v32 – Donate
* **Website menu:** new **Donate** item (between Free screening and About).
* **Donate page** (`/donate`):
  * intro: "The {clinic} Care Fund", the headline, the intro text ending "KES 2,500 funds one full session.";
  * **Raised so far · Sessions funded · Donors** (live totals);
  * a **Where your money goes** card;
  * **Donate with M-Pesa** form:
    * amount buttons (KES 500 / 1,500 / 2,500 / 5,000 / 10,000) or another amount, with a live line such as "Funds 1 full therapy session.";
    * **One-off gift / Monthly giving**;
    * M-Pesa number, name, email for the receipt, message of hope;
    * **Give anonymously** (the name is not saved);
    * a "Donate KES …" button that sends the M-Pesa PIN prompt.
* **After giving:** a "Check your phone" page that updates by itself, then **Thank you** (or why it failed, with Try again). The receipt goes by **email and SMS**.
* **Monthly giving:** M-Pesa can't take money automatically, so monthly givers get an SMS and email reminder each month with a link to give again (daily at 09:15 via the scheduler, or when an admin opens the dashboard).
* **Admin → Workspace → Donations:**
  * totals (raised, this month, sessions funded, donors and monthly givers);
  * filters (search, status, frequency, method, dates);
  * the gifts list with receipts, messages and statuses;
  * **Export CSV**;
  * **Record a gift** for cash, bank or direct-to-till gifts.
* **Settings → Donations:**
  * on/off, fund name, headline, intro, "where your money goes" (one per line), show totals;
  * session cost, amount buttons, default amount, smallest gift, monthly giving on/off, amount raised before going online.
* **Permissions:** `donations.view`, `donations.manage`. Uses the existing M-Pesa (Daraja) settings and callback URL; donation STK pushes use the account reference "DONATION".
* **Migration:** `000042_create_donations`. Run `php artisan migrate` (deploy.sh does it on the server) and `npm run build`.

## v33 – Card & bank payments (Pesapal)
* **Pesapal API 3.0** (hosted payment page: Visa, Mastercard and bank payments). No extra packages.
* **Donate page:** new **Pay with: M-Pesa / Card or bank** choice.
  * Card/bank opens Pesapal's secure page, then returns to "Confirming your gift" → **Thank you** (receipt by email/SMS).
  * Email *or* phone is needed for card gifts.
* **Appointment payments:** a third option, **Card or bank**, beside M-Pesa and Cash. Pesapal → back to the waiting page → paid → the booking is sent to the clinic, exactly like M-Pesa. Express bookings that require online payment accept card too.
* **Confirmation:** each payment is confirmed twice – when the customer returns from Pesapal, and by Pesapal's notification (IPN) to `/payments/pesapal/ipn/{secret}`. The IPN is registered automatically and is CSRF-exempt. Pending card payments are re-checked while the page is open and given up after 2 hours.
* **Settings → Payments, M-Pesa & card:**
  * **Offer card or bank (Pesapal)**; default method can now be Card;
  * a new **Card & bank (Pesapal)** section: environment (sandbox/live), consumer key, consumer secret (stored encrypted), name shown to customers, notification address;
  * **Test Pesapal** button.
* **Settings → Donations:** **Offer card or bank (Pesapal)**.
* **Admin:** payments and donations show the method "Card / bank". The Payments filter has Card / bank. The Pesapal confirmation code is kept in the receipt column.
* No migration. Run `npm run build`.

## v34 – Zoom set-up check
* **Test Zoom** now does a full check:
  * signs in and looks up the default host, and says whether that Zoom user is licensed (free Basic users are cut off after 40 minutes);
  * creates, reads and deletes a short test meeting;
  * if a step fails, the message names the missing scope.
* The set-up steps list the exact scopes: `meeting:write:meeting:admin`, `meeting:read:meeting:admin`, `meeting:update:meeting:admin`, `meeting:delete:meeting:admin`, `user:read:user:admin`.
* No migration, no CSS/JS change.

## v35 – Log in / Create account visible on phones
* **Top dark bar** (phones and tablets): **Log in · Create account** on the right, next to *Urgent help*. Signed-in users see **My account**.
* **Header:** a **Log in** button beside the ☰ menu (or the user's avatar when signed in).
* **☰ menu:** **Log in** and **Create account** buttons at the top.
* Desktop is unchanged. Run `npm run build` (new button styles).

## v36 – Consultation room (video inside the system)
* **Clinicians:** **Open consultation room** (on the appointment's video panel, **Start** on the Overview, **Start consultation** in My queue).
  * A full-screen page with the **Zoom video on the left** and the **clerking form on the right**.
  * The clinician starts as host inside the page and admits the patient from the waiting room.
  * Saving the clerking (and prescribing) stays inside the right-hand panel.
  * **Layout** button toggles side by side / stacked; **Start in Zoom app** stays as a backup.
* **Patients:** **Join now** opens the video inside their portal, with no Zoom app needed. "or open in the Zoom app" stays as a backup. Opens 15 minutes before the start (same rule as before).
* **Technology:** Zoom **Meeting SDK for Web (Component View)** v6.2.0, loaded from Zoom's CDN only on the room pages.
  * The server signs a short-lived SDK JWT (role 1 host, 0 patient).
  * The host also gets a ZAK from Zoom to start the meeting.
  * Join details come from `POST …/room/join` (owner or assigned clinician only, no-store).
* **Embed mode:** any portal page opened with `?embed=1` shows content only. Forms, links and redirects keep `embed=1` (`KeepEmbedMode` middleware).
* **Settings → Telepsychiatry & Zoom → Consultation room:** on/off, Meeting SDK Client ID and Client secret (encrypted). When off or empty, everything works as before.
* **Zoom set-up:**
  1. A **General app** with **Meeting SDK** switched on (Development keys are fine for meetings on your own account).
  2. Add **`user:read:zak:admin`** to the Server-to-Server app.
  3. Add your site addresses to the General app's **domain allow list**.
* **Install:** nothing to install – the SDK is loaded from Zoom's CDN (`source.zoom.us`) on the room pages only (see v36.1). Run `npm run build`. No migration.

## v36.1 – Zoom SDK from Zoom's CDN
* `npm install @zoom/meetingsdk` clashed with React 19 (used by `@laravel/multiplex`).
* The room now loads Zoom's SDK and its own React 18 from `https://source.zoom.us/{version}/…` only when someone presses Start/Join. Nothing to install.
* The version is `zoom.sdk_version` in config/psychoafia.php (default 6.2.0).

## v37 – Suggestions & complaints
* **Home page:** a new **Suggestions & complaints** section at the bottom (above the final call to action).
  * Choose **Suggestion / Complaint / Compliment** and what it's about (booking, clinician, payments, video, clinic, website, other), then write the message.
  * Send **anonymously** (no contact details kept), or leave a name, email and phone and tick **I would like a reply**.
  * An emergency notice points to 999 / 112 / 1199.
  * The sender gets a reference (e.g. FB-7KQ2MX).
* Also at **/feedback**, with a **Suggestions & complaints** link in the footer.
* **Staff alert:** by email to the notification address. Complaints also go by SMS when staff SMS is set up.
* **Admin → Workspace → Suggestions & complaints** (badge = new):
  * counts (new, open complaints, this month), filters and search;
  * each item has a status (New / In progress / Resolved), an internal note, and a **reply** sent by email and/or SMS, recorded with the date.
* **Permissions:** `feedback.view`, `feedback.manage`. Spam protection: hidden honeypot field, and 5 submissions a minute per visitor.
* **Migration:** `000043_create_feedback`. Run `php artisan migrate` and `npm run build`.

## v37.1 – Donate in the footer; heading colour fix
* **Donate** is no longer in the main menu. It's in the footer links (with a heart); the page is still at `/donate`.
* **Fix:** headings on dark banners (e.g. "Taking the first step is often the hardest…") were dark green on green. The default heading colour now yields to classes such as `text-white`. Run `npm run build`.

## v37.2 – Announcement link fix
* The announcement bar's link was saved as `www.` (incomplete) and led to "site can't be reached".
* The link is now forgiving: `/book`, `book`, `www.site.com` (gets `https://`), `https://…`, `tel:` and `mailto:` work. Anything unusable, or empty, goes to the booking page.
* The settings help text explains what to enter. No build or migration needed.

## v38 – Lapsed licences: still on the website, not bookable
* **Website:** clinicians whose practising licence has expired (or is missing or awaiting verification) now **still appear** on the Our team, home, about and telepsychiatry pages and keep their profile page.
* **No booking:** their profile shows **"Not taking bookings at the moment"** instead of the Book buttons, with a link to book with any available clinician.
* **Still blocked, as before:**
  * the booking form's clinician list only offers licensed clinicians, and the booking is refused server-side;
  * admin can't assign them (greyed out in the list);
  * the clinic schedule skips them, and they can't use the clinical panel until the licence is renewed and verified.
* **New:** a clinician can't transfer a patient to a colleague whose licence isn't current.
* `User::publicDoctors()` no longer filters on licence. Use `->licensed()` too wherever a clinician could be booked or given work. `User::isBookable()` is the helper for views.
* No migration. Run `npm run build` (new note styles).

## v38.1 – Same-day booking of long sessions
* Online booking used a session's **start** time for the minimum-notice rule. So a 6pm–11pm Evening session closed at 4pm, even though it runs until 11pm.
* Now a session stays bookable while there's still time left in it after the notice period: the **end time minus one slot** (30 min) must be at least the notice hours away. With 2 hours' notice, Evening 6pm–11pm can be booked until about 8:30pm.
* Applies to the calendar and the server-side check (Express uses its own notice hours). No build or migration needed.

## v39 – Renewal allowance (keep working while the licence is renewed)
* Blocking a clinician whose licence has expired (or is missing, rejected or awaiting verification) is still automatic.
* **Admin → Clinicians → (clinician) → Practising licence → "Allow to keep working while renewing":**
  * choose an end date (at most 60 days; `licenses.max_grace_days`) and a reason, e.g. "Renewal submitted to KMPDC, receipt seen";
  * needs the *Approve & suspend doctors* permission.
* **Until that date the clinician works normally:** clinical panel open, bookable, assignable, can receive transfers and appears in the clinic schedule.
* **The day after the date, the block returns by itself**, unless a renewed licence has been verified meanwhile. **End now** stops it early.
* The clinician is told by email and SMS, and their licence page shows "You can keep working until …" with a prompt to upload the renewal.
* **Clinicians list:** a purple pill "Allowed to work until …". The panel shows who gave the allowance, when, and why (changes are also in the Audit trail).
* **Migration:** `000044_add_license_grace_to_doctor_profiles`. Run `php artisan migrate` and `npm run build`.

## v39.1 – Clearer consultation-room errors
* "Already has other meetings in progress" now explains that one Zoom host can run one meeting at a time: end the other meeting, or give each clinician their own Zoom user.
* Friendlier messages also for "host hasn't started" (patient side) and signature problems. Run `npm run build`.
