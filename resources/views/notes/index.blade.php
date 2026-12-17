@extends('layouts.yasratex')

@section('title', 'YASRA TEX – Notes générales')
@section('page-title', 'Notes générales')

@section('content')
@role('Admin')
  <div class="grid lg:grid-cols-3 gap-6">
    <div class="bg-sf border border-ln rounded-xl p-5 h-fit space-y-4">
      <h2 class="font-semibold text-base">Envoyer une note</h2>
      <form method="POST" action="{{ route('notes.store') }}" class="space-y-3">
        @csrf
        <div>
          <label for="target" class="block text-xs font-medium text-mu mb-1">Destinataire *</label>
          <select id="target" name="target" class="inp" required>
            <option value="all">Tous les commerciaux</option>
            @foreach ($commerciales as $c)
              <option value="{{ $c->id }}">{{ $c->name }}</option>
            @endforeach
          </select>
        </div>
        <div>
          <label for="title" class="block text-xs font-medium text-mu mb-1">Titre *</label>
          <input id="title" name="title" type="text" class="inp" required>
        </div>
        <div>
          <label for="body" class="block text-xs font-medium text-mu mb-1">Message *</label>
          <textarea id="body" name="body" rows="4" class="inp" required></textarea>
        </div>
        <button type="submit" class="btn btn-p w-full">Envoyer la note</button>
      </form>
    </div>

    <div class="lg:col-span-2 space-y-4">
      @forelse ($notes as $note)
        @php
          $readCount = $note->recipients->whereNotNull('read_at')->count();
          $totalCount = $note->recipients->count();
        @endphp
        <div class="bg-sf border border-ln rounded-xl p-5 space-y-3">
          <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
              <h3 class="font-semibold text-base text-ink">{{ $note->title }}</h3>
              <div class="text-xs text-mu">Envoyée le {{ $note->created_at->format('d/m/Y H:i') }}</div>
            </div>
            <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $readCount === $totalCount ? 'bg-ok/10 text-ok' : 'bg-wa/10 text-wa' }}">
              Lu par {{ $readCount }} / {{ $totalCount }}
            </span>
          </div>
          <p class="text-sm text-ink whitespace-pre-line">{{ $note->body }}</p>
          <div class="pt-2 border-t border-ln flex flex-wrap gap-2">
            @foreach ($note->recipients as $rec)
              <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs {{ $rec->read_at ? 'bg-ok/10 text-ok' : 'bg-bg text-mu' }}">
                {{ $rec->user->name }}
                @if ($rec->read_at)
                  (lu {{ $rec->read_at->format('d/m H:i') }})
                @else
                  (non lu)
                @endif
              </span>
            @endforeach
          </div>
        </div>
      @empty
        <div class="bg-sf border border-ln rounded-xl p-8 text-center text-mu">Aucune note envoyée.</div>
      @endforelse

      <div>{{ $notes->links() }}</div>
    </div>
  </div>
@else
  <div class="space-y-4 max-w-3xl">
    @forelse ($receivedNotes as $rec)
      <div class="bg-sf border {{ $rec->read_at ? 'border-ln' : 'border-ac' }} rounded-xl p-5 space-y-3">
        <div class="flex flex-wrap items-start justify-between gap-2">
          <div>
            <h3 class="font-semibold text-base text-ink">{{ $rec->note->title }}</h3>
            <div class="text-xs text-mu">De {{ $rec->note->sender->name }} • {{ $rec->created_at->format('d/m/Y H:i') }}</div>
          </div>
          @if ($rec->read_at)
            <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-ok/10 text-ok">Lu le {{ $rec->read_at->format('d/m/Y H:i') }}</span>
          @else
            <form method="POST" action="{{ route('notes.read', $rec->note) }}">
              @csrf
              @method('PATCH')
              <button type="submit" class="btn btn-p text-xs py-1 px-3">Marquer comme lu</button>
            </form>
          @endif
        </div>
        <p class="text-sm text-ink whitespace-pre-line">{{ $rec->note->body }}</p>
      </div>
    @empty
      <div class="bg-sf border border-ln rounded-xl p-8 text-center text-mu">Aucune note reçue.</div>
    @endforelse

    <div>{{ $receivedNotes->links() }}</div>
  </div>
@endrole
@endsection
