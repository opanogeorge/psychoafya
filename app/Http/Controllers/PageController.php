<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Models\Service;
use App\Models\User;
use App\Services\Notifier;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function home()
    {
        $services = Service::active()->ordered()->get();
        $doctors = User::publicDoctors()->limit(4)->get();

        return view('pages.home', compact('services', 'doctors'));
    }

    public function telepsychiatry()
    {
        abort_unless(config('psychoafia.telepsychiatry.show_page'), 404);

        $services = Service::active()->ordered()->where('offers_telehealth', true)->get();
        $doctors = User::publicDoctors()->get()->filter(fn ($d) => $d->doctorProfile?->offers_telehealth)->values();

        return view('pages.telepsychiatry', compact('services', 'doctors'));
    }

    public function about()
    {
        $doctors = User::publicDoctors()->get();

        return view('pages.about', compact('doctors'));
    }

    public function contact()
    {
        return view('pages.contact');
    }

    public function sendMessage(Request $request)
    {
        // Honeypot: real visitors never fill this hidden field.
        if (filled($request->input('website'))) {
            return back()->with('status', 'Thank you – your message has been sent.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => ['nullable', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:3000'],
        ]);

        $message = ContactMessage::create($data);

        Notifier::staff(
            'Website message: '.($message->subject ?: 'General enquiry'),
            "From: {$message->name} ({$message->email}".($message->phone ? ", {$message->phone}" : '').")\n\n{$message->message}",
            actionUrl: route('admin.messages.show', $message),
        );

        return back()->with('status', 'Thank you – your message has been sent. We will get back to you within one working day.');
    }
}
