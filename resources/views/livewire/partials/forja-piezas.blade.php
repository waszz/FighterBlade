{{-- Las piezas que muestra la animación de la Herrería (resources/js/forja.js): 1 al forjar, las 3 del set al fusionar --}}
@foreach ($piezas as $pieza)
    <x-marco-parte :tipo="$pieza->tipo" :forja="$pieza->forja" :rareza="$pieza->rareza" :nivel="$pieza->nivel" :class="count($piezas) > 1 ? 'w-20 h-20 sm:w-28 sm:h-28' : 'w-40 h-40'">
        <img src="{{ asset('storage/posts/' . $pieza->imagen) }}" alt="{{ $pieza->nombre }}">
    </x-marco-parte>
@endforeach
