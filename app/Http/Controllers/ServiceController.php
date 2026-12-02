<?php

namespace App\Http\Controllers;

use App\Models\Service;

class ServiceController extends Controller
{
    public function index()
    {
        $services = Service::active()->ordered()->get();

        return view('services.index', compact('services'));
    }

    public function show(Service $service)
    {
        abort_unless($service->is_active, 404);

        $others = Service::active()->ordered()
            ->whereKeyNot($service->id)
            ->limit(3)
            ->get();

        $doctors = $service->doctors()
            ->where('status', 'active')
            ->whereHas('doctorProfile', fn ($q) => $q->where('is_public', true))
            ->with('doctorProfile')
            ->get();

        return view('services.show', compact('service', 'others', 'doctors'));
    }
}
