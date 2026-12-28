@props(['dibujo', 'mini' => false])
{{-- Las alas de x-heroe (App\Support\Cosmeticos, tipo "alas") --}}
<picture class="contents">
    <source media="(prefers-reduced-motion: reduce)" srcset="{{ asset("storage/alas/{$dibujo}-quieta.webp") }}">
    <img src="{{ asset("storage/alas/{$dibujo}" . ($mini ? '-mini' : '') . '.webp') }}" alt="" aria-hidden="true" loading="lazy" class="heroe-alas">
</picture>
