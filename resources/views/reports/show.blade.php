@extends('layouts.yasratex')

@section('title', 'YASRA TEX – ' . $report->number)
@section('page-title', 'Rapport ' . $report->number)

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
  <div class="text-sm text-mu">
    Statut : <span class="font-semibold text-ink">{{ $report->status }}</span>
    @if ($report->isValidated())
      • Validé par <b>{{ $report->validator?->name }}</b> le {{ $report->validated_at?->format('d/m/Y H:i') }}
    @endif
  </div>
  <div class="flex items-center gap-2">
    @if ($report->canBeEditedBy(auth()->user()))
      <a href="{{ route('reports.edit', $report) }}" class="btn btn-p">Modifier</a>
    @endif
    @role('Admin')
      <a href="{{ route('reports.pdf.preview', $report) }}" class="btn">
        <i data-lucide="file-down" class="w-4 h-4"></i>
        <span>Exporter PDF</span>
      </a>
    @else
      <a href="{{ route('reports.pdf', $report) }}" class="btn">
        <i data-lucide="file-down" class="w-4 h-4"></i>
        <span>Exporter PDF</span>
      </a>
    @endrole
    <a href="{{ route('reports.index') }}" class="btn">Retour</a>
  </div>
</div>

@if ($report->status === 'À corriger' && $report->correction_reason)
  <div class="p-4 rounded-xl border border-ko/30 bg-ko/10 text-ko text-sm">
    <strong>Correction demandée :</strong> {{ $report->correction_reason }}
  </div>
@endif

<div class="grid lg:grid-cols-3 gap-4">
  <div class="space-y-4 h-fit">
    <div class="bg-sf border border-ln rounded-xl p-5 space-y-3">
      <h2 class="font-semibold text-base">Informations générales</h2>
      <dl class="space-y-2 text-sm">
        <div class="flex justify-between gap-2"><dt class="text-mu">Employé</dt><dd class="text-right font-medium">{{ $report->employee->name }}</dd></div>
        <div class="flex justify-between gap-2"><dt class="text-mu">Date</dt><dd class="text-right">{{ $report->report_date->format('d/m/Y') }}</dd></div>
        <div class="flex justify-between gap-2"><dt class="text-mu">Total RDV</dt><dd class="text-right">{{ $report->meetings->count() }}</dd></div>
        <div class="flex justify-between gap-2"><dt class="text-mu">Revenu total</dt><dd class="text-right font-semibold text-ok">{{ number_format($report->meetings->sum('total_income'), 2, ',', ' ') }} DA</dd></div>
      </dl>
      @if ($report->notes)
        <div class="pt-3 border-t border-ln">
          <div class="text-xs font-medium text-mu uppercase mb-1">Notes générales</div>
          <p class="text-sm whitespace-pre-line">{{ $report->notes }}</p>
        </div>
      @endif
      @if ($report->commercial_comment)
        <div class="pt-3 border-t border-ln">
          <div class="text-xs font-medium text-mu uppercase mb-1">Commentaire commercial</div>
          <p class="text-sm whitespace-pre-line">{{ $report->commercial_comment }}</p>
        </div>
      @endif
    </div>

    @php $reportClient = $report->client ?? $report->meetings->first()?->client; @endphp
    @if ($reportClient)
      <div class="bg-sf border border-ln rounded-xl p-5 space-y-3">
        <div class="flex items-center justify-between gap-2">
          <h2 class="font-semibold text-base">Détails du client</h2>
          <a href="{{ route('clients.show', $reportClient) }}" class="text-xs text-ac hover:underline">Voir fiche →</a>
        </div>
        <dl class="space-y-2 text-sm">
          <div class="flex justify-between gap-2"><dt class="text-mu">Nom</dt><dd class="text-right font-medium">{{ $reportClient->name }}</dd></div>
          <div class="flex justify-between gap-2"><dt class="text-mu">Type</dt><dd class="text-right">{{ $reportClient->client_type }} @if($reportClient->stars)({{ $reportClient->stars }}★)@endif</dd></div>
          <div class="flex justify-between gap-2"><dt class="text-mu">Ville</dt><dd class="text-right">{{ $reportClient->city }}</dd></div>
          <div class="flex justify-between gap-2"><dt class="text-mu">Contact</dt><dd class="text-right">{{ $reportClient->contact_name ?? '—' }}</dd></div>
          <div class="flex justify-between gap-2"><dt class="text-mu">Téléphone</dt><dd class="text-right">{{ $reportClient->phone ?? '—' }}</dd></div>
          <div class="flex justify-between gap-2"><dt class="text-mu">Email</dt><dd class="text-right break-all">{{ $reportClient->email ?? '—' }}</dd></div>
        </dl>
      </div>
    @endif
  </div>

  <div class="lg:col-span-2 space-y-4">
    <div class="bg-sf border border-ln rounded-xl p-5 space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="font-semibold text-base">Chronologie des rendez-vous ({{ $report->meetings->count() }})</h2>
        @if (! $report->isValidated())
          @can('create reports')
            <button type="button" onclick="document.getElementById('add-rdv-modal').classList.remove('hidden')" class="btn btn-p text-xs">
              <i data-lucide="plus" class="w-3.5 h-3.5"></i>
              <span>Ajouter un rendez-vous</span>
            </button>
          @endcan
        @endif
      </div>

      @if ($report->meetings->isNotEmpty())
        <div class="relative pl-6 border-l-2 border-ac/30 space-y-4">
          @foreach ($report->meetings as $m)
            <div onclick="openMeetingModal({{ $m->id }})" class="relative p-3.5 rounded-lg border border-ln bg-bg/50 hover:border-ac cursor-pointer transition-colors">
              <span class="absolute -left-[31px] top-4 w-3 h-3 rounded-full bg-ac ring-4 ring-sf"></span>
              <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="font-semibold text-ac">Séance #{{ $loop->iteration }} <span class="text-ink font-medium">— {{ $m->client->name }}</span></div>
                <div class="text-xs text-mu">{{ $m->meeting_at->format('d/m/Y H:i') }}</div>
              </div>
              <div class="flex flex-wrap items-center justify-between gap-2 mt-1 text-xs text-mu">
                <span>{{ Str::limit($m->details ?? 'Aucun détail', 80) }}</span>
                <span class="font-semibold text-ok">{{ number_format($m->total_income, 2, ',', ' ') }} DA</span>
              </div>
            </div>
          @endforeach
        </div>
      @else
        <p class="text-xs text-mu">Aucun rendez-vous enregistré dans ce rapport.</p>
      @endif
    </div>

    @if (! $report->isValidated())
      @can('validate reports')
        <div class="grid md:grid-cols-2 gap-4">
          <div class="bg-sf border border-ln rounded-xl p-5 space-y-3">
            <h2 class="font-semibold text-base text-ok">Valider le rapport</h2>
            <form method="POST" action="{{ route('reports.validate', $report) }}" class="space-y-3">
              @csrf
              @method('PATCH')
              <div>
                <label for="val_comment" class="block text-xs font-medium text-mu mb-1">Commentaire (optionnel)</label>
                <textarea id="val_comment" name="commercial_comment" rows="2" class="inp">{{ $report->commercial_comment }}</textarea>
              </div>
              <button type="submit" class="btn btn-p w-full">Valider et verrouiller</button>
            </form>
          </div>

          <div class="bg-sf border border-ln rounded-xl p-5 space-y-3">
            <h2 class="font-semibold text-base text-ko">Demander une correction</h2>
            <form method="POST" action="{{ route('reports.correction', $report) }}" class="space-y-3">
              @csrf
              @method('PATCH')
              <div>
                <label for="correction_reason" class="block text-xs font-medium text-mu mb-1">Raison (obligatoire) *</label>
                <textarea id="correction_reason" name="correction_reason" rows="2" class="inp" required></textarea>
              </div>
              <button type="submit" class="btn w-full text-ko border-ko/50 hover:border-ko">Renvoyer à l'employé</button>
            </form>
          </div>
        </div>
      @endcan
    @endif
  </div>
</div>

<!-- Add RDV Modal -->
<div id="add-rdv-modal" class="hidden fixed inset-0 z-50 bg-ink/50 flex items-center justify-center p-4" onclick="if(event.target === this) this.classList.add('hidden')">
  <div class="bg-sf border border-ln rounded-xl max-w-lg w-full p-6 space-y-4 shadow-xl max-h-[90vh] overflow-y-auto">
    <div class="flex items-center justify-between">
      <h3 class="font-semibold text-lg text-ink">Ajouter un rendez-vous</h3>
      <button type="button" onclick="document.getElementById('add-rdv-modal').classList.add('hidden')" class="btn text-xs py-1 px-2">Fermer</button>
    </div>
    <form method="POST" action="{{ route('reports.meetings.store', $report) }}" enctype="multipart/form-data" class="space-y-3">
      @csrf
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-medium text-mu mb-1">Date & heure *</label>
          <input type="datetime-local" name="meeting_at" class="inp" value="{{ date('Y-m-d\TH:i') }}" required>
        </div>
        <div>
          <label class="block text-xs font-medium text-mu mb-1">Revenu total (DA)</label>
          <input type="number" step="0.01" min="0" name="total_income" class="inp" value="0">
        </div>
      </div>
      <div>
        <label class="block text-xs font-medium text-mu mb-1">Détails de la séance</label>
        <textarea name="details" rows="2" class="inp"></textarea>
      </div>
      <div>
        <label class="block text-xs font-medium text-mu mb-1">Notes</label>
        <input type="text" name="notes" class="inp">
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-medium text-mu mb-1">Proformas (PDF, JPG, PNG)</label>
          <input type="file" name="proformas[]" multiple accept=".pdf,.jpg,.jpeg,.png" class="text-xs text-mu">
        </div>
        <div>
          <label class="block text-xs font-medium text-mu mb-1">Factures (PDF, JPG, PNG)</label>
          <input type="file" name="factures[]" multiple accept=".pdf,.jpg,.jpeg,.png" class="text-xs text-mu">
        </div>
      </div>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" onclick="document.getElementById('add-rdv-modal').classList.add('hidden')" class="btn">Annuler</button>
        <button type="submit" class="btn btn-p">Enregistrer</button>
      </div>
    </form>
  </div>
</div>

<!-- Floating Modal for RDV Details -->
<div id="rdv-modal" class="hidden fixed inset-0 z-50 bg-ink/60 backdrop-blur-sm flex items-center justify-center p-4" onclick="if(event.target === this) closeMeetingModal()">
  <div class="bg-sf border border-ln rounded-2xl max-w-2xl w-full shadow-2xl overflow-hidden max-h-[90vh] flex flex-col">
    <div class="flex items-start justify-between gap-4 px-6 py-4 border-b border-ln bg-bg/60">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-as text-ac flex items-center justify-center shrink-0">
          <i data-lucide="calendar-check" class="w-5 h-5"></i>
        </div>
        <div>
          <h3 id="modal-client" class="font-semibold text-lg text-ink leading-tight"></h3>
          <div id="modal-date" class="text-xs text-mu mt-0.5"></div>
        </div>
      </div>
      <button type="button" onclick="closeMeetingModal()" class="p-1.5 rounded-lg border border-ln bg-sf text-mu hover:text-ink hover:border-ac transition-colors" aria-label="Fermer">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <div class="p-6 space-y-5 overflow-y-auto text-sm">
      <div class="flex items-center justify-between p-3.5 rounded-xl bg-ok/10 border border-ok/20">
        <span class="text-xs font-medium text-ok uppercase tracking-wide">Revenu total de la séance</span>
        <span id="modal-income" class="text-base font-bold text-ok"></span>
      </div>

      <div class="p-4 rounded-xl bg-bg/70 border border-ln space-y-1.5">
        <div class="text-xs font-semibold text-mu uppercase tracking-wide">Détails de la séance</div>
        <p id="modal-details" class="text-ink whitespace-pre-line leading-relaxed"></p>
      </div>

      <div class="p-4 rounded-xl bg-bg/70 border border-ln space-y-1.5">
        <div class="text-xs font-semibold text-mu uppercase tracking-wide">Notes</div>
        <p id="modal-notes" class="text-ink whitespace-pre-line leading-relaxed"></p>
      </div>

      <div class="grid sm:grid-cols-2 gap-4 pt-1">
        <div class="p-4 rounded-xl border border-ln space-y-2">
          <div class="text-xs font-semibold text-mu uppercase tracking-wide flex items-center gap-1.5">
            <i data-lucide="file-text" class="w-3.5 h-3.5 text-ac"></i>
            <span>Proformas</span>
          </div>
          <div id="modal-proformas" class="space-y-1.5 text-xs"></div>
        </div>
        <div class="p-4 rounded-xl border border-ln space-y-2">
          <div class="text-xs font-semibold text-mu uppercase tracking-wide flex items-center gap-1.5">
            <i data-lucide="receipt" class="w-3.5 h-3.5 text-ac"></i>
            <span>Factures</span>
          </div>
          <div id="modal-factures" class="space-y-1.5 text-xs"></div>
        </div>
      </div>
    </div>

    <div class="px-6 py-3 border-t border-ln bg-bg/40 flex justify-end">
      <button type="button" onclick="closeMeetingModal()" class="btn text-xs">Fermer</button>
    </div>
  </div>
</div>
@endsection

@push('scripts')
@php
  $meetingsMapData = $report->meetings->keyBy('id')->map(fn($m) => [
    'client' => $m->client->name,
    'date' => $m->meeting_at->format('d/m/Y H:i'),
    'details' => $m->details ?? '—',
    'notes' => $m->notes ?? '—',
    'income' => number_format($m->total_income, 2, ',', ' ') . ' DA',
    'proformas' => $m->attachments->where('type', 'proforma')->values()->map(fn($a) => ['name' => $a->original_name, 'url' => asset('storage/' . $a->file_path)]),
    'factures' => $m->attachments->where('type', 'facture')->values()->map(fn($a) => ['name' => $a->original_name, 'url' => asset('storage/' . $a->file_path)]),
  ]);
@endphp
<script>
const meetingsMap = @json($meetingsMapData);

function openMeetingModal(id) {
  const m = meetingsMap[id];
  if (!m) return;
  document.getElementById('modal-client').textContent = m.client;
  document.getElementById('modal-date').textContent = m.date;
  document.getElementById('modal-details').textContent = m.details;
  document.getElementById('modal-notes').textContent = m.notes;
  document.getElementById('modal-income').textContent = m.income;

  const renderFiles = (files) => files.length
    ? files.map(f => `<a href="${f.url}" target="_blank" class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg bg-bg hover:bg-as text-ac font-medium truncate transition-colors"><span class="truncate">${f.name}</span><span class="text-[10px] shrink-0">Ouvrir ↗</span></a>`).join('')
    : '<span class="text-mu">Aucun fichier</span>';

  document.getElementById('modal-proformas').innerHTML = renderFiles(m.proformas);
  document.getElementById('modal-factures').innerHTML = renderFiles(m.factures);
  document.getElementById('rdv-modal').classList.remove('hidden');
}

function closeMeetingModal() {
  document.getElementById('rdv-modal').classList.add('hidden');
}
</script>
@endpush
