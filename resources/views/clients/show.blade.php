@extends('layouts.yasratex')

@section('title', 'YASRA TEX – ' . $client->name)
@section('page-title', $client->name)

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
  <div class="flex items-center gap-2 text-sm text-mu">
    <span>{{ $client->client_type }}</span>
    <span>•</span>
    <span>{{ $client->city }}</span>
    @if ($client->stars)
      <span>•</span>
      <span class="text-wa">{{ $client->stars }} ★</span>
    @endif
    <span>•</span>
    <span class="font-medium text-ink">{{ $client->status }}</span>
  </div>
  <div class="flex items-center gap-2">
    @can('manage clients')
      <a href="{{ route('clients.edit', $client) }}" class="btn">Modifier</a>
    @endcan
    <a href="{{ route('clients.index') }}" class="btn">Retour à la liste</a>
  </div>
</div>

<div class="grid lg:grid-cols-3 gap-4">
  <div class="bg-sf border border-ln rounded-xl p-4 sm:p-5 space-y-3">
    <h2 class="font-semibold text-base">Informations</h2>
    <dl class="divide-y divide-ln text-sm">
      <div class="py-2 flex flex-col sm:flex-row sm:justify-between gap-0.5 sm:gap-2"><dt class="text-xs sm:text-sm text-mu">Adresse</dt><dd class="sm:text-right break-words font-medium sm:font-normal">{{ $client->address ?? '—' }}</dd></div>
      <div class="py-2 flex flex-col sm:flex-row sm:justify-between gap-0.5 sm:gap-2"><dt class="text-xs sm:text-sm text-mu">Contact</dt><dd class="sm:text-right break-words font-medium sm:font-normal">{{ $client->contact_name ?? '—' }}</dd></div>
      <div class="py-2 flex flex-col sm:flex-row sm:justify-between gap-0.5 sm:gap-2"><dt class="text-xs sm:text-sm text-mu">Téléphone</dt><dd class="sm:text-right break-words font-medium sm:font-normal">{{ $client->phone ?? '—' }}</dd></div>
      <div class="py-2 flex flex-col sm:flex-row sm:justify-between gap-0.5 sm:gap-2"><dt class="text-xs sm:text-sm text-mu">Email</dt><dd class="sm:text-right break-all font-medium sm:font-normal">{{ $client->email ?? '—' }}</dd></div>
      <div class="py-2 flex flex-col sm:flex-row sm:justify-between gap-0.5 sm:gap-2"><dt class="text-xs sm:text-sm text-mu">Chambres</dt><dd class="sm:text-right font-medium sm:font-normal">{{ $client->rooms_count ?? '—' }}</dd></div>
      <div class="py-2 flex flex-col sm:flex-row sm:justify-between gap-0.5 sm:gap-2"><dt class="text-xs sm:text-sm text-mu">Piscine</dt><dd class="sm:text-right font-medium sm:font-normal">{{ $client->has_pool ? 'Oui' : 'Non' }}</dd></div>
      <div class="py-2 flex flex-col sm:flex-row sm:justify-between gap-0.5 sm:gap-2"><dt class="text-xs sm:text-sm text-mu">Restaurant</dt><dd class="sm:text-right font-medium sm:font-normal">{{ $client->has_restaurant ? 'Oui' : 'Non' }}</dd></div>
      <div class="py-2 flex flex-col sm:flex-row sm:justify-between gap-0.5 sm:gap-2"><dt class="text-xs sm:text-sm text-mu">Salle des fêtes</dt><dd class="sm:text-right font-medium sm:font-normal">{{ $client->has_event_hall ? 'Oui' : 'Non' }}</dd></div>
      <div class="py-2 flex flex-col sm:flex-row sm:justify-between gap-0.5 sm:gap-2"><dt class="text-xs sm:text-sm text-mu">Agent assigné</dt><dd class="sm:text-right font-medium sm:font-normal">{{ $client->assignedAgent?->name ?? '—' }}</dd></div>
    </dl>

    @if ($client->notes)
      <div class="pt-3 border-t border-ln">
        <div class="text-xs font-medium text-mu mb-1">Notes internes</div>
        <p class="text-sm whitespace-pre-line">{{ $client->notes }}</p>
      </div>
    @endif

    <div class="pt-3 border-t border-ln space-y-2">
      <div class="text-xs font-medium text-mu">Rappel de relance</div>
      <form method="POST" action="{{ route('clients.reminders.store', $client) }}" class="space-y-2">
        @csrf
        <input type="date" name="remind_at" class="inp text-xs" value="{{ date('Y-m-d') }}" required>
        <input type="text" name="note" class="inp text-xs" placeholder="Note de relance..." required>
        <button type="submit" class="btn w-full text-xs">Planifier un rappel</button>
      </form>
      @if ($client->reminders->where('is_done', false)->isNotEmpty())
        <div class="divide-y divide-ln pt-1">
          @foreach ($client->reminders->where('is_done', false) as $rem)
            <div class="py-1.5 flex items-center justify-between gap-2 text-xs">
              <div>
                <div class="font-medium">{{ $rem->remind_at->format('d/m/Y') }}</div>
                <div class="text-mu">{{ $rem->note }}</div>
              </div>
              <form method="POST" action="{{ route('reminders.done', $rem) }}">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn text-[11px] py-0.5 px-2">Fait</button>
              </form>
            </div>
          @endforeach
        </div>
      @endif
    </div>
  </div>

  <div class="lg:col-span-2 bg-sf border border-ln rounded-xl overflow-hidden h-fit">
    <div class="px-5 py-3 border-b border-ln font-semibold text-base">Historique des rendez-vous ({{ $client->meetings->count() }})</div>
    <div class="divide-y divide-ln text-sm">
      @forelse ($client->meetings as $m)
        <div class="p-4 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2 sm:gap-3">
          <div>
            <div class="font-medium">
              <a href="{{ route('reports.show', $m->field_report_id) }}" class="text-ac hover:underline">{{ $m->report->number }}</a>
              <span class="text-mu text-xs ml-2">par {{ $m->report->employee->name }}</span>
            </div>
            <p class="text-xs text-mu mt-1">{{ $m->details }}</p>
          </div>
          <div class="flex sm:flex-col items-center sm:items-end justify-between sm:text-right shrink-0">
            <div class="text-xs text-mu">{{ $m->meeting_at->format('d/m/Y H:i') }}</div>
            <div class="text-xs font-semibold text-ok mt-0.5">{{ number_format($m->total_income, 2, ',', ' ') }} DA</div>
          </div>
        </div>
      @empty
        <div class="p-6 text-center text-mu">Aucun rendez-vous enregistré pour ce client.</div>
      @endforelse
    </div>
  </div>
</div>
@endsection
