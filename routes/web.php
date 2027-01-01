<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\VerificationController;
use App\Http\Controllers\Doctor;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\Patient;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\TeamController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public site
|--------------------------------------------------------------------------
*/
Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::post('/contact', [PageController::class, 'sendMessage'])
    ->middleware('throttle:5,1')->name('contact.send');

Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
Route::get('/services/{service}', [ServiceController::class, 'show'])->name('services.show');

Route::get('/telepsychiatry', [PageController::class, 'telepsychiatry'])->name('telepsychiatry');
Route::get('/team', [TeamController::class, 'index'])->name('team.index');

// Card & bank payments (Pesapal): the customer comes back here, and Pesapal sends notifications here.
Route::get('/payments/pesapal/return', [\App\Http\Controllers\PesapalController::class, 'return'])->name('pesapal.return');
Route::match(['get', 'post'], '/payments/pesapal/ipn/{token}', [\App\Http\Controllers\PesapalController::class, 'ipn'])->name('pesapal.ipn');

// Suggestions & complaints
Route::get('/feedback', [\App\Http\Controllers\FeedbackController::class, 'create'])->name('feedback.create');
Route::post('/feedback', [\App\Http\Controllers\FeedbackController::class, 'store'])->middleware('throttle:5,1')->name('feedback.store');

// Donate: sponsor therapy through the care fund (M-Pesa)
Route::get('/donate', [\App\Http\Controllers\DonationController::class, 'index'])->name('donate.index');
Route::post('/donate', [\App\Http\Controllers\DonationController::class, 'store'])->middleware('throttle:6,1')->name('donate.store');
Route::get('/donate/{donation}', [\App\Http\Controllers\DonationController::class, 'show'])->name('donate.show');
Route::get('/donate/{donation}/status', [\App\Http\Controllers\DonationController::class, 'status'])->middleware('throttle:40,1')->name('donate.status');

// Free: one-minute breathing pause
Route::view('/pause', 'pages.pause')->name('pause');

// Our clinics – facilities near you; anyone can suggest one (listed after verification)
Route::get('/clinics', [\App\Http\Controllers\ClinicController::class, 'index'])->name('clinics.index');
Route::get('/clinics/add', [\App\Http\Controllers\ClinicController::class, 'create'])->name('clinics.create');
Route::post('/clinics/add', [\App\Http\Controllers\ClinicController::class, 'store'])->middleware('throttle:5,10')->name('clinics.store');

// Free screening for anyone (not saved)
Route::get('/screening', [\App\Http\Controllers\PublicScreeningController::class, 'index'])->name('screening.public');
Route::post('/screening/call-me', [\App\Http\Controllers\PublicScreeningController::class, 'callback'])->middleware('throttle:3,10')->name('screening.public.callback');
Route::get('/screening/{tool}', [\App\Http\Controllers\PublicScreeningController::class, 'show'])->where('tool', '[a-z0-9]+')->name('screening.public.show');
Route::post('/screening/{tool}', [\App\Http\Controllers\PublicScreeningController::class, 'store'])->where('tool', '[a-z0-9]+')->middleware('throttle:20,10')->name('screening.public.store');
Route::get('/screening/{tool}/result', [\App\Http\Controllers\PublicScreeningController::class, 'result'])->where('tool', '[a-z0-9]+')->name('screening.public.result');
Route::get('/team/{doctor}', [TeamController::class, 'show'])->whereNumber('doctor')->name('team.show');

Route::get('/book', [AppointmentController::class, 'create'])->name('appointments.create');
Route::post('/book', [AppointmentController::class, 'store'])
    ->middleware('throttle:5,1')->name('appointments.store');
Route::get('/book/thank-you', [AppointmentController::class, 'thanks'])->name('appointments.thanks');

// Payment step (signed link for guests, or the logged-in patient who owns the booking)
Route::get('/book/{reference}/pay', [PaymentController::class, 'show'])->name('appointments.pay');
Route::post('/book/{reference}/pay', [PaymentController::class, 'pay'])->middleware('throttle:6,1')->name('appointments.pay.submit');
Route::get('/book/{reference}/pay/{payment}', [PaymentController::class, 'waiting'])->whereNumber('payment')->name('appointments.pay.waiting');
Route::get('/book/{reference}/pay/{payment}/status', [PaymentController::class, 'status'])->middleware('throttle:40,1')->name('appointments.pay.status');

// Safaricom Daraja callback (CSRF-exempt, see bootstrap/app.php)
Route::post('/payments/mpesa/callback/{token}', [PaymentController::class, 'callback'])->name('payments.mpesa.callback');

/*
|--------------------------------------------------------------------------
| Accounts (one login for admins, doctors and patients)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:20,1')->name('login.attempt');

    Route::get('/register', [RegisterController::class, 'showPatient'])->name('register');
    Route::post('/register', [RegisterController::class, 'storePatient'])->middleware('throttle:5,1')->name('register.store');

    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:5,1')->name('password.update');

    // Sign in with Google
    Route::get('/auth/google', [\App\Http\Controllers\Auth\GoogleAuthController::class, 'redirect'])->middleware('throttle:20,1')->name('auth.google');
    Route::get('/auth/google/callback', [\App\Http\Controllers\Auth\GoogleAuthController::class, 'callback'])->middleware('throttle:20,1')->name('auth.google.callback');
    Route::get('/auth/google/finish', [\App\Http\Controllers\Auth\GoogleAuthController::class, 'finish'])->name('auth.google.finish');
    Route::post('/auth/google/finish', [\App\Http\Controllers\Auth\GoogleAuthController::class, 'store'])->middleware('throttle:10,1')->name('auth.google.store');

    // Partner pharmacies apply to join
    Route::get('/pharmacies/join', [\App\Http\Controllers\PharmacyApplicationController::class, 'show'])->name('pharmacies.apply');
    Route::post('/pharmacies/join', [\App\Http\Controllers\PharmacyApplicationController::class, 'store'])->middleware('throttle:5,1')->name('pharmacies.apply.store');

    Route::get('/register/doctor', [RegisterController::class, 'showDoctor'])->name('register.doctor');
    Route::post('/register/doctor', [RegisterController::class, 'storeDoctor'])->middleware('throttle:5,1')->name('register.doctor.store');
});

// Email activation (Settings → Booking & accounts). Works logged in or not.
Route::get('/email/verify', [VerificationController::class, 'notice'])->name('verification.notice');
Route::get('/email/verify/{id}/{hash}', [VerificationController::class, 'verify'])
    ->middleware(['signed', 'throttle:10,1'])->whereNumber('id')->name('verification.verify');
Route::post('/email/verification-notification', [VerificationController::class, 'resend'])
    ->middleware(['auth', 'throttle:3,1'])->name('verification.send');
Route::post('/email/resend', [VerificationController::class, 'resendByEmail'])
    ->middleware('throttle:3,1')->name('verification.resend');

// Old admin login URL still works.
Route::redirect('/admin/login', '/login');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Sends each user to the right dashboard for their role.
    Route::get('/dashboard', fn () => redirect()->route(auth()->user()->dashboardRoute()))
        ->middleware('role')->name('dashboard');

    // Profile – every role can edit their own account.
    Route::middleware('role')->prefix('account')->name('profile.')->group(function () {
        Route::get('/profile', [ProfileController::class, 'edit'])->name('edit');
        Route::put('/profile', [ProfileController::class, 'update'])->name('update');
        Route::put('/password', [ProfileController::class, 'updatePassword'])->name('password');
        Route::delete('/avatar', [ProfileController::class, 'removeAvatar'])->name('avatar.remove');
    });
});

/*
|--------------------------------------------------------------------------
| Patient portal
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:patient'])->prefix('patient')->name('patient.')->group(function () {
    Route::get('/', [Patient\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/appointments', [Patient\AppointmentController::class, 'index'])->name('appointments.index');
    Route::get('/appointments/{appointment}', [Patient\AppointmentController::class, 'show'])->name('appointments.show');
    Route::patch('/appointments/{appointment}/cancel', [Patient\AppointmentController::class, 'cancel'])->name('appointments.cancel');
    Route::get('/appointments/{appointment}/plan', [Patient\AppointmentController::class, 'plan'])->name('appointments.plan');
    Route::get('/appointments/{appointment}/room', [\App\Http\Controllers\ConsultationRoomController::class, 'patient'])->name('appointments.room');
    Route::post('/appointments/{appointment}/room/join', [\App\Http\Controllers\ConsultationRoomController::class, 'join'])->middleware('throttle:20,1')->name('appointments.room.join');

    // Step 2 of booking: payment, inside the portal. The request is only sent to the clinic once this is done.
    Route::get('/appointments/{reference}/pay', [PaymentController::class, 'show'])->name('appointments.pay');
    Route::post('/appointments/{reference}/pay', [PaymentController::class, 'pay'])->middleware('throttle:6,1')->name('appointments.pay.submit');
    Route::get('/appointments/{reference}/pay/{payment}', [PaymentController::class, 'waiting'])->whereNumber('payment')->name('appointments.pay.waiting');

    // Self-assessment (wellness check-in) and Screening (WHO-5, PHQ-9, GAD-7) – two separate tabs
    Route::get('/self-assessment', [Patient\ScreeningController::class, 'assessment'])->name('assessment.index');
    Route::get('/screening', [Patient\ScreeningController::class, 'index'])->name('screening.index');
    Route::get('/self-care/{tool}', [Patient\ScreeningController::class, 'create'])->where('tool', '[a-z0-9]+')->name('screening.create');
    Route::post('/self-care/{tool}', [Patient\ScreeningController::class, 'store'])->where('tool', '[a-z0-9]+')->middleware('throttle:10,1')->name('screening.store');
    Route::get('/self-care/results/{screening}', [Patient\ScreeningController::class, 'show'])->name('screening.show');
    Route::post('/self-care/results/{screening}/share', [Patient\ScreeningController::class, 'share'])->name('screening.share');
    Route::post('/self-care/results/{screening}/help', [Patient\ScreeningController::class, 'requestHelp'])->middleware('throttle:3,10')->name('screening.help');
    Route::delete('/self-care/results/{screening}', [Patient\ScreeningController::class, 'destroy'])->name('screening.destroy');
});

/*
|--------------------------------------------------------------------------
| Doctor panel
|--------------------------------------------------------------------------
*/
// Licence page – always reachable, even when the licence has expired.
Route::middleware(['auth', 'role:doctor'])->prefix('doctor')->name('doctor.')->group(function () {
    Route::get('/licence', [Doctor\LicenseController::class, 'edit'])->name('license.edit');
    Route::post('/licence', [Doctor\LicenseController::class, 'store'])->middleware('throttle:10,1')->name('license.store');
    Route::get('/licence/{license}/file', [Doctor\LicenseController::class, 'file'])->name('license.file');
});

Route::middleware(['auth', 'role:doctor', 'licensed'])->prefix('doctor')->name('doctor.')->group(function () {
    Route::get('/', [Doctor\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/patients', [Doctor\PracticeController::class, 'patients'])->name('patients.index');
    Route::get('/notes', [Doctor\PracticeController::class, 'notes'])->name('notes.index');
    Route::get('/earnings', [Doctor\PracticeController::class, 'earnings'])->name('earnings');
    Route::redirect('/sessions', '/doctor/availability')->name('sessions');
    Route::get('/availability', [Doctor\AvailabilityController::class, 'edit'])->name('availability');
    Route::put('/availability', [Doctor\AvailabilityController::class, 'update'])->name('availability.update');
    Route::post('/availability/time-off', [Doctor\AvailabilityController::class, 'blockDate'])->name('availability.block');
    Route::delete('/availability/time-off/{id}', [Doctor\AvailabilityController::class, 'unblockDate'])->whereNumber('id')->name('availability.unblock');
    Route::get('/profile-fees', [Doctor\ProfileFeesController::class, 'edit'])->name('profile-fees.edit');
    Route::put('/profile-fees', [Doctor\ProfileFeesController::class, 'update'])->name('profile-fees.update');
    Route::get('/appointments', [Doctor\AppointmentController::class, 'index'])->name('appointments.index');
    Route::get('/appointments/{appointment}', [Doctor\AppointmentController::class, 'show'])->name('appointments.show');
    Route::patch('/appointments/{appointment}', [Doctor\AppointmentController::class, 'update'])->name('appointments.update');
    Route::post('/appointments/{appointment}/claim', [Doctor\AppointmentController::class, 'claim'])->name('appointments.claim');
    Route::post('/appointments/{appointment}/transfer', [Doctor\AppointmentController::class, 'transfer'])->name('appointments.transfer');
    Route::post('/appointments/{appointment}/meeting', [Doctor\AppointmentController::class, 'meeting'])->middleware('throttle:10,1')->name('appointments.meeting');
    Route::get('/appointments/{appointment}/start', [Doctor\AppointmentController::class, 'start'])->name('appointments.start');
    Route::get('/appointments/{appointment}/room', [\App\Http\Controllers\ConsultationRoomController::class, 'doctor'])->name('appointments.room');
    Route::post('/appointments/{appointment}/room/join', [\App\Http\Controllers\ConsultationRoomController::class, 'join'])->middleware('throttle:20,1')->name('appointments.room.join');

    // Clerking (clinical record) and triage
    Route::get('/appointments/{appointment}/clerking', [Doctor\ClinicalRecordController::class, 'edit'])->name('clerking.edit');
    Route::put('/appointments/{appointment}/clerking', [Doctor\ClinicalRecordController::class, 'update'])->name('clerking.update');
    Route::post('/appointments/{appointment}/clerking/form', [Doctor\ClinicalRecordController::class, 'switchForm'])->name('clerking.form');
    Route::put('/appointments/{appointment}/clerking/clinic-forms', [Doctor\ClinicalRecordController::class, 'clinicForms'])->name('clerking.clinic-forms');
    Route::get('/records/{record}', [Doctor\ClinicalRecordController::class, 'show'])->name('records.show');
    Route::get('/medicine-stock', [Doctor\StockController::class, 'index'])->name('stock.index');
    Route::get('/forms', [\App\Http\Controllers\FormPreviewController::class, 'index'])->name('forms.index');
    Route::get('/forms/{type}', [\App\Http\Controllers\FormPreviewController::class, 'show'])->name('forms.show');

    // Outpatient queue: check-in, call next (Zoom), finish
    Route::get('/queue', [Doctor\QueueController::class, 'index'])->name('queue.index');
    Route::post('/queue/next', [Doctor\QueueController::class, 'next'])->name('queue.next');
    Route::post('/queue/{appointment}/call', [Doctor\QueueController::class, 'call'])->name('queue.call');
    Route::post('/queue/{appointment}/finish', [Doctor\QueueController::class, 'finish'])->name('queue.finish');
    Route::post('/queue/{appointment}/requeue', [Doctor\QueueController::class, 'requeue'])->name('queue.requeue');
    Route::post('/queue/{appointment}/check-in', [Doctor\QueueController::class, 'checkIn'])->name('queue.checkin');
    Route::get('/records/{record}/plan', [Doctor\ClinicalRecordController::class, 'plan'])->name('records.plan');
    Route::post('/records/{record}/plan/send', [Doctor\ClinicalRecordController::class, 'sendPlan'])->middleware('throttle:10,1')->name('records.plan.send');
    Route::get('/appointments/{appointment}/triage', [Doctor\ClinicalRecordController::class, 'triage'])->name('triage.create');
    Route::post('/appointments/{appointment}/triage', [Doctor\ClinicalRecordController::class, 'storeTriage'])->name('triage.store');
});

/*
|--------------------------------------------------------------------------
| Admin
|--------------------------------------------------------------------------
*/
// Super administrators can do everything. Clinic staff get what their role allows
// (Admin → Roles & permissions). Each route below checks one permission.
Route::middleware(['auth', 'role:admin,staff'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->middleware('can:dashboard.view')->name('dashboard');
    Route::get('/search', Admin\SearchController::class)->name('search');
    Route::get('/feedback', [Admin\FeedbackController::class, 'index'])->middleware('can:feedback.view')->name('feedback.index');
    Route::get('/feedback/{feedback}', [Admin\FeedbackController::class, 'show'])->middleware('can:feedback.view')->name('feedback.show');
    Route::put('/feedback/{feedback}', [Admin\FeedbackController::class, 'update'])->middleware('can:feedback.manage')->name('feedback.update');
    Route::get('/donations', [Admin\DonationController::class, 'index'])->middleware('can:donations.view')->name('donations.index');
    Route::get('/donations/export', [Admin\DonationController::class, 'export'])->middleware('can:donations.manage')->name('donations.export');
    Route::post('/donations', [Admin\DonationController::class, 'store'])->middleware('can:donations.manage')->name('donations.store');

    // Appointments
    Route::get('/appointments', [Admin\AppointmentController::class, 'index'])->middleware('can:appointments.view')->name('appointments.index');
    Route::get('/appointments/{appointment}', [Admin\AppointmentController::class, 'show'])->middleware('can:appointments.view')->name('appointments.show');
    Route::patch('/appointments/{appointment}', [Admin\AppointmentController::class, 'update'])->middleware('can:appointments.manage')->name('appointments.update');
    Route::delete('/appointments/{appointment}', [Admin\AppointmentController::class, 'destroy'])->middleware('can:appointments.delete')->name('appointments.destroy');
    Route::post('/appointments/{appointment}/meeting', [Admin\AppointmentController::class, 'meeting'])->middleware(['can:appointments.manage', 'throttle:10,1'])->name('appointments.meeting');
    Route::get('/appointments/{appointment}/start', [Admin\AppointmentController::class, 'start'])->middleware('can:appointments.manage')->name('appointments.start');

    // Clinician licences
    Route::get('/doctors/{doctor}/licences/{license}/file', [Admin\DoctorLicenseController::class, 'file'])->middleware('can:doctors.view')->name('doctors.license.file');
    Route::post('/doctors/{doctor}/licences', [Admin\DoctorLicenseController::class, 'store'])->middleware('can:doctors.manage')->name('doctors.license.store');
    Route::patch('/doctors/{doctor}/licences/{license}', [Admin\DoctorLicenseController::class, 'review'])->middleware('can:doctors.approve')->name('doctors.license.review');
    Route::post('/doctors/{doctor}/licence-allowance', [Admin\DoctorLicenseController::class, 'grace'])->middleware('can:doctors.approve')->name('doctors.license.grace');
    Route::delete('/doctors/{doctor}/licence-allowance', [Admin\DoctorLicenseController::class, 'endGrace'])->middleware('can:doctors.approve')->name('doctors.license.grace.end');

    // Medicine inventory: catalogue, opening stock, deliveries, adjustments and the stock log
    Route::middleware('can:inventory.view')->prefix('inventory')->name('inventory.')->group(function () {
        Route::get('/', [Admin\InventoryController::class, 'index'])->name('index');
        Route::get('/log', [Admin\InventoryController::class, 'logs'])->name('logs');
        Route::middleware('can:inventory.manage')->group(function () {
            Route::get('/medicines/create', [Admin\InventoryController::class, 'create'])->name('create');
            Route::post('/medicines', [Admin\InventoryController::class, 'store'])->name('store');
            Route::get('/medicines/{medicine}/edit', [Admin\InventoryController::class, 'edit'])->name('edit');
            Route::put('/medicines/{medicine}', [Admin\InventoryController::class, 'update'])->name('update');
            Route::post('/medicines/{medicine}/receive', [Admin\InventoryController::class, 'receive'])->name('receive');
            Route::get('/categories', [Admin\MedicineCategoryController::class, 'index'])->name('categories.index');
            Route::post('/categories', [Admin\MedicineCategoryController::class, 'store'])->name('categories.store');
            Route::put('/categories/{category}', [Admin\MedicineCategoryController::class, 'update'])->name('categories.update');
            Route::delete('/categories/{category}', [Admin\MedicineCategoryController::class, 'destroy'])->name('categories.destroy');
            Route::get('/suppliers', [Admin\SupplierController::class, 'index'])->name('suppliers.index');
            Route::post('/suppliers', [Admin\SupplierController::class, 'store'])->name('suppliers.store');
            Route::get('/suppliers/{supplier}', [Admin\SupplierController::class, 'show'])->name('suppliers.show');
            Route::put('/suppliers/{supplier}', [Admin\SupplierController::class, 'update'])->name('suppliers.update');
            Route::delete('/suppliers/{supplier}', [Admin\SupplierController::class, 'destroy'])->name('suppliers.destroy');
        });
        Route::middleware('can:inventory.adjust')->group(function () {
            Route::post('/medicines/{medicine}/adjust', [Admin\InventoryController::class, 'adjust'])->name('adjust');
            Route::post('/movements/{movement}/reverse', [Admin\InventoryController::class, 'reverse'])->name('reverse');
        });
        Route::get('/medicines/{medicine}', [Admin\InventoryController::class, 'show'])->name('show');
    });

    // Clerking forms: preview, blank print, and the form builder
    Route::get('/forms', [\App\Http\Controllers\FormPreviewController::class, 'index'])->middleware('can:appointments.view')->name('forms.index');
    Route::middleware('can:forms.manage')->group(function () {
        Route::get('/forms/create', [Admin\ClerkingFormController::class, 'create'])->name('forms.create');
        Route::post('/forms', [Admin\ClerkingFormController::class, 'store'])->name('forms.store');
        Route::get('/forms/{form}/edit', [Admin\ClerkingFormController::class, 'edit'])->name('forms.edit');
        Route::put('/forms/{form}', [Admin\ClerkingFormController::class, 'update'])->name('forms.update');
        Route::post('/forms/{type}/duplicate', [Admin\ClerkingFormController::class, 'duplicate'])->name('forms.duplicate');
        Route::patch('/forms/{form}/toggle', [Admin\ClerkingFormController::class, 'toggle'])->name('forms.toggle');
        Route::delete('/forms/{form}', [Admin\ClerkingFormController::class, 'destroy'])->name('forms.destroy');
    });
    Route::get('/forms/{type}', [\App\Http\Controllers\FormPreviewController::class, 'show'])->middleware('can:appointments.view')->name('forms.show');

    // Partner pharmacies
    Route::get('/pharmacies', [Admin\PartnerPharmacyController::class, 'index'])->middleware('can:pharmacies.view')->name('pharmacies.index');
    Route::get('/pharmacies/{pharmacy}', [Admin\PartnerPharmacyController::class, 'show'])->middleware('can:pharmacies.view')->name('pharmacies.show');
    Route::get('/pharmacies/{pharmacy}/licence', [Admin\PartnerPharmacyController::class, 'licence'])->middleware('can:pharmacies.view')->name('pharmacies.licence');
    Route::patch('/pharmacies/{pharmacy}/review', [Admin\PartnerPharmacyController::class, 'review'])->middleware('can:pharmacies.manage')->name('pharmacies.review');

    // One-time prescriptions
    Route::get('/prescriptions', [Admin\PrescriptionController::class, 'index'])->middleware('can:appointments.clinical_notes')->name('prescriptions.index');
    Route::post('/prescriptions/{prescription}/cancel', [Admin\PrescriptionController::class, 'cancel'])->middleware('can:appointments.clinical_notes')->name('prescriptions.cancel');
    Route::post('/appointments/{appointment}/check-in', [Admin\TriageController::class, 'checkIn'])->middleware('can:appointments.view')->name('appointments.checkin');

    // Triage queue and clerking (read-only for staff)
    Route::middleware('can:appointments.triage')->group(function () {
        Route::get('/triage', [Admin\TriageController::class, 'index'])->name('triage.index');
        Route::get('/appointments/{appointment}/triage', [Admin\TriageController::class, 'create'])->name('triage.create');
        Route::post('/appointments/{appointment}/triage', [Admin\TriageController::class, 'store'])->name('triage.store');
    });
    Route::get('/appointments/{appointment}/clerking', [Admin\TriageController::class, 'record'])->middleware('can:appointments.clinical_notes')->name('appointments.clerking');
    Route::get('/appointments/{appointment}/plan', [Admin\TriageController::class, 'plan'])->middleware('can:appointments.clinical_notes')->name('appointments.plan');
    Route::post('/appointments/{appointment}/plan/send', [Admin\TriageController::class, 'sendPlan'])->middleware(['can:appointments.clinical_notes', 'throttle:10,1'])->name('appointments.plan.send');

    // Clinic schedule: days, sessions, limits, overbooking, closed dates
    Route::middleware('can:schedule.manage')->prefix('schedule')->name('schedule.')->group(function () {
        Route::get('/', [Admin\ScheduleController::class, 'index'])->name('index');
        Route::put('/rules', [Admin\ScheduleController::class, 'updateRules'])->name('rules');
        Route::post('/sessions', [Admin\ScheduleController::class, 'storeSession'])->name('sessions.store');
        Route::put('/sessions/{session}', [Admin\ScheduleController::class, 'updateSession'])->name('sessions.update');
        Route::delete('/sessions/{session}', [Admin\ScheduleController::class, 'destroySession'])->name('sessions.destroy');
        Route::post('/closures', [Admin\ScheduleController::class, 'storeClosure'])->name('closures.store');
        Route::delete('/closures/{closure}', [Admin\ScheduleController::class, 'destroyClosure'])->name('closures.destroy');
    });

    // Clinician workload report
    Route::get('/workload', [Admin\WorkloadController::class, 'index'])->middleware('can:doctors.view')->name('workload.index');

    // Payments
    Route::get('/payments', [Admin\PaymentController::class, 'index'])->middleware('can:payments.view')->name('payments.index');
    Route::middleware('can:payments.manage')->group(function () {
        Route::post('/appointments/{appointment}/payments/record', [Admin\PaymentController::class, 'recordCash'])->name('payments.record');
        Route::post('/appointments/{appointment}/payments/mpesa', [Admin\PaymentController::class, 'requestMpesa'])->middleware('throttle:6,1')->name('payments.mpesa');
        Route::post('/appointments/{appointment}/payments/adjust', [Admin\PaymentController::class, 'adjust'])->name('payments.adjust');
        Route::post('/appointments/{appointment}/payments/link', [Admin\PaymentController::class, 'link'])->name('payments.link');
        Route::post('/payments/{payment}/check', [Admin\PaymentController::class, 'check'])->middleware('throttle:10,1')->name('payments.check');
    });

    // Services
    Route::resource('services', Admin\ServiceController::class)->except('show')->middleware('can:services.manage');

    // Doctors
    Route::get('/doctors', [Admin\DoctorController::class, 'index'])->middleware('can:doctors.view')->name('doctors.index');
    Route::middleware('can:doctors.manage')->group(function () {
        Route::get('/doctors/create', [Admin\DoctorController::class, 'create'])->name('doctors.create');
        Route::post('/doctors', [Admin\DoctorController::class, 'store'])->name('doctors.store');
        Route::get('/doctors/{doctor}/edit', [Admin\DoctorController::class, 'edit'])->name('doctors.edit');
        Route::put('/doctors/{doctor}', [Admin\DoctorController::class, 'update'])->name('doctors.update');
        Route::delete('/doctors/{doctor}', [Admin\DoctorController::class, 'destroy'])->name('doctors.destroy');
    });
    Route::patch('/doctors/{doctor}/status', [Admin\DoctorController::class, 'updateStatus'])->middleware('can:doctors.approve')->name('doctors.status');

    // Patients
    // Our clinics – verify suggested facilities, add our own branches
    Route::get('/facilities', [Admin\FacilityController::class, 'index'])->middleware('can:facilities.view')->name('facilities.index');
    Route::middleware('can:facilities.manage')->group(function () {
        Route::get('/facilities/create', [Admin\FacilityController::class, 'create'])->name('facilities.create');
        Route::post('/facilities', [Admin\FacilityController::class, 'store'])->name('facilities.store');
        Route::get('/facilities/{facility}/edit', [Admin\FacilityController::class, 'edit'])->name('facilities.edit');
        Route::put('/facilities/{facility}', [Admin\FacilityController::class, 'update'])->name('facilities.update');
        Route::patch('/facilities/{facility}/review', [Admin\FacilityController::class, 'review'])->name('facilities.review');
        Route::delete('/facilities/{facility}', [Admin\FacilityController::class, 'destroy'])->name('facilities.destroy');
    });

    Route::get('/audit', [Admin\AuditTrailController::class, 'index'])->middleware('can:audit.view')->name('audit.index');
    Route::get('/audit/export', [Admin\AuditTrailController::class, 'export'])->middleware('can:audit.view')->name('audit.export');

    Route::get('/patients', [Admin\PatientController::class, 'index'])->middleware('can:patients.view')->name('patients.index');
    Route::get('/patients/{patient}', [Admin\PatientController::class, 'show'])->middleware('can:patients.view')->name('patients.show');
    Route::patch('/patients/{patient}/status', [Admin\PatientController::class, 'updateStatus'])->middleware('can:patients.manage')->name('patients.status');

    // Messages
    Route::get('/messages', [Admin\MessageController::class, 'index'])->middleware('can:messages.view')->name('messages.index');
    Route::get('/messages/{message}', [Admin\MessageController::class, 'show'])->middleware('can:messages.view')->name('messages.show');
    Route::delete('/messages/{message}', [Admin\MessageController::class, 'destroy'])->middleware('can:messages.delete')->name('messages.destroy');

    // Settings (each tab checks its own permission in the controller)
    Route::middleware('can:settings.messaging')->group(function () {
        Route::get('/settings/notification-log', [Admin\SettingController::class, 'logs'])->name('settings.logs');
        Route::post('/settings/test-email', [Admin\SettingController::class, 'testEmail'])->middleware('throttle:6,1')->name('settings.test-email');
        Route::post('/settings/test-sms', [Admin\SettingController::class, 'testSms'])->middleware('throttle:6,1')->name('settings.test-sms');
        Route::post('/settings/test-zoom', [Admin\SettingController::class, 'testZoom'])->middleware('throttle:6,1')->name('settings.test-zoom');
    });
    Route::post('/settings/test-ai', [Admin\SettingController::class, 'testAi'])->middleware(['can:settings.manage', 'throttle:6,1'])->name('settings.test-ai');
    Route::post('/settings/test-pesapal', [Admin\SettingController::class, 'testPesapal'])->middleware(['can:settings.payments', 'throttle:6,1'])->name('settings.test-pesapal');
    Route::post('/settings/test-mpesa', [Admin\SettingController::class, 'testMpesa'])->middleware(['can:settings.payments', 'throttle:6,1'])->name('settings.test-mpesa');
    Route::get('/settings/{tab?}', [Admin\SettingController::class, 'edit'])->whereAlpha('tab')->name('settings.edit');
    Route::put('/settings/{tab}', [Admin\SettingController::class, 'update'])->whereAlpha('tab')->name('settings.update');

    // Email activation helpers for doctor and patient accounts
    Route::post('/accounts/{user}/mark-verified', [Admin\AccountVerificationController::class, 'markVerified'])->name('accounts.mark-verified');
    Route::post('/accounts/{user}/send-activation', [Admin\AccountVerificationController::class, 'send'])->middleware('throttle:10,1')->name('accounts.send-activation');

    // Users & access
    Route::middleware('can:users.manage')->group(function () {
        Route::resource('staff', Admin\StaffController::class)->except('show')->parameters(['staff' => 'staff']);
        Route::resource('roles', Admin\RoleController::class)->except('show');
    });
});

// Read licence dates from an uploaded copy with AI (sign-up form, doctor licence page, admin doctor form).
Route::post('/licence/read', [\App\Http\Controllers\LicenseReaderController::class, 'read'])
    ->middleware('throttle:6,1')->name('license.read');

// Virtual waiting room (signed links – work for guests too)
Route::middleware('signed')->group(function () {
    Route::get('/waiting-room/{appointment}', [\App\Http\Controllers\QueueRoomController::class, 'room'])->name('queue.room');
    Route::get('/waiting-room/{appointment}/status', [\App\Http\Controllers\QueueRoomController::class, 'status'])->middleware('throttle:60,1')->name('queue.status');
    Route::post('/waiting-room/{appointment}/check-in', [\App\Http\Controllers\QueueRoomController::class, 'checkIn'])->middleware('throttle:10,1')->name('queue.checkin');

    // "Not seen after 6 hours – refer me to another consultant?"
    Route::get('/referral/{appointment}', [\App\Http\Controllers\ReferralController::class, 'show'])->name('referral.show');
    Route::post('/referral/{appointment}', [\App\Http\Controllers\ReferralController::class, 'respond'])->middleware('throttle:10,1')->name('referral.respond');

    // Patient's printable one-time prescription (link in the plan email)
    Route::get('/prescription/{code}/print', [\App\Http\Controllers\PrescriptionController::class, 'printSigned'])->name('rx.print');
});

// Pharmacist verification of one-time prescriptions (public; the code is the key)
Route::get('/rx', [\App\Http\Controllers\PrescriptionController::class, 'verify'])->middleware('throttle:30,1')->name('rx.verify');
Route::get('/rx/{code}', [\App\Http\Controllers\PrescriptionController::class, 'show'])->middleware('throttle:30,1')->name('rx.show');
Route::post('/rx/{code}/dispense', [\App\Http\Controllers\PrescriptionController::class, 'dispense'])->middleware('throttle:10,1')->name('rx.dispense');
// Send a prescription to a partner pharmacy (the patient's clinician, or clinical staff)
Route::middleware(['auth', 'role:doctor,admin,staff'])->group(function () {
    Route::get('/prescriptions/{prescription}/send', [\App\Http\Controllers\PrescriptionSendController::class, 'create'])->name('rx.send');
    Route::post('/prescriptions/{prescription}/send', [\App\Http\Controllers\PrescriptionSendController::class, 'store'])->name('rx.send.store');
    Route::post('/prescriptions/{prescription}/withdraw', [\App\Http\Controllers\PrescriptionSendController::class, 'withdraw'])->name('rx.withdraw');
});

// Partner pharmacy portal
Route::middleware(['auth', 'role:pharmacy'])->prefix('pharmacy')->name('pharmacy.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Pharmacy\PortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/prescriptions', [\App\Http\Controllers\Pharmacy\PortalController::class, 'index'])->name('prescriptions.index');
    Route::get('/prescriptions/{prescription}', [\App\Http\Controllers\Pharmacy\PortalController::class, 'show'])->name('prescriptions.show');
    Route::patch('/prescriptions/{prescription}/status', [\App\Http\Controllers\Pharmacy\PortalController::class, 'status'])->name('prescriptions.status');
    Route::post('/prescriptions/{prescription}/dispense', [\App\Http\Controllers\Pharmacy\PortalController::class, 'dispense'])->name('prescriptions.dispense');
    Route::get('/details', [\App\Http\Controllers\Pharmacy\PortalController::class, 'editProfile'])->name('details.edit');
    Route::put('/details', [\App\Http\Controllers\Pharmacy\PortalController::class, 'updateProfile'])->name('details.update');
});

// Booking form: consent to treatment confirmed with a one-time code (SMS + email)
Route::post('/consent/code', [\App\Http\Controllers\ConsentOtpController::class, 'send'])->middleware('throttle:6,10')->name('consent.otp.send');
Route::post('/consent/code/verify', [\App\Http\Controllers\ConsentOtpController::class, 'verify'])->middleware('throttle:20,10')->name('consent.otp.verify');

Route::get('/prescriptions/{prescription}/print', [\App\Http\Controllers\PrescriptionController::class, 'printAuth'])->middleware('auth')->name('rx.print.auth');
