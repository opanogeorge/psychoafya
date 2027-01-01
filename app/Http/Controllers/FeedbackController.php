<?php

namespace App\Http\Controllers;

use App\Models\Feedback;
use App\Services\Notifier;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Public "Suggestions & complaints" form (bottom of the home page and /feedback). */
class FeedbackController extends Controller
{
    public function create()
    {
        return view('pages.feedback');
    }

    public function store(Request $request)
    {
        // Honeypot: real visitors never fill this hidden field.
        if (filled($request->input('website'))) {
            return back()->with('feedback_sent', 'FB-000000');
        }

        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(Feedback::TYPES))],
            'about' => ['nullable', Rule::in(array_keys(Feedback::ABOUT))],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
            'anonymous' => ['nullable', 'boolean'],
            'wants_reply' => ['nullable', 'boolean'],
            'name' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
        ], [
            'message.min' => 'Please tell us a little more (at least a sentence).',
        ]);

        $anonymous = $request->boolean('anonymous');
        $wantsReply = ! $anonymous && $request->boolean('wants_reply');
        if ($wantsReply && blank($data['email'] ?? null) && blank($data['phone'] ?? null)) {
            return back()->withInput()->withErrors(['email' => 'Add an email or phone number so we can reply – or untick “I would like a reply”.'])->withFragment('feedback');
        }

        $feedback = Feedback::create([
            'type' => $data['type'],
            'about' => $data['about'] ?? null,
            'message' => $data['message'],
            'anonymous' => $anonymous,
            'wants_reply' => $wantsReply,
            'name' => $anonymous ? null : ($data['name'] ?? null),
            'email' => $anonymous ? null : ($data['email'] ?? null),
            'phone' => $anonymous ? null : ($data['phone'] ?? null),
            'user_id' => $anonymous ? null : auth()->id(),
        ]);

        rescue(fn () => Notifier::staff(
            'New '.strtolower(Feedback::TYPES[$feedback->type]).' '.$feedback->reference.($feedback->about ? ' – '.Feedback::ABOUT[$feedback->about] : ''),
            "From: {$feedback->from_label}".($feedback->wants_reply ? ' (would like a reply)' : '')."\n\n{$feedback->message}",
            actionUrl: route('admin.feedback.show', $feedback),
            sms: $feedback->type === 'complaint',
        ), null, true);

        return back()->with('feedback_sent', $feedback->reference)->withFragment('feedback');
    }
}
