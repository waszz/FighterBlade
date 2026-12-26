{{-- Cartel "Te estás recuperando" con cuenta regresiva. Va dentro de un x-data que tenga `recup` (segundos). --}}
<div x-show="recup > 0" x-cloak
     class="metal-caja border-amber-500 w-full max-w-xl mx-auto px-3 py-2 rounded-lg text-center font-bold text-yellow-200">
    ⏳ Te estás recuperando:
    <span class="text-white" x-text="String(Math.floor(recup / 60)).padStart(2, '0') + ':' + String(recup % 60).padStart(2, '0')"></span>
    <span class="block text-xs font-normal text-yellow-300/80">Podés recuperarte ya con oro desde el panel de tu personaje.</span>
</div>
