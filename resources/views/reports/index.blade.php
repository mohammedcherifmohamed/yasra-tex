@extends('layouts.yasratex')

@section('title', 'YASRA TEX – Rapports terrain')
@section('page-title', auth()->user()->hasRole('Admin') ? 'Rapports terrain' : 'Mes rapports')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
  <form method="GET" action="{{ route('reports.index') }}" class="flex flex-wrap items-center gap-2 flex-1">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Rechercher (N°, titre, client)..." class="inp max-w-xs">

    <select name="status" class="inp w-auto">
      <option value="">Tous les statuts</option>
      @foreach ($statuses as $st)
        <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
      @endforeach
    </select>

    @role('Admin')
      <select name="employee_id" class="inp w-auto">
        <option value="">Tous les commerciaux</option>
        @foreach ($employees as $emp)
          <option value="{{ $emp->id }}" {{ (string) request('employee_id') === (string) $emp->id ? 'selected' : '' }}>{{ $emp->name }}</option>
        @endforeach
      </select>

      <select name="client_id" class="inp w-auto">
        <option value="">Tous les clients</option>
        @foreach ($clients as $c)
          <option value="{{ $c->id }}" {{ (string) request('client_id') === (string) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
        @endforeach
      </select>

      <input type="month" name="month" value="{{ request('month') }}" class="inp w-auto">
    @endrole

    <button type="submit" class="btn">Filtrer</button>
    @if (request()->hasAny(['q', 'status', 'employee_id', 'client_id', 'month']))
      <a href="{{ route('reports.index') }}" class="btn text-mu">Réinitialiser</a>
    @endif
  </form>

  <div class="flex items-center gap-2">
    <a href="{{ route('reports.calendar') }}" class="btn">
      <i data-lucide="calendar" class="w-4 h-4"></i>
      <span>Calendrier RDV</span>
    </a>
    @can('create reports')
      <a href="{{ route('reports.create') }}" class="btn btn-p">
        <i data-lucide="file-plus" class="w-4 h-4"></i>
        <span>Nouveau rapport</span>
      </a>
    @endcan
  </div>
</div>

<div class="bg-sf border border-ln rounded-xl overflow-hidden">
  <div class="overflow-x-auto">
    <table class="w-full text-left border-collapse">
      <thead>
        <tr class="border-b border-ln bg-bg text-xs text-mu uppercase">
          <th class="py-3 px-4 font-medium">N°</th>
          <th class="py-3 px-4 font-medium">Date</th>
          <th class="py-3 px-4 font-medium">Titre</th>
          @role('Admin')
            <th class="py-3 px-4 font-medium">Commercial</th>
          @endrole
          <th class="py-3 px-4 font-medium">RDV</th>
          <th class="py-3 px-4 font-medium">Client / Dernier RDV</th>
          <th class="py-3 px-4 font-medium">Statut</th>
          <th class="py-3 px-4 font-medium text-right">Actions</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-ln text-sm">
        @forelse ($reports as $report)
          <tr class="hover:bg-bg/50">
            <td class="py-3 px-4 font-mono text-xs font-medium">
              <a href="{{ route('reports.show', $report) }}" class="text-ac hover:underline">{{ $report->number }}</a>
            </td>
            <td class="py-3 px-4 text-mu">{{ $report->report_date->format('d/m/Y') }}</td>
            <td class="py-3 px-4 font-medium">{{ $report->title ?? 'Rapport du ' . $report->report_date->format('d/m/Y') }}</td>
            @role('Admin')
              <td class="py-3 px-4 text-mu">{{ $report->employee->name }}</td>
            @endrole
            <td class="py-3 px-4 text-mu">{{ $report->meetings_count }}</td>
            <td class="py-3 px-4 text-xs">
              @php
                $lastMeeting = $report->meetings->sortByDesc('meeting_at')->first();
                $displayClient = $lastMeeting?->client ?? $report->client;
              @endphp
              @if ($displayClient)
                <a href="{{ route('clients.show', $displayClient) }}" class="font-medium text-ac hover:underline">{{ $displayClient->name }}</a>
                @if ($lastMeeting)
                  <div class="text-mu">{{ $lastMeeting->meeting_at->format('d/m/Y H:i') }} — {{ \Illuminate\Support\Str::limit($lastMeeting->details ?? '', 15) }}</div>
                @endif
              @else
                <span class="text-mu">—</span>
              @endif
            </td>
            <td class="py-3 px-4">
              @php
                $badge = match($report->status) {
                  'Validé' => 'bg-ok/10 text-ok',
                  'À corriger' => 'bg-ko/10 text-ko',
                  'À valider' => 'bg-wa/10 text-wa',
                  default => 'bg-bg text-mu',
                };
              @endphp
              <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $badge }}">
                {{ $report->status }}
              </span>
            </td>
            <td class="py-3 px-4 text-right">
              <div class="inline-flex items-center gap-2">
                <a href="{{ route('reports.show', $report) }}" class="btn text-xs py-1 px-2.5">Voir</a>
                @role('Admin')
                  <a href="{{ route('reports.pdf.preview', $report) }}" class="btn text-xs py-1 px-2.5">PDF</a>
                @else
                  <a href="{{ route('reports.pdf', $report) }}" class="btn text-xs py-1 px-2.5">PDF</a>
                @endrole
              </div>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="7" class="py-8 px-4 text-center text-mu">Aucun rapport trouvé.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

<div>
  {{ $reports->links() }}
</div>
@endsection
