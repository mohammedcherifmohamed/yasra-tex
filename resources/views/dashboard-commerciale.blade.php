@extends('layouts.yasratex')

@section('title', 'YASRA TEX – Mon Tableau de bord')
@section('page-title', 'Mon Tableau de bord')

@section('content')
<div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
  <div class="bg-sf border border-ln rounded-xl p-4">
    <div class="flex justify-between text-mu text-xs font-medium">Mes clients actifs <i data-lucide="building-2" class="w-4 h-4"></i></div>
    <div class="text-2xl font-semibold mt-2">{{ $myClientsCount }}</div>
  </div>
  <div class="bg-sf border border-ln rounded-xl p-4">
    <div class="flex justify-between text-mu text-xs font-medium">Mes rapports <i data-lucide="file-text" class="w-4 h-4"></i></div>
    <div class="text-2xl font-semibold mt-2">{{ $myReportsCount }}</div>
  </div>
  <div class="bg-sf border border-ln rounded-xl p-4">
    <div class="flex justify-between text-mu text-xs font-medium">Brouillons / À corriger <i data-lucide="alert-circle" class="w-4 h-4"></i></div>
    <div class="text-2xl font-semibold mt-2 text-wa">{{ $myPendingReportsCount }}</div>
  </div>
  <div class="bg-sf border border-ln rounded-xl p-4">
    <div class="flex justify-between text-mu text-xs font-medium">Mes RDV <i data-lucide="calendar" class="w-4 h-4"></i></div>
    <div class="text-2xl font-semibold mt-2">{{ $myMeetingsCount }}</div>
  </div>
  <div class="bg-sf border border-ln rounded-xl p-4">
    <div class="flex justify-between text-mu text-xs font-medium">Mon revenu (DA) <i data-lucide="trending-up" class="w-4 h-4"></i></div>
    <div class="text-xl font-semibold mt-2 text-ok">{{ number_format($myTotalIncome, 0, ',', ' ') }}</div>
  </div>
</div>

<div class="grid lg:grid-cols-3 gap-4">
  <div class="bg-sf border border-ln rounded-xl p-4 lg:col-span-2">
    <div class="flex items-center justify-between">
      <h2 class="font-medium flex items-center gap-2"><i data-lucide="bar-chart-2" class="w-4 h-4 text-ac"></i> Mes rendez-vous par mois</h2>
      <span class="text-xs text-mu">6 derniers mois</span>
    </div>
    <div class="flex items-end gap-3 h-44 mt-4">
      @foreach ($monthlyMeetings as $m)
        @php $height = $m['count'] > 0 ? max(10, round(($m['count'] / $maxMonthly) * 100)) : 2; @endphp
        <div class="flex-1 flex flex-col items-center justify-end h-full gap-1">
          <span class="text-xs text-mu">{{ $m['count'] }}</span>
          <div class="w-full rounded-sm {{ $m['count'] > 0 ? 'bg-ac' : 'bg-ln' }}" style="height:{{ $height }}%"></div>
          <span class="text-[11px] text-mu text-center">{{ $m['label'] }}</span>
        </div>
      @endforeach
    </div>
  </div>

  <div class="bg-sf border border-ln rounded-xl p-4">
    <h2 class="font-medium mb-2 flex items-center gap-2"><i data-lucide="check-square" class="w-4 h-4 text-ac"></i> À traiter</h2>
    <div class="divide-y divide-ln text-xs">
      @foreach ($myReportsToFix as $rep)
        <a href="{{ route('reports.show', $rep) }}" class="py-2.5 flex items-center justify-between gap-2 text-ko hover:underline">
          <span><b>{{ $rep->number }}</b> à corriger ({{ $rep->client?->name ?? 'Client' }})</span>
          <span>Voir →</span>
        </a>
      @endforeach

      @foreach ($myDueReminders as $rem)
        <div class="py-2.5 flex items-center justify-between gap-2">
          <a href="{{ route('clients.show', $rem->client_id) }}" class="hover:text-ac">
            <b>Relance {{ $rem->client->name }}</b> : {{ $rem->note }}
          </a>
          <form method="POST" action="{{ route('reminders.done', $rem) }}">
            @csrf
            @method('PATCH')
            <button type="submit" class="btn text-[11px] py-0.5 px-2">Fait</button>
          </form>
        </div>
      @endforeach

      @if ($myReportsToFix->isEmpty() && $myDueReminders->isEmpty())
        <p class="text-mu py-4 text-center">Rien à traiter pour le moment.</p>
      @endif
    </div>
  </div>
</div>

<div class="bg-sf border border-ln rounded-xl p-4">
  <div class="flex items-center justify-between mb-2">
    <h2 class="font-medium flex items-center gap-2"><i data-lucide="activity" class="w-4 h-4 text-ac"></i> Mes derniers rendez-vous</h2>
    <a href="{{ route('reports.calendar') }}" class="text-xs text-ac hover:underline">Voir le calendrier</a>
  </div>
  <div class="divide-y divide-ln text-xs">
    @forelse ($myRecentMeetings as $rm)
      <a href="{{ route('reports.show', $rm->field_report_id) }}" class="py-2.5 flex justify-between gap-2 hover:text-ac">
        <div>
          <span class="font-medium">{{ $rm->client->name }}</span>
          <span class="text-mu">• {{ $rm->report->number }}</span>
        </div>
        <div class="text-right">
          <span class="text-mu">{{ $rm->meeting_at->format('d/m/Y H:i') }}</span>
          <span class="font-semibold text-ok ml-2">{{ number_format($rm->total_income, 0, ',', ' ') }} DA</span>
        </div>
      </a>
    @empty
      <p class="text-xs text-mu py-3 text-center">Aucun rendez-vous enregistré.</p>
    @endforelse
  </div>
</div>
@endsection
