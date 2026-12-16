<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class TeamController extends Controller
{
    /** Menu sub-pages: /team?type=psychiatrists | psychologists | counsellors */
    public const TYPES = [
        'psychiatrists' => ['Psychiatrists', 'psychiatr', 'Medical doctors who specialise in mental health: assessment, diagnosis, medication and treatment.'],
        'psychologists' => ['Psychologists', 'psycholog', 'Clinical psychologists offering psychological assessment and talking therapies such as CBT.'],
        'counsellors' => ['Counsellors', 'counsel', 'Trained counsellors offering supportive one-to-one and family counselling.'],
    ];

    public static function typeOf(User $doctor): ?string
    {
        $text = strtolower(($doctor->doctorProfile?->specialty ?? '').' '.($doctor->doctorProfile?->title ?? ''));
        foreach (self::TYPES as $key => [, $needle]) {
            if (str_contains($text, $needle)) {
                return $key;
            }
        }

        return null;
    }

    public function index(Request $request)
    {
        $type = array_key_exists((string) $request->query('type'), self::TYPES) ? $request->query('type') : null;
        $doctors = User::publicDoctors()->with('services:id,name,slug')->get();
        if ($type) {
            $doctors = $doctors->filter(fn ($d) => self::typeOf($d) === $type)->values();
        }

        return view('team.index', ['doctors' => $doctors, 'type' => $type, 'types' => self::TYPES]);
    }

    public function show(User $doctor)
    {
        $doctor->load('doctorProfile', 'services');

        abort_unless(
            $doctor->isDoctor() && $doctor->isActive() && $doctor->doctorProfile?->is_public,
            404
        );

        return view('team.show', compact('doctor'));
    }
}
