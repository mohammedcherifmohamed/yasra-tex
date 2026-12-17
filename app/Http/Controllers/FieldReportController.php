<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Client;
use App\Models\FieldReport;
use App\Models\ReportMeeting;
use App\Models\ReportMeetingAttachment;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class FieldReportController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $query = FieldReport::query()
            ->with(['client', 'employee', 'meetings.client'])
            ->withCount('meetings');

        if (! $user->hasRole(User::ROLE_ADMIN)) {
            $query->where('employee_id', $user->id);
        } elseif ($employeeId = $request->input('employee_id')) {
            $query->where('employee_id', $employeeId);
        }

        if ($clientId = $request->input('client_id')) {
            $query->where(function ($cq) use ($clientId) {
                $cq->where('client_id', $clientId)
                    ->orWhereHas('meetings', fn ($mq) => $mq->where('client_id', $clientId));
            });
        }

        if ($month = $request->input('month')) {
            try {
                $parsed = \Carbon\Carbon::createFromFormat('Y-m', $month);
                $query->whereYear('report_date', $parsed->year)
                    ->whereMonth('report_date', $parsed->month);
            } catch (\Throwable) {
            }
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($search = trim((string) $request->input('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('number', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhereHas('meetings.client', fn ($cq) => $cq->where('name', 'like', "%{$search}%"));
            });
        }

        $reports = $query->orderByDesc('report_date')->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $statuses = FieldReport::STATUSES;
        $employees = User::where('role', User::ROLE_COMMERCIALE)->orderBy('name')->get();
        $clients = Client::where('status', '!=', Client::STATUS_INACTIF)
            ->when(! $user->hasRole(User::ROLE_ADMIN), fn ($q) => $q->where('assigned_agent_id', $user->id))
            ->orderBy('name')
            ->get();

        return view('reports.index', compact('reports', 'statuses', 'employees', 'clients'));
    }

    public function calendar(Request $request): View
    {
        $user = $request->user();
        $monthParam = $request->input('month', now()->format('Y-m'));

        try {
            $currentMonth = \Carbon\Carbon::createFromFormat('Y-m', $monthParam)->startOfMonth();
        } catch (\Throwable) {
            $currentMonth = now()->startOfMonth();
        }

        $prevMonth = $currentMonth->copy()->subMonth()->format('Y-m');
        $nextMonth = $currentMonth->copy()->addMonth()->format('Y-m');

        $startOfCalendar = $currentMonth->copy()->startOfWeek(\Carbon\Carbon::MONDAY);
        $endOfCalendar = $currentMonth->copy()->endOfMonth()->endOfWeek(\Carbon\Carbon::SUNDAY);

        $meetings = ReportMeeting::with(['client', 'report.employee'])
            ->whereBetween('meeting_at', [$startOfCalendar->copy()->startOfDay(), $endOfCalendar->copy()->endOfDay()])
            ->when(! $user->hasRole(User::ROLE_ADMIN), fn ($q) => $q->whereHas('report', fn ($rq) => $rq->where('employee_id', $user->id)))
            ->orderBy('meeting_at')
            ->get();

        $meetingsByDate = $meetings->groupBy(fn ($m) => $m->meeting_at->format('Y-m-d'));

        return view('reports.calendar', compact(
            'currentMonth',
            'prevMonth',
            'nextMonth',
            'startOfCalendar',
            'endOfCalendar',
            'meetingsByDate'
        ));
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $clients = Client::where('status', '!=', Client::STATUS_INACTIF)
            ->when(! $user->hasRole(User::ROLE_ADMIN), fn ($q) => $q->where('assigned_agent_id', $user->id))
            ->orderBy('name')
            ->get();
        $calendarMeetings = ReportMeeting::with(['client', 'report'])
            ->whereHas('report', fn ($q) => $q->where('employee_id', $user->id))
            ->orderBy('meeting_at')
            ->get();

        return view('reports.create', compact('clients', 'calendarMeetings'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'report_date' => ['required', 'date'],
            'title' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'action' => ['required', 'in:draft,submit'],
            'meetings' => ['nullable', 'array'],
            'meetings.*.meeting_at' => ['required', 'date'],
            'meetings.*.details' => ['nullable', 'string'],
            'meetings.*.notes' => ['nullable', 'string'],
            'meetings.*.total_income' => ['nullable', 'numeric', 'min:0'],
            'meetings.*.proformas.*' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'meetings.*.factures.*' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'client_id.required' => 'Veuillez sélectionner un client.',
            'report_date.required' => 'La date du rapport est requise.',
        ]);

        $status = $validated['action'] === 'submit'
            ? FieldReport::STATUS_A_VALIDER
            : FieldReport::STATUS_BROUILLON;

        $report = FieldReport::create([
            'number' => FieldReport::generateNumber(),
            'employee_id' => $user->id,
            'client_id' => $validated['client_id'],
            'report_date' => $validated['report_date'],
            'title' => $validated['title'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'status' => $status,
        ]);

        $this->syncMeetings($request, $report);

        if ($status === FieldReport::STATUS_A_VALIDER) {
            $this->notifyCommerciales("Nouveau rapport {$report->number} soumis par {$user->name}.", route('reports.show', $report));
        }

        return redirect()->route('reports.show', $report)
            ->with('success', $status === FieldReport::STATUS_A_VALIDER ? "Rapport {$report->number} soumis." : "Brouillon {$report->number} enregistré.");
    }

    public function show(Request $request, FieldReport $report): View
    {
        $user = $request->user();

        if (! $user->hasRole(User::ROLE_ADMIN) && $report->employee_id !== $user->id) {
            abort(403, 'Accès refusé.');
        }

        $report->load(['client', 'employee', 'validator', 'meetings.client', 'meetings.attachments']);
        $clients = Client::where('status', '!=', Client::STATUS_INACTIF)
            ->when(! $user->hasRole(User::ROLE_ADMIN), fn ($q) => $q->where('assigned_agent_id', $user->id))
            ->orderBy('name')
            ->get();

        return view('reports.show', compact('report', 'clients'));
    }

    public function addMeeting(Request $request, FieldReport $report): RedirectResponse
    {
        $user = $request->user();
        if (! $user->hasRole(User::ROLE_ADMIN) && $report->employee_id !== $user->id) {
            abort(403, 'Accès refusé.');
        }
        if ($report->isValidated()) {
            return back()->withErrors(['status' => 'Ce rapport est validé et verrouillé.']);
        }

        $validated = $request->validate([
            'meeting_at' => ['required', 'date'],
            'details' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'total_income' => ['nullable', 'numeric', 'min:0'],
            'proformas.*' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'factures.*' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'meeting_at.required' => 'La date du rendez-vous est requise.',
        ]);

        $meeting = $report->meetings()->create([
            'client_id' => $report->client_id,
            'meeting_at' => $validated['meeting_at'],
            'details' => $validated['details'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'total_income' => $validated['total_income'] ?? 0,
        ]);

        foreach (['proformas' => ReportMeetingAttachment::TYPE_PROFORMA, 'factures' => ReportMeetingAttachment::TYPE_FACTURE] as $field => $type) {
            foreach ($request->file($field, []) as $file) {
                if (! $file) {
                    continue;
                }
                $path = $file->store("report-meetings/{$meeting->id}/{$type}", 'public');
                $meeting->attachments()->create([
                    'type' => $type,
                    'file_path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getClientMimeType(),
                    'file_size' => $file->getSize(),
                ]);
            }
        }

        return redirect()->route('reports.show', $report)
            ->with('success', 'Rendez-vous ajouté au rapport.');
    }

    public function edit(Request $request, FieldReport $report): View
    {
        if (! $report->canBeEditedBy($request->user())) {
            abort(403, 'Ce rapport ne peut plus être modifié.');
        }

        $report->load(['meetings.client', 'meetings.attachments']);
        $clients = Client::where('status', '!=', Client::STATUS_INACTIF)->orderBy('name')->get();
        $calendarMeetings = ReportMeeting::with(['client', 'report'])
            ->whereHas('report', fn ($q) => $q->where('employee_id', $request->user()->id))
            ->orderBy('meeting_at')
            ->get();

        return view('reports.edit', compact('report', 'clients', 'calendarMeetings'));
    }

    public function update(Request $request, FieldReport $report): RedirectResponse
    {
        $user = $request->user();

        if (! $report->canBeEditedBy($user)) {
            abort(403, 'Ce rapport ne peut plus être modifié.');
        }

        $validated = $request->validate([
            'report_date' => ['required', 'date'],
            'title' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'action' => ['required', 'in:draft,submit'],
            'meetings' => ['nullable', 'array'],
            'meetings.*.client_id' => ['required', 'exists:clients,id'],
            'meetings.*.meeting_at' => ['required', 'date'],
            'meetings.*.details' => ['nullable', 'string'],
            'meetings.*.notes' => ['nullable', 'string'],
            'meetings.*.total_income' => ['nullable', 'numeric', 'min:0'],
            'meetings.*.proformas.*' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'meetings.*.factures.*' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $status = $validated['action'] === 'submit'
            ? FieldReport::STATUS_A_VALIDER
            : FieldReport::STATUS_BROUILLON;

        $report->update([
            'report_date' => $validated['report_date'],
            'title' => $validated['title'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'status' => $status,
        ]);

        if ($request->has('meetings')) {
            $this->syncMeetings($request, $report, false);
        }

        if ($status === FieldReport::STATUS_A_VALIDER) {
            $this->notifyCommerciales("Rapport {$report->number} soumis par {$user->name}.", route('reports.show', $report));
        }

        return redirect()->route('reports.show', $report)
            ->with('success', $status === FieldReport::STATUS_A_VALIDER ? 'Rapport soumis pour validation.' : 'Brouillon mis à jour.');
    }

    public function validateReport(Request $request, FieldReport $report): RedirectResponse
    {
        if ($report->isValidated()) {
            return back()->withErrors(['status' => 'Ce rapport est déjà validé et verrouillé.']);
        }

        $validated = $request->validate([
            'commercial_comment' => ['nullable', 'string'],
        ]);

        $report->update([
            'status' => FieldReport::STATUS_VALIDE,
            'commercial_comment' => $validated['commercial_comment'] ?? $report->commercial_comment,
            'validated_by' => $request->user()->id,
            'validated_at' => now(),
        ]);

        return redirect()->route('reports.show', $report)
            ->with('success', 'Rapport validé et verrouillé.');
    }

    public function requestCorrection(Request $request, FieldReport $report): RedirectResponse
    {
        if ($report->isValidated()) {
            return back()->withErrors(['status' => 'Ce rapport est déjà validé et verrouillé.']);
        }

        $validated = $request->validate([
            'correction_reason' => ['required', 'string'],
            'commercial_comment' => ['nullable', 'string'],
        ], [
            'correction_reason.required' => 'Veuillez indiquer la raison de la demande de correction.',
        ]);

        $report->update([
            'status' => FieldReport::STATUS_A_CORRIGER,
            'correction_reason' => $validated['correction_reason'],
            'commercial_comment' => $validated['commercial_comment'] ?? $report->commercial_comment,
        ]);

        AppNotification::create([
            'user_id' => $report->employee_id,
            'message' => "Correction demandée sur le rapport {$report->number}.",
            'link' => route('reports.show', $report),
        ]);

        return redirect()->route('reports.show', $report)
            ->with('success', 'Demande de correction envoyée.');
    }

    public function pdfPreview(FieldReport $report): View
    {
        $report->load(['client', 'employee', 'validator', 'meetings.client', 'meetings.attachments']);

        return view('reports.pdf-preview', compact('report'));
    }

    public function exportPdf(Request $request, FieldReport $report): Response
    {
        $user = $request->user();
        if (! $user->hasRole(User::ROLE_ADMIN) && $report->employee_id !== $user->id) {
            abort(403, 'Accès refusé.');
        }

        $report->load(['client', 'employee', 'validator', 'meetings.client', 'meetings.attachments']);

        $excludedMeetings = array_map('intval', (array) $request->input('exclude_meetings', []));
        $excludedDetails = array_map('intval', (array) $request->input('exclude_details', []));
        $hideNotes = $request->boolean('hide_notes');
        $hideProformas = $request->boolean('hide_proformas');
        $hideFactures = $request->boolean('hide_factures');
        $hideIncome = $request->boolean('hide_income');

        $pdf = Pdf::loadView('reports.pdf', compact(
            'report',
            'excludedMeetings',
            'excludedDetails',
            'hideNotes',
            'hideProformas',
            'hideFactures',
            'hideIncome'
        ));

        return $pdf->download("rapport-{$report->number}.pdf");
    }

    private function syncMeetings(Request $request, FieldReport $report, bool $replace = true): void
    {
        $meetingsData = $request->input('meetings', []);
        if ($replace) {
            $report->meetings()->delete();
        }

        foreach ($meetingsData as $index => $mData) {
            if (empty($mData['meeting_at'])) {
                continue;
            }

            $meeting = $report->meetings()->create([
                'client_id' => $report->client_id,
                'meeting_at' => $mData['meeting_at'],
                'details' => $mData['details'] ?? null,
                'notes' => $mData['notes'] ?? null,
                'total_income' => $mData['total_income'] ?? 0,
            ]);

            foreach (['proformas' => ReportMeetingAttachment::TYPE_PROFORMA, 'factures' => ReportMeetingAttachment::TYPE_FACTURE] as $field => $type) {
                $files = $request->file("meetings.{$index}.{$field}", []);
                foreach ($files as $file) {
                    if (! $file) {
                        continue;
                    }
                    $path = $file->store("report-meetings/{$meeting->id}/{$type}", 'public');
                    $meeting->attachments()->create([
                        'type' => $type,
                        'file_path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getClientMimeType(),
                        'file_size' => $file->getSize(),
                    ]);
                }
            }
        }
    }

    private function notifyCommerciales(string $message, string $link): void
    {
        $recipients = User::whereIn('role', [User::ROLE_ADMIN, User::ROLE_COMMERCIALE])
            ->where('status', User::STATUS_ACTIVE)
            ->pluck('id');

        foreach ($recipients as $userId) {
            AppNotification::create([
                'user_id' => $userId,
                'message' => $message,
                'link' => $link,
            ]);
        }
    }
}
