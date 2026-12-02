<?php

namespace App\Http\Controllers;

use App\Models\User;

class TeamController extends Controller
{
    public function index()
    {
        $doctors = User::publicDoctors()->with('services:id,name,slug')->get();

        return view('team.index', compact('doctors'));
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
