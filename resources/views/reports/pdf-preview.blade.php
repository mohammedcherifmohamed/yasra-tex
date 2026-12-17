@extends('layouts.yasratex')

@section('title', 'YASRA TEX – Aperçu PDF ' . $report->number)
@section('page-title', 'Aperçu avant export PDF : ' . $report->number)

@section('content')
@php
  $client = $report->client ?? $report->meetings->first()?->client;
  $totalIncome = $report->meetings->sum('total_income');
  $allAttachments = $report->meetings->flatMap->attachments;
  $proformas = $allAttachments->where('type', 'proforma');
  $factures = $allAttachments->where('type', 'facture');
@endphp

<div class="flex flex-wrap items-center justify-between gap-3">
  <p class="text-sm text-mu">
    Vous pouvez supprimer des éléments de cet aperçu avant de télécharger le PDF (aucune modification n'est enregistrée en base).
  </p>
  <div class="flex items-center gap-2">
    <a href="{{ route('reports.show', $report) }}" class="btn">Retour au rapport</a>
    <form method="POST" action="{{ route('reports.pdf.download', $report) }}" id="pdf-export-form">
      @csrf
      <div id="hidden-exclusions"></div>
      <button type="submit" class="btn btn-p">
        <i data-lucide="file-down" class="w-4 h-4"></i>
        <span>Télécharger le PDF</span>
      </button>
    </form>
  </div>
</div>

<div class="max-w-3xl mx-auto bg-sf border border-ln rounded-xl p-6 sm:p-8 shadow-sm space-y-6">
  <div class="flex items-start justify-between gap-4 border-b border-ln pb-4">
    <div>
      <div class="text-xs text-mu">Rapport de rendez-vous</div>
      <h2 class="text-xl font-bold text-ink">{{ $client?->name ?? ($report->title ?? 'Client') }}</h2>
    </div>
    <div class="text-right">
      <div class="font-bold text-sm">{{ $report->number }}</div>
      <span class="inline-block mt-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-as text-ac">{{ $report->status }}</span>
    </div>
  </div>

  <div class="grid sm:grid-cols-2 gap-3 text-sm border-b border-ln pb-4">
    <div><span class="text-mu">Client :</span> <b>{{ $client?->name ?? '—' }}</b></div>
    <div><span class="text-mu">Commercial :</span> <b>{{ $report->employee->name }}</b></div>
    <div><span class="text-mu">Date :</span> <b>{{ $report->report_date->format('d/m/Y') }}</b></div>
    <div id="preview-income" class="flex items-center justify-between gap-2">
      <span><span class="text-mu">Revenu total :</span> <b class="text-ok">{{ number_format($totalIncome, 0, ',', ' ') }} DA</b></span>
      <button type="button" onclick="removeItem('hide_income', '1', 'preview-income')" class="text-xs text-ko hover:underline">Supprimer</button>
    </div>
  </div>

  <div class="space-y-3">
    <h3 class="font-semibold text-sm">Rendez-vous</h3>
    @forelse ($report->meetings as $m)
      <div id="preview-meeting-{{ $m->id }}" class="p-3.5 rounded-lg border border-ln bg-bg/50 space-y-2">
        <div class="flex items-center justify-between gap-2">
          <div class="text-sm font-semibold text-ink">• {{ $m->meeting_at->format('d/m/Y') }}</div>
          <button type="button" onclick="removeArrayItem('exclude_meetings[]', '{{ $m->id }}', 'preview-meeting-{{ $m->id }}')" class="text-xs text-ko hover:underline">
            Supprimer ce RDV
          </button>
        </div>
        @if ($m->details)
          <div id="preview-details-{{ $m->id }}" class="flex items-start justify-between gap-3 text-sm text-mu">
            <span>{{ $m->details }}</span>
            <button type="button" onclick="removeArrayItem('exclude_details[]', '{{ $m->id }}', 'preview-details-{{ $m->id }}')" class="text-xs text-ko hover:underline shrink-0">
              Supprimer détails
            </button>
          </div>
        @endif
      </div>
    @empty
      <p class="text-xs text-mu">Aucun rendez-vous.</p>
    @endforelse
  </div>

  @if ($report->notes)
    <div id="preview-notes" class="p-4 rounded-lg bg-bg border-l-4 border-ac flex items-start justify-between gap-3">
      <div>
        <div class="text-xs font-semibold text-mu uppercase mb-1">Notes</div>
        <p class="text-sm whitespace-pre-line">{{ $report->notes }}</p>
      </div>
      <button type="button" onclick="removeItem('hide_notes', '1', 'preview-notes')" class="text-xs text-ko hover:underline shrink-0">
        Supprimer note
      </button>
    </div>
  @endif

  <div class="space-y-2">
    <h3 class="font-semibold text-sm">Documents joints</h3>
    <div id="preview-proformas" class="p-3 rounded-lg border border-ln flex items-center justify-between gap-2 text-sm">
      <div>
        <div class="text-xs text-mu">Pro forma (proposition)</div>
        <div class="font-medium">{{ $proformas->isNotEmpty() ? $proformas->pluck('original_name')->implode(', ') : 'Aucun fichier joint' }}</div>
      </div>
      <button type="button" onclick="removeItem('hide_proformas', '1', 'preview-proformas')" class="text-xs text-ko hover:underline shrink-0">Supprimer</button>
    </div>

    <div id="preview-factures" class="p-3 rounded-lg border border-ln flex items-center justify-between gap-2 text-sm">
      <div>
        <div class="text-xs text-mu">Facture</div>
        <div class="font-medium">{{ $factures->isNotEmpty() ? $factures->pluck('original_name')->implode(', ') : 'Aucun fichier joint' }}</div>
      </div>
      <button type="button" onclick="removeItem('hide_factures', '1', 'preview-factures')" class="text-xs text-ko hover:underline shrink-0">Supprimer</button>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
function addHiddenInput(name, value) {
  const input = document.createElement('input');
  input.type = 'hidden';
  input.name = name;
  input.value = value;
  document.getElementById('hidden-exclusions').appendChild(input);
}

function removeItem(name, value, elementId) {
  addHiddenInput(name, value);
  const el = document.getElementById(elementId);
  if (el) el.remove();
}

function removeArrayItem(name, value, elementId) {
  addHiddenInput(name, value);
  const el = document.getElementById(elementId);
  if (el) el.remove();
}
</script>
@endpush
