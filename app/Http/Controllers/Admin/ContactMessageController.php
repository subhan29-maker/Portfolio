<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class ContactMessageController extends Controller
{
    public function index(): View
    {
        $messages = ContactMessage::query()
            ->latest()
            ->paginate(20);

        return view('admin.messages.index', [
            'messages' => $messages,
            'unreadCount' => ContactMessage::query()->whereNull('read_at')->count(),
        ]);
    }

    public function show(ContactMessage $message): View
    {
        if (is_null($message->read_at)) {
            $attributes = ['read_at' => now()];

            if ($message->status === 'new') {
                $attributes['status'] = 'read';
            }

            $message->forceFill($attributes)->save();
        }

        return view('admin.messages.show', [
            'message' => $message,
        ]);
    }

    public function markRead(ContactMessage $message): RedirectResponse
    {
        $attributes = ['read_at' => now()];

        if ($message->status === 'new') {
            $attributes['status'] = 'read';
        }

        $message->forceFill($attributes)->save();

        return back()->with('status', 'Message marked as read.');
    }

    public function markUnread(ContactMessage $message): RedirectResponse
    {
        $message->forceFill([
            'read_at' => null,
            'status' => 'new',
        ])->save();

        return back()->with('status', 'Message marked as unread.');
    }

    public function updateStatus(Request $request, ContactMessage $message): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:new,read,replied,archived,pending'],
        ]);

        // Keep the workflow badge and the unread counter in agreement.
        $message->forceFill([
            'status' => $data['status'],
            'read_at' => $data['status'] === 'new' ? null : ($message->read_at ?? now()),
        ])->save();

        return back()->with('status', 'Status updated.');
    }

    public function reply(Request $request, ContactMessage $message): RedirectResponse
    {
        $data = $request->validate([
            'reply' => ['required', 'string', 'max:10000'],
        ]);

        // Log/array mailer email deliver nahi karta.
        if (in_array(config('mail.default'), ['log', 'array'], true)) {
            return back()->withInput()->withErrors([
                'reply' => 'Email sending is not configured. Please configure SMTP first.',
            ]);
        }

        try {
            Mail::raw($data['reply'], function ($mail) use ($message) {
                $mail->to($message->email)
                    ->subject('Re: '.$message->subject);
            });
        } catch (\Throwable $exception) {
            report($exception);

            return back()->withInput()->withErrors([
                'reply' => 'Email could not be sent. Please check your SMTP configuration.',
            ]);
        }

        $message->forceFill([
            'read_at' => $message->read_at ?? now(),
            'status' => 'replied',
        ])->save();

        return back()->with('status', 'Reply email sent successfully.');
    }

    public function destroy(ContactMessage $message): RedirectResponse
    {
        $message->delete();

        return redirect()->route('admin.messages.index')->with('status', 'Message deleted.');
    }
}
