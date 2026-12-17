@extends('layouts.yasratex')

@section('title', 'YASRA TEX – Clients')
@section('page-title', 'Clients')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
  <form method="GET" action="{{ route('clients.index') }}" class="flex flex-wrap items-center gap-2 flex-1">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Rechercher (nom, ville, contact, tél, email)..." class="inp max-w-xs">
    <select name="client_type" class="inp w-auto">
      <option value="">Tous les types</option>
      @foreach ($types as $t)
        <option value="{{ $t }}" {{ request('client_type') === $t ? 'selected' : '' }}>{{ $t }}</option>
      @endforeach
    </select>
    <select name="status" class="inp w-auto">
      <option value="">Actifs & Potentiels</option>
      @foreach ($statuses as $st)
        <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
      @endforeach
    </select>
    @role('Admin')
      <select name="agent_id" class="inp w-auto">
        <option value="">Tous les agents</option>
        @foreach ($agents as $agent)
          <option value="{{ $agent->id }}" {{ (string) request('agent_id') === (string) $agent->id ? 'selected' : '' }}>{{ $agent->name }}</option>
        @endforeach
      </select>
    @endrole
    <button type="submit" class="btn">Filtrer</button>
    @if (request()->hasAny(['q', 'client_type', 'status', 'agent_id']))
      <a href="{{ route('clients.index') }}" class="btn text-mu">Réinitialiser</a>
    @endif
  </form>

  <div class="flex items-center gap-2">
    @role('Admin')
      <a href="{{ route('clients.export', request()->query()) }}" class="btn">
        <i data-lucide="file-spreadsheet" class="w-4 h-4 text-ok"></i>
        <span>Exporter Excel</span>
      </a>
    @endrole

    @can('manage clients')
      <a href="{{ route('clients.create') }}" class="btn btn-p">
        <i data-lucide="plus" class="w-4 h-4"></i>
        <span>Nouveau client</span>
      </a>
    @endcan
  </div>
</div>

<div class="bg-sf border border-ln rounded-xl overflow-hidden">
  <div class="overflow-x-auto">
    <table class="w-full text-left border-collapse">
      <thead>
        <tr class="border-b border-ln bg-bg text-xs text-mu uppercase">
          <th class="py-3 px-4 font-medium">Client</th>
          <th class="py-3 px-4 font-medium">Type</th>
          <th class="py-3 px-4 font-medium">Ville</th>
          <th class="py-3 px-4 font-medium">Contact</th>
          <th class="py-3 px-4 font-medium">Téléphone</th>
          <th class="py-3 px-4 font-medium">Commercial</th>
          <th class="py-3 px-4 font-medium">Statut</th>
          <th class="py-3 px-4 font-medium">RDV</th>
          <th class="py-3 px-4 font-medium text-right">Actions</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-ln text-sm">
        @forelse ($clients as $client)
          <tr class="hover:bg-bg/50">
            <td class="py-3 px-4 font-medium">
              <a href="{{ route('clients.show', $client) }}" class="text-ac hover:underline">{{ $client->name }}</a>
              @if ($client->stars)
                <span class="text-xs text-wa ml-1">{{ $client->stars }}★</span>
              @endif
            </td>
            <td class="py-3 px-4 text-mu">{{ $client->client_type }}</td>
            <td class="py-3 px-4 text-mu">{{ $client->city }}</td>
            <td class="py-3 px-4 text-mu">{{ $client->contact_name ?? '—' }}</td>
            <td class="py-3 px-4 text-mu">{{ $client->phone ?? '—' }}</td>
            <td class="py-3 px-4 text-mu">{{ $client->assignedAgent?->name ?? '—' }}</td>
            <td class="py-3 px-4">
              @php
                $badge = match($client->status) {
                  'Actif' => 'bg-ok/10 text-ok',
                  'Potentiel' => 'bg-wa/10 text-wa',
                  default => 'bg-ko/10 text-ko',
                };
              @endphp
              <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $badge }}">
                {{ $client->status }}
              </span>
            </td>
            <td class="py-3 px-4 text-mu">{{ $client->meetings_count }}</td>
            <td class="py-3 px-4 text-right">
              <div class="relative inline-block text-left">
                <button type="button" onclick="toggleActionMenu(this)" class="p-1.5 rounded-lg border border-ln bg-sf text-mu hover:text-ink hover:border-ac transition-colors" aria-label="Actions">
                  <i data-lucide="more-vertical" class="w-4 h-4"></i>
                </button>
                <div class="action-menu hidden absolute right-0 mt-1 w-40 bg-sf border border-ln rounded-xl shadow-lg z-30 py-1 text-left">
                  <a href="{{ route('clients.show', $client) }}" class="block px-3.5 py-2 text-xs text-ink hover:bg-bg">Voir</a>
                  @can('manage clients')
                    <a href="{{ route('clients.edit', $client) }}" class="block px-3.5 py-2 text-xs text-ink hover:bg-bg">Modifier</a>
                  @endcan
                  @can('deactivate clients')
                    <form method="POST" action="{{ route('clients.toggle-status', $client) }}">
                      @csrf
                      @method('PATCH')
                      <button type="submit" class="w-full text-left px-3.5 py-2 text-xs hover:bg-bg {{ $client->isActive() ? 'text-ko' : 'text-ok' }}">
                        {{ $client->isActive() ? 'Désactiver' : 'Réactiver' }}
                      </button>
                    </form>
                  @endcan
                  @role('Admin')
                    <form method="POST" action="{{ route('clients.destroy', $client) }}" onsubmit="return confirm('Supprimer ce client ?')">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="w-full text-left px-3.5 py-2 text-xs text-ko hover:bg-bg">Supprimer</button>
                    </form>
                  @endrole
                </div>
              </div>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="9" class="py-8 px-4 text-center text-mu">Aucun client trouvé pour ces critères.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

<div>
  {{ $clients->links() }}
</div>
@endsection
