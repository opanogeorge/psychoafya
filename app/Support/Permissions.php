<?php

namespace App\Support;

/**
 * Every permission a staff role can be given, grouped for the Roles & permissions screen.
 * Super administrators always have all of them.
 */
class Permissions
{
    public static function groups(): array
    {
        return [
            'Dashboard' => [
                'dashboard.view' => ['View dashboard', 'Statistics and the lists of pending and upcoming appointments.'],
            ],
            'Appointments' => [
                'appointments.view' => ['View appointments', 'See booking requests and patient contact details.'],
                'appointments.manage' => ['Manage appointments', 'Confirm, reschedule, assign a clinician and cancel.'],
                'appointments.triage' => ['Triage patients', 'Record vital signs and the urgency category, and use the triage queue.'],
                'appointments.clinical_notes' => ['See clinical notes', 'Read clinicians’ notes and clerking records (read-only). Give this only to clinical staff.'],
                'forms.manage' => ['Manage clerking forms', 'Create, edit, duplicate, hide and delete custom clerking forms.'],
                'appointments.delete' => ['Delete appointments', 'Permanently remove requests (e.g. spam).'],
            ],
            'Clinic schedule' => [
                'schedule.manage' => ['Manage clinic schedule', 'Clinic days, sessions, booking limits, overbooking and closed dates.'],
            ],
            'Doctors' => [
                'doctors.view' => ['View doctors', 'See the list of clinicians and their details.'],
                'doctors.manage' => ['Add & edit doctors', 'Create clinician accounts and edit profiles.'],
                'doctors.approve' => ['Approve & suspend doctors', 'Activate new sign-ups or block access.'],
            ],
            'Patients' => [
                'patients.view' => ['View patients', 'Patient accounts, profiles and appointment history.'],
                'patients.manage' => ['Suspend patients', 'Suspend or re-activate patient accounts.'],
            ],
            'Messages' => [
                'messages.view' => ['Read messages', 'Contact-form messages from the website.'],
                'messages.delete' => ['Delete messages', null],
            ],
            'Payments' => [
                'payments.view' => ['View payments', 'See payment status, M-Pesa receipts and the payments list.'],
                'payments.manage' => ['Record & waive payments', 'Record cash received, re-send M-Pesa requests and waive charges.'],
            ],
            'Suggestions & complaints' => [
                'feedback.view' => ['Read suggestions & complaints', 'Feedback sent from the website, including contact details when given.'],
                'feedback.manage' => ['Handle suggestions & complaints', 'Change the status, add notes and send replies.'],
            ],
            'Donations' => [
                'donations.view' => ['View donations', 'See gifts to the care fund, donors’ contact details and messages of hope.'],
                'donations.manage' => ['Record donations', 'Record gifts received in cash or by bank, and export the list.'],
            ],
            'Medicine inventory' => [
                'inventory.view' => ['View inventory', 'See medicines, stock levels, batches and the stock log.'],
                'inventory.manage' => ['Manage medicines & receive stock', 'Add/edit medicines, enter opening stock and record deliveries.'],
                'inventory.adjust' => ['Adjust stock', 'Stock-count corrections, expired/damaged removals, returns and reversing a dispense.'],
            ],
            'Our clinics (facilities)' => [
                'facilities.view' => ['View clinics & facilities', 'See facilities listed under Our clinics and suggestions waiting for verification.'],
                'facilities.manage' => ['Verify & edit facilities', 'Verify or reject suggested facilities, edit them and add the clinic’s own branches.'],
            ],
            'Partner pharmacies' => [
                'pharmacies.view' => ['View partner pharmacies', 'See pharmacies that applied or joined, and where prescriptions were sent.'],
                'pharmacies.manage' => ['Approve & suspend pharmacies', 'Approve applications, reject, suspend and re-activate partner pharmacies.'],
            ],
            'Self-screening' => [
                'screenings.view' => ['View shared screenings', 'See self-screening results patients chose to share. Give this only to clinical staff.'],
            ],
            'Website' => [
                'services.manage' => ['Manage services', 'Add, edit and hide services, fees and images.'],
                'content.manage' => ['Edit website content', 'Home and About text, announcement bar, contact details and crisis lines.'],
            ],
            'Settings' => [
                'settings.manage' => ['General & booking settings', 'Clinic name, logo, time zone, booking and sign-up switches.'],
                'settings.payments' => ['Payment & M-Pesa settings', 'Daraja credentials, payment methods and the default method.'],
                'settings.messaging' => ['Email, SMS, Zoom & notifications', 'Telepsychiatry & Zoom, SMTP and SMS credentials, message templates and the notification log.'],
            ],
            'Users & access' => [
                'users.manage' => ['Manage staff & roles', 'Add staff users and change roles and permissions. Effectively full control.'],
                'audit.view' => ['View the audit trail', 'See who opened, changed, printed or sent each patient’s record, with day and time, and export it.'],
            ],
        ];
    }

    /** @return string[] */
    public static function all(): array
    {
        return collect(self::groups())->flatMap(fn ($perms) => array_keys($perms))->values()->all();
    }

    public static function label(string $permission): string
    {
        foreach (self::groups() as $perms) {
            if (isset($perms[$permission])) {
                return $perms[$permission][0];
            }
        }

        return $permission;
    }
}
