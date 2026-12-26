<nav x-data="{ open: false }" class="bg-[#0b1019] border-b-4 border-[#575e6a] shadow-[0_1px_0_#000]">
    <!-- Contenedor principal -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <!-- Logo y menús principales -->
            <div class="flex items-center space-x-8">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('home') }}">
                        <x-application-logo class="block h-9 w-auto fill-current text-gray-800" />
                    </a>
                </div>

                <!-- Menús principales visibles en pantalla grande -->
                <div class="hidden sm:flex space-x-6 items-center">
                    <x-nav-link :href="route('home')" :active="request()->routeIs('home')">Inicio</x-nav-link>
                    

                    @auth
                        @if(auth()->user()->is_admin)
                            <!-- Dropdown Administración -->
                            <div x-data="{ openAdmin: false }" class="relative">
                                <x-nav-link href="#" @click.prevent="openAdmin = !openAdmin" class="cursor-pointer flex items-center gap-2">
                                    Administración
                                    <svg :class="{'rotate-180': openAdmin}" class="w-4 h-4 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </x-nav-link>

                                <div x-show="openAdmin" @click.outside="openAdmin = false" x-transition class="metal-panel absolute z-50 mt-2 w-56 rounded-lg p-1 text-sm font-bold text-gray-100">
                                    <a href="{{ route('posts.index') }}" class="block rounded px-3 py-2 hover:bg-white/10">Personajes</a>
                                    <a href="{{ route('posts.create') }}" class="block rounded px-3 py-2 hover:bg-white/10">Crear personaje</a>
                                    <a href="{{ route('personajes.especiales') }}" class="block rounded px-3 py-2 hover:bg-white/10">Personajes especiales</a>
                                    <a href="{{ route('news.index') }}" class="block rounded px-3 py-2 hover:bg-white/10">Ciudades</a>
                                    <a href="{{ route('news.create') }}" class="block rounded px-3 py-2 hover:bg-white/10">Crear ciudad</a>
                                    <a href="{{ route('admin.anuncios') }}" class="block rounded px-3 py-2 hover:bg-white/10">Anuncios</a>
                                    <a href="{{ route('admin.reset') }}" class="block rounded px-3 py-2 text-red-300 hover:bg-white/10">Reset del juego</a>
                                </div>
                            </div>
                        @endif
                    @endauth
                </div>
            </div>

            <!-- Usuario y hamburguesa -->
            <div class="flex items-center space-x-4">
                @auth
                    <x-dropdown align="right" width="48">
                        <x-slot name="trigger">
                            <button class="flex items-center px-3 py-2 text-sm font-medium text-gray-200 hover:text-white">
                                {{ Auth::user()->name }}
                                <svg class="ml-2 w-4 h-4 fill-current" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" /></svg>
                            </button>
                        </x-slot>
                        <x-slot name="content">
                            <x-dropdown-link :href="route('profile.edit')">Perfil</x-dropdown-link>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">
                                    Cerrar Sesión
                                </x-dropdown-link>
                            </form>
                        </x-slot>
                    </x-dropdown>
                @else
                    <x-nav-link :href="route('login')">Iniciar Sesión</x-nav-link>
                    <x-nav-link :href="route('register')">Crear Cuenta</x-nav-link>
                @endauth

                <!-- Botón hamburguesa -->
                <div class="sm:hidden">
                    <button @click="open = !open" class="p-2 rounded-md text-gray-200 hover:text-white hover:bg-white/10">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path :class="{'hidden': open, 'inline-flex': !open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                            <path :class="{'hidden': !open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Menú responsive -->
    <div :class="{'block': open, 'hidden': !open}" class="sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('home')">Inicio</x-responsive-nav-link>

            @auth
                @if(auth()->user()->is_admin)
                <!-- Administración en móvil: siempre visible (el desplegable tenía el texto oscuro sobre fondo oscuro y no se veía) -->
                <div class="border-t border-gray-600 mt-2 pt-2">
                    <p class="px-4 pt-1 pb-1 text-xs font-bold uppercase tracking-wide text-yellow-400">Administración</p>
                    <x-responsive-nav-link :href="route('posts.index')" :active="request()->routeIs('posts.index')">Personajes</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('posts.create')" :active="request()->routeIs('posts.create')">Crear personaje</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('personajes.especiales')" :active="request()->routeIs('personajes.especiales')">Personajes especiales</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('news.index')" :active="request()->routeIs('news.index')">Ciudades</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('news.create')" :active="request()->routeIs('news.create')">Crear ciudad</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('admin.anuncios')" :active="request()->routeIs('admin.anuncios')">Anuncios</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('admin.reset')" :active="request()->routeIs('admin.reset')">Reset del juego</x-responsive-nav-link>
                </div>
                @endif

                <!-- Usuario -->
                <div class="border-t border-gray-600 mt-4 pt-4 px-4">
                    <div class="text-gray-100 font-semibold">{{ Auth::user()->name }}</div>
                    <div class="text-gray-400 text-sm">{{ Auth::user()->email }}</div>
                </div>
                <x-responsive-nav-link :href="route('profile.edit')">Perfil</x-responsive-nav-link>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-responsive-nav-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">Cerrar Sesión</x-responsive-nav-link>
                </form>
            @else
                <x-responsive-nav-link :href="route('login')">Iniciar Sesión</x-responsive-nav-link>
                <x-responsive-nav-link :href="route('register')">Crear Cuenta</x-responsive-nav-link>
            @endauth
        </div>
    </div>
</nav>