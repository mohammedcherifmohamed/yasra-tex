<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Rapport {{ $report->number }}</title>
<style>
  @page { margin: 28px 34px; }
  body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #17212b; line-height: 1.45; }
  .topbar { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
  .brand-badge { display: inline-block; background: #0b7a6e; color: #fff; font-weight: bold; padding: 4px 8px; border-radius: 5px; font-size: 11px; }
  .brand-name { font-weight: bold; font-size: 13px; margin-left: 6px; color: #17212b; }
  .conf { text-align: right; font-size: 10px; color: #667381; }

  .header-box { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
  .subtitle { font-size: 10px; color: #667381; margin-bottom: 2px; }
  .title { font-size: 20px; font-weight: bold; color: #17212b; margin: 0; }
  .rap-num { font-size: 13px; font-weight: bold; color: #17212b; text-align: right; }
  .status-pill { display: inline-block; padding: 3px 9px; border-radius: 10px; font-size: 10px; font-weight: bold; margin-top: 4px; background: #fef3c7; color: #b45309; }
  .status-valide { background: #dcfce7; color: #15803d; }
  .status-corriger { background: #fee2e2; color: #b42318; }

  .meta { width: 100%; border-collapse: collapse; margin-bottom: 18px; border-top: 1px solid #e2e5e9; }
  .meta td { padding: 7px 6px; border-bottom: 1px solid #e2e5e9; font-size: 10.5px; }
  .meta td.lbl { color: #667381; width: 22%; }
  .meta td.val { font-weight: bold; color: #17212b; width: 28%; }
  .income { color: #0b7a6e !important; font-size: 11.5px !important; }

  .section-title { font-size: 12px; font-weight: bold; color: #17212b; margin: 16px 0 8px; }
  .rdv-table { width: 100%; border-collapse: collapse; }
  .rdv-table td { padding: 5px 4px; vertical-align: top; font-size: 10.5px; }
  .rdv-dot { width: 14px; color: #0b7a6e; font-weight: bold; font-size: 13px; }
  .rdv-date { width: 85px; font-weight: bold; color: #17212b; }

  .notes-box { background: #f5f6f7; border-left: 3px solid #0b7a6e; padding: 10px 12px; font-size: 10.5px; color: #17212b; }

  .doc-card { width: 100%; border-collapse: collapse; border: 1px solid #e2e5e9; border-radius: 6px; margin-bottom: 8px; }
  .doc-card td { padding: 8px 10px; vertical-align: middle; }
  .doc-type { font-size: 9.5px; color: #667381; }
  .doc-name { font-size: 10.5px; font-weight: bold; color: #17212b; }
  .badge-ok { background: #dcfce7; color: #15803d; padding: 2px 8px; border-radius: 8px; font-size: 9.5px; font-weight: bold; }
  .badge-no { background: #f1f5f9; color: #64748b; padding: 2px 8px; border-radius: 8px; font-size: 9.5px; }

  .sigs { width: 100%; border-collapse: separate; border-spacing: 12px 0; margin-top: 28px; }
  .sig-box { border: 1px solid #e2e5e9; border-radius: 6px; padding: 10px 12px; height: 55px; vertical-align: top; width: 50%; }
  .sig-title { font-weight: bold; font-size: 10.5px; color: #17212b; }
  .sig-sub { font-size: 9.5px; color: #667381; }

  .footer { position: fixed; bottom: -10px; left: 0; right: 0; border-top: 1px solid #e2e5e9; padding-top: 6px; font-size: 9px; color: #667381; }
</style>
</head>
<body>
@php
  $excludedMeetings = $excludedMeetings ?? [];
  $excludedDetails = $excludedDetails ?? [];
  $hideNotes = $hideNotes ?? false;
  $hideProformas = $hideProformas ?? false;
  $hideFactures = $hideFactures ?? false;
  $hideIncome = $hideIncome ?? false;

  $visibleMeetings = $report->meetings->reject(fn ($m) => in_array($m->id, $excludedMeetings, true));
  $client = $report->client ?? $visibleMeetings->first()?->client ?? $report->meetings->first()?->client;
  $totalIncome = $visibleMeetings->sum('total_income');
  $allAttachments = $visibleMeetings->flatMap->attachments;
  $proformas = $allAttachments->where('type', 'proforma');
  $factures = $allAttachments->where('type', 'facture');
  $statusClass = match($report->status) {
    'Validé' => 'status-valide',
    'À corriger' => 'status-corriger',
    default => '',
  };
@endphp

<table class="topbar">
  <tr>
    <td><span class="brand-badge">Y</span><span class="brand-name">YASRA TEX</span></td>
    <td class="conf">Document confidentiel</td>
  </tr>
</table>

<table class="header-box">
  <tr>
    <td>
      <div class="subtitle">Rapport de rendez-vous</div>
      <div class="title">{{ $client?->name ?? ($report->title ?? 'Client') }}</div>
    </td>
    <td style="text-align: right; vertical-align: top;">
      <div class="rap-num">{{ $report->number }}</div>
      <span class="status-pill {{ $statusClass }}">{{ $report->status }}</span>
    </td>
  </tr>
</table>

<table class="meta">
  <tr>
    <td class="lbl">Client</td>
    <td class="val">{{ $client?->name ?? '—' }}</td>
    <td class="lbl">Commercial</td>
    <td class="val">{{ $report->employee->name }}</td>
  </tr>
  <tr>
    <td class="lbl">Date de création du rapport</td>
    <td class="val">{{ $report->report_date->format('d/m/Y') }}</td>
    <td class="lbl">Exporté le</td>
    <td class="val">{{ now()->format('d/m/Y H:i') }}</td>
  </tr>
  <tr>
    <td class="lbl">Téléphone</td>
    <td class="val">{{ $client?->phone ?? '—' }}</td>
    <td class="lbl">Email</td>
    <td class="val">{{ $client?->email ?? '—' }}</td>
  </tr>
  <tr>
    <td class="lbl">Qui a contacté</td>
    <td class="val">{{ $client?->contact_name ?? '—' }}</td>
    @if (! $hideIncome)
      <td class="lbl">Revenu total</td>
      <td class="val income">{{ number_format($totalIncome, 0, ',', ' ') }} DA</td>
    @else
      <td class="lbl"></td>
      <td class="val"></td>
    @endif
  </tr>
</table>

<div class="section-title">Rendez-vous ({{ $visibleMeetings->count() }})</div>
@if ($visibleMeetings->isNotEmpty())
  <table class="rdv-table">
    @foreach ($visibleMeetings as $m)
      <tr>
        <td class="rdv-dot">•</td>
        <td class="rdv-date">{{ $m->meeting_at->format('d/m/Y') }}</td>
        <td>{{ in_array($m->id, $excludedDetails, true) ? '—' : ($m->details ?? '—') }}</td>
      </tr>
    @endforeach
  </table>
@else
  <div style="color:#667381; font-size:10.5px;">Aucun rendez-vous enregistré.</div>
@endif

@if ($report->notes && ! $hideNotes)
  <div class="section-title">Notes</div>
  <div class="notes-box">{{ $report->notes }}</div>
@endif

@if (! $hideProformas || ! $hideFactures)
  <div class="section-title">Documents joints</div>
@endif

@if (! $hideProformas)
<table class="doc-card">
  <tr>
    <td>
      <div class="doc-type">Pro forma (proposition)</div>
      <div class="doc-name">
        {{ $proformas->isNotEmpty() ? $proformas->pluck('original_name')->implode(', ') : 'Aucun fichier joint' }}
      </div>
    </td>
    <td style="text-align: right; width: 90px;">
      @if ($proformas->isNotEmpty())
        <span class="badge-ok">Joint</span>
      @else
        <span class="badge-no">Non fourni</span>
      @endif
    </td>
  </tr>
</table>
@endif

@if (! $hideFactures)
<table class="doc-card">
  <tr>
    <td>
      <div class="doc-type">Facture</div>
      <div class="doc-name">
        {{ $factures->isNotEmpty() ? $factures->pluck('original_name')->implode(', ') : 'Aucun fichier joint' }}
      </div>
    </td>
    <td style="text-align: right; width: 90px;">
      @if ($factures->isNotEmpty())
        <span class="badge-ok">Joint</span>
      @else
        <span class="badge-no">Non fourni</span>
      @endif
    </td>
  </tr>
</table>
@endif

<table class="sigs">
  <tr>
    <td class="sig-box">
      <div class="sig-title">Commercial</div>
      <div class="sig-sub">Date et signature</div>
    </td>
    <td class="sig-box">
      <div class="sig-title">Responsable</div>
      <div class="sig-sub">Date et signature</div>
    </td>
  </tr>
</table>

<div class="footer">
  <span>YASRA TEX · Rapport de rendez-vous · exporté le {{ now()->format('d/m/Y') }}</span>
  <span style="float: right;">Page 1 / 1</span>
</div>
</body>
</html>
