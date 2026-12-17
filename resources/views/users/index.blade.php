@extends('layouts.yasratex')

@section('title', 'YASRA TEX – Utilisateurs')
@section('page-title', 'Utilisateurs')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
  <p class="text-sm text-mu">Gestion des comptes et des rôles</p>
  <a href="{{ route('users.create') }}" class="btn btn-p">
    <i data-lucide="user-plus" class="w-4 h-4"></i>
    <span>Nouvel utilisateur</span>
  </a>
</div>

<div class="bg-sf border border-ln rounded-xl overflow-hidden">
  <div class="overflow-x-auto">
    <table class="w-full text-left border-collapse">
      <thead>
        <tr class="border-b border-ln bg-bg text-xs text-mu uppercase">
          <th class="py-3 px-4 font-medium">Nom</th>
          <th class="py-3 px-4 font-medium">Email</th>
          <th class="py-3 px-4 font-medium">Téléphone</th>
          <th class="py-3 px-4 font-medium">Rôle</th>
          <th class="py-3 px-4 font-medium">Statut</th>
          <th class="py-3 px-4 font-medium">Dernière connexion</th>
          <th class="py-3 px-4 font-medium text-right">Actions</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-ln text-sm">
        @forelse ($users as $u)
          <tr class="hover:bg-bg/50">
            <td class="py-3 px-4 font-medium text-ink">{{ $u->name }}</td>
            <td class="py-3 px-4 text-mu">{{ $u->email }}</td>
            <td class="py-3 px-4 text-mu">{{ $u->phone ?? '—' }}</td>
            <td class="py-3 px-4">
              <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-as text-ac">
                {{ $u->role }}
              </span>
            </td>
            <td class="py-3 px-4">
              @if ($u->trashed())
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-bg text-mu">Archivé</span>
              @elseif ($u->isActive())
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-ok/10 text-ok">Actif</span>
              @else
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-ko/10 text-ko">Inactif</span>
              @endif
            </td>
            <td class="py-3 px-4 text-mu text-xs">
              {{ $u->last_login_at ? $u->last_login_at->format('d/m/Y H:i') : 'Jamais' }}
            </td>
            <td class="py-3 px-4 text-right">
              <div class="relative inline-block text-left">
                <button type="button" onclick="toggleActionMenu(this)" class="p-1.5 rounded-lg border border-ln bg-sf text-mu hover:text-ink hover:border-ac transition-colors" aria-label="Actions">
                  <i data-lucide="more-vertical" class="w-4 h-4"></i>
                </button>
                <div class="action-menu hidden absolute right-0 mt-1 w-40 bg-sf border border-ln rounded-xl shadow-lg z-30 py-1 text-left">
                  @if ($u->trashed())
                    <form method="POST" action="{{ route('users.restore', $u->id) }}">
                      @csrf
                      <button type="submit" class="w-full text-left px-3.5 py-2 text-xs text-ok hover:bg-bg">Restaurer</button>
                    </form>
                  @else
                    <a href="{{ route('users.edit', $u) }}" class="block px-3.5 py-2 text-xs text-ink hover:bg-bg">Modifier</a>
                    @if ($u->id !== auth()->id())
                      <form method="POST" action="{{ route('users.toggle-status', $u) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="w-full text-left px-3.5 py-2 text-xs hover:bg-bg {{ $u->isActive() ? 'text-ko' : 'text-ok' }}">
                          {{ $u->isActive() ? 'Désactiver' : 'Réactiver' }}
                        </button>
                      </form>
                      <form method="POST" action="{{ route('users.destroy', $u) }}" onsubmit="return confirm('Supprimer cet utilisateur ?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-full text-left px-3.5 py-2 text-xs text-ko hover:bg-bg">Supprimer</button>
                      </form>
                    @endif
                  @endif
                </div>
              </div>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="7" class="py-6 px-4 text-center text-mu">Aucun utilisateur trouvé.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection
