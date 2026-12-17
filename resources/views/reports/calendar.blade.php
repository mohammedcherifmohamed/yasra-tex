@extends('layouts.yasratex')

@section('title', 'YASRA TEX – Calendrier des RDV')
@section('page-title', 'Calendrier des rendez-vous')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
  <div class="flex items-center gap-2">
    <a href="{{ route('reports.calendar', ['month' => $prevMonth]) }}" class="btn text-xs">
      ← Mois précédent
    </a>
    <span class="px-4 py-2 rounded-lg bg-sf border border-ln font-semibold text-sm capitalize">
      {{ $currentMonth->translatedFormat('F Y') }}
    </span>
    <a href="{{ route('reports.calendar', ['month' => $nextMonth]) }}" class="btn text-xs">
      Mois suivant →
    </a>
  </div>

  <div class="flex items-center gap-2">
    <a href="{{ route('reports.index') }}" class="btn">Liste des rapports</a>
    @can('create reports')
      <a href="{{ route('reports.create') }}" class="btn btn-p">
        <i data-lucide="file-plus" class="w-4 h-4"></i>
        <span>Nouveau rapport</span>
      </a>
    @endcan
  </div>
</div>

<div class="bg-sf border border-ln rounded-xl overflow-hidden">
  <div class="grid grid-cols-7 border-b border-ln bg-bg text-xs font-semibold text-mu uppercase text-center">
    <div class="py-2.5">Lun</div>
    <div class="py-2.5">Mar</div>
    <div class="py-2.5">Mer</div>
    <div class="py-2.5">Jeu</div>
    <div class="py-2.5">Ven</div>
    <div class="py-2.5">Sam</div>
    <div class="py-2.5">Dim</div>
  </div>

  <div class="grid grid-cols-7 divide-x divide-y divide-ln">
    @php $day = $startOfCalendar->copy(); @endphp
    @while ($day <= $endOfCalendar)
      @php
        $dateKey = $day->format('Y-m-d');
        $isCurrentMonth = $day->month === $currentMonth->month;
        $isToday = $day->isToday();
        $dayMeetings = $meetingsByDate->get($dateKey, collect());
      @endphp
      <div class="min-h-[115px] p-2 {{ $isCurrentMonth ? 'bg-sf' : 'bg-bg/60 text-mu' }}">
        <div class="flex items-center justify-between mb-1.5">
          <span class="text-xs font-semibold {{ $isToday ? 'px-1.5 py-0.5 rounded-full bg-ac text-white' : '' }}">
            {{ $day->day }}
          </span>
          @if ($dayMeetings->isNotEmpty())
            <span class="text-[10px] text-mu">{{ $dayMeetings->count() }} RDV</span>
          @endif
        </div>

        <div class="space-y-1">
          @foreach ($dayMeetings as $m)
            <div class="relative group">
              <a href="{{ route('reports.show', $m->field_report_id) }}"
                 class="block px-1.5 py-1 rounded bg-as text-ac text-[11px] font-medium truncate hover:bg-ac hover:text-white transition-colors">
                {{ $m->meeting_at->format('H:i') }} • {{ $m->client->name }}
              </a>

              <div class="hidden group-hover:block absolute left-0 top-full mt-1 z-40 w-64 p-3 rounded-xl bg-ink text-sf text-xs shadow-xl pointer-events-none space-y-1">
                <div class="font-semibold">{{ $m->client->name }}</div>
                <div class="opacity-80">{{ $m->meeting_at->format('d/m/Y H:i') }} — {{ $m->report->employee->name }}</div>
                @if ($m->details)
                  <div class="pt-1 border-t border-sf/20">{{ Str::limit($m->details, 120) }}</div>
                @endif
                @if ($m->notes)
                  <div class="opacity-80 italic">Note : {{ Str::limit($m->notes, 80) }}</div>
                @endif
                <div class="font-semibold text-as pt-0.5">Revenu : {{ number_format($m->total_income, 2, ',', ' ') }} DA</div>
              </div>
            </div>
          @endforeach
        </div>
      </div>
      @php $day->addDay(); @endphp
    @endwhile
  </div>
</div>
@endsection
