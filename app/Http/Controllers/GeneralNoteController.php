<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\GeneralNote;
use App\Models\GeneralNoteRecipient;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GeneralNoteController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        if ($user->hasRole(User::ROLE_ADMIN)) {
            $notes = GeneralNote::with(['sender', 'recipients.user'])
                ->latest()
                ->paginate(15);

            $commerciales = User::where('role', User::ROLE_COMMERCIALE)
                ->where('status', User::STATUS_ACTIVE)
                ->orderBy('name')
                ->get();

            return view('notes.index', compact('notes', 'commerciales'));
        }

        $receivedNotes = GeneralNoteRecipient::with(['note.sender'])
            ->where('user_id', $user->id)
            ->latest()
            ->paginate(15);

        return view('notes.index', compact('receivedNotes'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
            'target' => ['required', 'string'], // 'all' or user ID
        ], [
            'title.required' => 'Le titre est requis.',
            'body.required' => 'Le contenu de la note est requis.',
        ]);

        $isAll = $validated['target'] === 'all';
        $recipients = $isAll
            ? User::where('role', User::ROLE_COMMERCIALE)->where('status', User::STATUS_ACTIVE)->get()
            : User::where('id', $validated['target'])->where('role', User::ROLE_COMMERCIALE)->get();

        if ($recipients->isEmpty()) {
            return back()->withErrors(['target' => 'Aucun commercial destinataire trouvé.']);
        }

        $note = GeneralNote::create([
            'sender_id' => $request->user()->id,
            'title' => $validated['title'],
            'body' => $validated['body'],
            'target_type' => $isAll ? 'all' : 'single',
        ]);

        foreach ($recipients as $recipient) {
            $note->recipients()->create(['user_id' => $recipient->id]);

            AppNotification::create([
                'user_id' => $recipient->id,
                'message' => "Note générale : {$note->title}",
                'link' => route('notes.index'),
            ]);
        }

        return redirect()->route('notes.index')
            ->with('success', 'Note générale envoyée.');
    }

    public function markRead(Request $request, GeneralNote $note): RedirectResponse
    {
        $recipient = GeneralNoteRecipient::where('general_note_id', $note->id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        if (! $recipient->read_at) {
            $recipient->update(['read_at' => now()]);
        }

        AppNotification::where('user_id', $request->user()->id)
            ->where('link', route('notes.index'))
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return redirect()->route('notes.index')
            ->with('success', 'Note marquée comme lue.');
    }
}
