@php
  $unreadNotificationsCount = auth()->check()
    ? \App\Models\AppNotification::where('user_id', auth()->id())->whereNull('read_at')->count()
    : 0;
@endphp

<aside class="sticky top-0 z-20 border-b md:border-b-0 md:border-r border-ln bg-sf md:w-56 md:h-screen md:flex md:flex-col shrink-0">
  <div class="flex items-center justify-between md:justify-start gap-2 px-4 h-14 border-b border-ln font-semibold">
    <div class="flex items-center gap-2">
      <span class="w-8 h-8 rounded bg-white ring-1 ring-ln flex items-center justify-center overflow-hidden shrink-0 p-0.5">
        <img src="{{ asset('logo.png') }}" alt="YASRA TEX" class="w-full h-full object-contain">
      </span>
      <span class="tracking-wide">YASRA TEX</span>
    </div>

    @auth
      <button type="button" onclick="document.getElementById('mobile-menu').classList.toggle('hidden')" class="md:hidden p-2 rounded-lg border border-ln text-ink hover:border-ac" aria-label="Menu">
        <i data-lucide="menu" class="w-5 h-5"></i>
      </button>
    @endauth
  </div>

  <!-- Desktop Sidebar Nav -->
  <nav class="hidden md:flex md:flex-col gap-1 p-2">
    @can('view dashboard')
      <a href="{{ route('home') }}"
         class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium whitespace-nowrap transition-colors {{ request()->routeIs('home') ? 'on' : 'text-mu hover:bg-bg hover:text-ink' }}">
        <i data-lucide="layout-dashboard" class="w-4 h-4 shrink-0"></i>
        <span>Tableau de bord</span>
      </a>
    @endcan

    @can('manage clients')
      <a href="{{ route('clients.index') }}"
         class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium whitespace-nowrap transition-colors {{ request()->routeIs('clients.*') ? 'on' : 'text-mu hover:bg-bg hover:text-ink' }}">
        <i data-lucide="building-2" class="w-4 h-4 shrink-0"></i>
        <span>Clients</span>
      </a>
    @endcan

    @can('manage employees')
      <a href="{{ route('employees.index') }}"
         class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium whitespace-nowrap transition-colors {{ request()->routeIs('employees.*') ? 'on' : 'text-mu hover:bg-bg hover:text-ink' }}">
        <i data-lucide="id-card" class="w-4 h-4 shrink-0"></i>
        <span>Employés</span>
      </a>
    @endcan

    @can('view reports')
      <a href="{{ route('reports.index') }}"
         class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium whitespace-nowrap transition-colors {{ request()->routeIs('reports.*') ? 'on' : 'text-mu hover:bg-bg hover:text-ink' }}">
        <i data-lucide="file-text" class="w-4 h-4 shrink-0"></i>
        <span>Rapports</span>
      </a>
    @endcan

    <a href="{{ route('notes.index') }}"
       class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium whitespace-nowrap transition-colors {{ request()->routeIs('notes.*') ? 'on' : 'text-mu hover:bg-bg hover:text-ink' }}">
      <i data-lucide="megaphone" class="w-4 h-4 shrink-0"></i>
      <span>Notes générales</span>
    </a>

    @can('manage users')
      <a href="{{ route('users.index') }}"
         class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium whitespace-nowrap transition-colors {{ request()->routeIs('users.*') ? 'on' : 'text-mu hover:bg-bg hover:text-ink' }}">
        <i data-lucide="users" class="w-4 h-4 shrink-0"></i>
        <span>Utilisateurs</span>
      </a>
    @endcan

    @role('Admin')
      <a href="{{ route('roles.index') }}"
         class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium whitespace-nowrap transition-colors {{ request()->routeIs('roles.*') ? 'on' : 'text-mu hover:bg-bg hover:text-ink' }}">
        <i data-lucide="shield-check" class="w-4 h-4 shrink-0"></i>
        <span>Rôles & Permissions</span>
      </a>
    @endrole
  </nav>

  @auth
    <div class="hidden md:flex mt-auto flex-col gap-2 p-3 border-t border-ln">
      <a href="{{ route('account.password.edit') }}"
         class="flex items-center gap-2 px-2 py-1.5 rounded-lg text-xs text-mu hover:bg-bg hover:text-ink {{ request()->routeIs('account.password.*') ? 'bg-bg text-ink font-medium' : '' }}">
        <i data-lucide="key-round" class="w-4 h-4 shrink-0"></i>
        <span>Changer mon mot de passe</span>
      </a>
      <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="btn w-full text-xs py-1.5 justify-start text-ko border-ln hover:border-ko">
          <i data-lucide="log-out" class="w-4 h-4 shrink-0"></i>
          <span>Déconnexion</span>
        </button>
      </form>
    </div>

    <!-- Mobile Collapsible Menu -->
    <div id="mobile-menu" class="hidden md:hidden border-b border-ln bg-sf px-3 py-3 space-y-3">
      <nav class="flex flex-col gap-1">
        @can('view dashboard')
          <a href="{{ route('home') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('home') ? 'on' : 'text-mu hover:bg-bg hover:text-ink' }}">
            <i data-lucide="layout-dashboard" class="w-4 h-4 shrink-0"></i><span>Tableau de bord</span>
          </a>
        @endcan
        @can('manage clients')
          <a href="{{ route('clients.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('clients.*') ? 'on' : 'text-mu hover:bg-bg hover:text-ink' }}">
            <i data-lucide="building-2" class="w-4 h-4 shrink-0"></i><span>Clients</span>
          </a>
        @endcan
        @can('manage employees')
          <a href="{{ route('employees.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('employees.*') ? 'on' : 'text-mu hover:bg-bg hover:text-ink' }}">
            <i data-lucide="id-card" class="w-4 h-4 shrink-0"></i><span>Employés</span>
          </a>
        @endcan
        @can('view reports')
          <a href="{{ route('reports.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('reports.*') ? 'on' : 'text-mu hover:bg-bg hover:text-ink' }}">
            <i data-lucide="file-text" class="w-4 h-4 shrink-0"></i><span>Rapports</span>
          </a>
        @endcan
        <a href="{{ route('notes.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('notes.*') ? 'on' : 'text-mu hover:bg-bg hover:text-ink' }}">
          <i data-lucide="megaphone" class="w-4 h-4 shrink-0"></i><span>Notes générales</span>
        </a>
        @can('manage users')
          <a href="{{ route('users.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('users.*') ? 'on' : 'text-mu hover:bg-bg hover:text-ink' }}">
            <i data-lucide="users" class="w-4 h-4 shrink-0"></i><span>Utilisateurs</span>
          </a>
        @endcan
        @role('Admin')
          <a href="{{ route('roles.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('roles.*') ? 'on' : 'text-mu hover:bg-bg hover:text-ink' }}">
            <i data-lucide="shield-check" class="w-4 h-4 shrink-0"></i><span>Rôles & Permissions</span>
          </a>
        @endrole
      </nav>

      <div class="pt-2 border-t border-ln flex flex-col gap-2">
        <a href="{{ route('account.password.edit') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm text-mu hover:bg-bg hover:text-ink">
          <i data-lucide="key-round" class="w-4 h-4 shrink-0"></i>
          <span>Changer mon mot de passe</span>
        </a>
        <form method="POST" action="{{ route('logout') }}">
          @csrf
          <button type="submit" class="btn w-full text-sm justify-start text-ko border-ln hover:border-ko">
            <i data-lucide="log-out" class="w-4 h-4 shrink-0"></i>
            <span>Déconnexion</span>
          </button>
        </form>
      </div>

      <div class="pt-2 border-t border-ln flex items-center justify-between px-2">
        <div>
          <div class="text-sm font-semibold text-ink">{{ auth()->user()->name }}</div>
          <div class="text-xs text-mu">{{ auth()->user()->role }}</div>
        </div>
        <button type="button" onclick="document.getElementById('mobile-menu').classList.add('hidden'); document.getElementById('notif-panel').classList.toggle('hidden');" class="btn py-1.5 px-2.5 relative" aria-label="Notifications">
          <i data-lucide="bell" class="w-4 h-4"></i>
          @if ($unreadNotificationsCount > 0)
            <span class="inline-flex items-center justify-center px-1.5 py-0.5 text-[10px] font-semibold rounded-full bg-ko text-white">
              {{ $unreadNotificationsCount }}
            </span>
          @endif
        </button>
      </div>
    </div>
  @endauth
</aside>
