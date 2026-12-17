<aside class="sticky top-0 z-20 border-b md:border-b-0 md:border-r border-ln bg-sf md:w-56 md:h-screen md:flex md:flex-col shrink-0">
  <div class="flex items-center justify-between md:justify-start gap-2 px-4 h-14 border-b border-ln font-semibold">
    <div class="flex items-center gap-2">
      <span class="w-8 h-8 rounded bg-white ring-1 ring-ln flex items-center justify-center overflow-hidden shrink-0 p-0.5">
        <img src="{{ asset('logo.png') }}" alt="YASRA TEX" class="w-full h-full object-contain">
      </span>
      <span class="tracking-wide">YASRA TEX</span>
    </div>
    @auth
      <form method="POST" action="{{ route('logout') }}" class="md:hidden">
        @csrf
        <button type="submit" class="btn text-xs py-1 px-2" title="Déconnexion">
          <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
          <span>Déconnexion</span>
        </button>
      </form>
    @endauth
  </div>

  <nav class="flex md:flex-col gap-1 p-2 overflow-x-auto no-scrollbar">
    @can('view dashboard')
      <a href="{{ route('home') }}"
         class="shrink-0 flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium whitespace-nowrap transition-colors {{ request()->routeIs('home') ? 'on' : 'text-mu hover:bg-bg hover:text-ink' }}">
        <i data-lucide="layout-dashboard" class="w-4 h-4 shrink-0"></i>
        <span>Tableau de bord</span>
      </a>
    @endcan

    @can('manage clients')
      <a href="{{ route('clients.index') }}"
         class="shrink-0 flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium whitespace-nowrap transition-colors {{ request()->routeIs('clients.*') ? 'on' : 'text-mu hover:bg-bg hover:text-ink' }}">
        <i data-lucide="building-2" class="w-4 h-4 shrink-0"></i>
        <span>Clients</span>
      </a>
    @endcan

    @can('manage employees')
      <a href="{{ route('employees.index') }}"
         class="shrink-0 flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium whitespace-nowrap transition-colors {{ request()->routeIs('employees.*') ? 'on' : 'text-mu hover:bg-bg hover:text-ink' }}">
        <i data-lucide="id-card" class="w-4 h-4 shrink-0"></i>
        <span>Employés</span>
      </a>
    @endcan

    @can('view reports')
      <a href="{{ route('reports.index') }}"
         class="shrink-0 flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium whitespace-nowrap transition-colors {{ request()->routeIs('reports.*') ? 'on' : 'text-mu hover:bg-bg hover:text-ink' }}">
        <i data-lucide="file-text" class="w-4 h-4 shrink-0"></i>
        <span>Rapports</span>
      </a>
    @endcan

    @can('manage users')
      <a href="{{ route('users.index') }}"
         class="shrink-0 flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium whitespace-nowrap transition-colors {{ request()->routeIs('users.*') ? 'on' : 'text-mu hover:bg-bg hover:text-ink' }}">
        <i data-lucide="users" class="w-4 h-4 shrink-0"></i>
        <span>Utilisateurs</span>
      </a>
    @endcan

    @role('Admin')
      <a href="{{ route('roles.index') }}"
         class="shrink-0 flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium whitespace-nowrap transition-colors {{ request()->routeIs('roles.*') ? 'on' : 'text-mu hover:bg-bg hover:text-ink' }}">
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
  @endauth
</aside>
