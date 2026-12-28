<x-admin titulo="Reset del juego" icono="forja" descripcion="Todos los jugadores vuelven a empezar desde el nivel 1. De lo que tienen, solo conservan sus esmeraldas.">
    <div class="grid grid-cols-3 gap-2 text-center">
        @foreach ([['Personajes', $cantidad], ['Nivel más alto', $nivelMax], ['Esmeraldas en total', $esmeraldas]] as [$nombre, $valor])
            <div class="metal-caja rounded-lg p-2"><b class="block text-xl text-yellow-300">{{ number_format($valor, 0, ',', '.') }}</b><span class="text-xs text-gray-300">{{ $nombre }}</span></div>
        @endforeach
    </div>

    <div class="grid gap-3 sm:grid-cols-2">
        <section class="metal-panel rounded-xl border-green-600 p-4">
            <h2 class="mb-2 font-extrabold text-green-400">Se conserva</h2>
            <ul class="list-disc space-y-1 pl-5 text-sm text-gray-200">
                <li><b>Las esmeraldas de cada jugador</b></li>
                <li><b>Los cosméticos que compró</b>: auras, alas y capas, efectos de chat, de nombre y de ranking (también los puestos)</li>
                <li><b>Los campeones</b> del ranking (los que llegaron al nivel 100)</li>
                <li>Su cuenta y el nombre de su personaje</li>
                <li>Sets, ciudades, misiones, torre, anuncios y calendario</li>
                <li>Los bots, con su nivel y sus partes (no aparecen en los rankings)</li>
            </ul>
        </section>
        <section class="metal-panel rounded-xl border-red-600 p-4">
            <h2 class="mb-2 font-extrabold text-red-400">Se borra</h2>
            <ul class="list-disc space-y-1 pl-5 text-sm text-gray-200">
                <li>Nivel, experiencia y poder entrenado</li>
                <li>Oro, también el del banco, y gemas</li>
                <li>Inventario completo (también las mascotas) y mercado</li>
                <li>Avance en misiones, torre, mazmorra y pase (también el premium comprado)</li>
                <li><b>Todos los rankings</b>: nivel, PvP, expedición, misiones, torre y clanes (menos campeones)</li>
                <li><b>El set de cada jugador</b>: al entrar elige de nuevo un set inicial</li>
                <li>Clanes, torneos, peleas, avisos y chat</li>
            </ul>
        </section>
    </div>

    <section class="metal-panel rounded-xl border-red-600 p-4 text-center">
        <p class="text-sm text-gray-200">Antes de borrar se guarda un respaldo, por si te arrepentís. Cada jugador recibe otra vez el cofre de bienvenida.</p>
        <label class="mx-auto mt-3 block max-w-xs">
            <span class="admin-etiqueta">Escribí {{ \App\Livewire\AdminReset::PALABRA }} para confirmar</span>
            <input type="text" wire:model="confirmacion" autocomplete="off" class="admin-campo text-center uppercase">
            @error('confirmacion') <span class="text-sm font-bold text-red-400">{{ $message }}</span> @enderror
        </label>
        <div class="mt-3">
            <x-confirmar titulo="¿Resetear el juego?" texto="Todos los jugadores vuelven al nivel 1 y conservan solo sus esmeraldas y sus cosméticos." accion="resetear" boton="Resetear">
                <button type="button" wire:loading.attr="disabled" class="boton-metal boton-rojo !px-8">Resetear el juego</button>
            </x-confirmar>
        </div>
        <p wire:loading wire:target="resetear, restaurar" class="mt-3 text-sm font-bold text-yellow-300">Trabajando, no cierres la página…</p>
    </section>

    @if ($respaldos)
        <section class="metal-panel rounded-xl p-4">
            <h2 class="admin-titulo !mb-1">Respaldos</h2>
            <p class="mb-3 text-sm text-gray-300">Restaurar deja a los jugadores como estaban en esa fecha: se pierde lo que hayan jugado después. También pide escribir {{ \App\Livewire\AdminReset::PALABRA }} arriba.</p>
            <div class="space-y-2">
                @foreach ($respaldos as $archivo => $fecha)
                    <div wire:key="{{ $archivo }}" class="flex flex-wrap items-center justify-between gap-2 rounded border border-black bg-black/40 px-3 py-2 text-sm">
                        <span>{{ $fecha->setTimezone(\App\Support\PaseBatalla::ZONA_HORARIA)->format('d/m/Y H:i') }}</span>
                        <x-confirmar titulo="¿Restaurar este respaldo?" texto="Los jugadores vuelven a estar como en esa fecha." accion="restaurar" :parametros="[$archivo]" boton="Restaurar">
                            <button type="button" wire:loading.attr="disabled" class="boton-metal boton-azul !text-xs">Restaurar</button>
                        </x-confirmar>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</x-admin>
