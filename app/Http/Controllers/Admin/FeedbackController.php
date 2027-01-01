<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Feedback;
use App\Services\Notifier;
use App\Services\Sms;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FeedbackController extends Controller
{
    public function index(Request $request)
    {
        $items = Feedback::with('handler')
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))
            ->when($request->input('status', 'open') === 'open', fn ($q) => $q->where('status', '!=', 'resolved'))
            ->when(in_array($request->status, array_keys(Feedback::STATUSES), true), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('q'), function ($q) use ($request) {
                $like = '%'.$request->q.'%';
                $q->where(fn ($w) => $w->where('message', 'like', $like)->orWhere('reference', 'like', $like)
                    ->orWhere('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like));
            })
            ->orderByRaw("CASE status WHEN 'new' THEN 0 WHEN 'in_progress' THEN 1 ELSE 2 END")
            ->latest()
            ->paginate(25)->withQueryString();

        $counts = [
            'new' => Feedback::where('status', 'new')->count(),
            'complaints_open' => Feedback::where('type', 'complaint')->where('status', '!=', 'resolved')->count(),
            'month' => Feedback::where('created_at', '>=', now()->startOfMonth())->count(),
        ];

        return view('admin.feedback.index', compact('items', 'counts'));
    }

    public function show(Feedback $feedback)
    {
        return view('admin.feedback.show', ['feedback' => $feedback->load('handler')]);
    }

    public function update(Request $request, Feedback $feedback)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Feedback::STATUSES))],
            'internal_note' => ['nullable', 'string', 'max:3000'],
            'response' => ['nullable', 'string', 'max:2000'],
            'send_response' => ['nullable', 'boolean'],
        ]);

        $feedback->fill([
            'status' => $data['status'],
            'internal_note' => $data['internal_note'] ?? null,
            'handled_by' => $request->user()->id,
            'resolved_at' => $data['status'] === 'resolved' ? ($feedback->resolved_at ?? now()) : null,
        ]);

        $sent = [];
        if ($request->boolean('send_response') && filled($data['response'] ?? null)) {
            $feedback->response = $data['response'];
            $feedback->responded_at = now();
            $hello = $feedback->name ? "Dear {$feedback->name}," : 'Hello,';
            $what = strtolower(Feedback::TYPES[$feedback->type]);

            if ($feedback->email) {
                Notifier::email($feedback->email, "Your {$what} {$feedback->reference} – ".config('psychoafia.name'),
                    "{$hello}\n\nThank you for your {$what} (reference {$feedback->reference}).\n\n{$data['response']}", 'feedback_reply');
                $sent[] = 'email';
            }
            if ($feedback->phone && Sms::enabled()) {
                Notifier::sms($feedback->phone, config('psychoafia.name').": re your {$what} {$feedback->reference}: ".\Illuminate\Support\Str::limit($data['response'], 300), 'feedback_reply');
                $sent[] = 'SMS';
            }
        }
        $feedback->save();

        return back()->with('status', 'Saved.'.($sent ? ' Reply sent by '.implode(' and ', $sent).'.' : ''));
    }
}
