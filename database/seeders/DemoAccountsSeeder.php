<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Test accounts for local development (only runs when APP_ENV=local).
 *   Doctor:  doctor@psychoafia.test  / Doctor@2026
 *   Patient: patient@psychoafia.test / Patient@2026
 */
class DemoAccountsSeeder extends Seeder
{
    public function run(): void
    {
        $doctor = User::firstOrNew(['email' => 'doctor@psychoafia.test']);
        $doctor->forceFill([
            'name' => 'Jane Achieng',
            'phone' => '0712 000 001',
            'password' => Hash::make('Doctor@2026'),
            'role' => 'doctor',
            'status' => 'active',
            'email_verified_at' => now(),
        ])->save();

        $doctor->doctorProfile()->updateOrCreate([], [
            'title' => 'Dr.',
            'specialty' => 'Consultant Psychiatrist',
            'qualifications' => 'MBChB, MMed (Psychiatry)',
            'registration_number' => 'DEMO-0001',
            'years_experience' => 9,
            'languages' => 'English, Kiswahili',
            'bio' => 'Demo profile. Replace with a real clinician before going live.',
            'is_public' => true,
            'offers_telehealth' => true,
        ]);
        $doctor->services()->sync(Service::pluck('id'));

        $patient = User::firstOrNew(['email' => 'patient@psychoafia.test']);
        $patient->forceFill([
            'name' => 'Test Patient',
            'phone' => '0712 000 002',
            'password' => Hash::make('Patient@2026'),
            'role' => 'patient',
            'status' => 'active',
            'email_verified_at' => now(),
        ])->save();
        $patient->patientProfile()->updateOrCreate([], ['gender' => 'Prefer not to say']);

        $this->command?->info('Demo accounts: doctor@psychoafia.test / Doctor@2026, patient@psychoafia.test / Patient@2026');
    }
}
