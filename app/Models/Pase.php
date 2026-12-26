<?php

namespace App\Models;

use App\Support\PaseBatalla;
use Illuminate\Database\Eloquent\Model;

// Pase de batalla de un personaje en una temporada (reglas y premios en App\Support\PaseBatalla)
class Pase extends Model
{
    protected $fillable = ['personaje_id', 'temporada', 'puntos', 'premium', 'reclamados'];

    protected $casts = ['puntos' => 'integer', 'premium' => 'boolean', 'reclamados' => 'array'];

    protected $attributes = ['puntos' => 0, 'premium' => false];

    public function nivel(): int
    {
        return min(PaseBatalla::NIVELES, intdiv($this->puntos, PaseBatalla::PUNTOS_POR_NIVEL));
    }

    public function reclamado(string $pista, int $nivel): bool
    {
        return in_array($nivel, $this->reclamados[$pista] ?? [], true);
    }

    // Llegó a ese nivel, todavía no lo cobró y (si es de la pista premium) la compró
    public function puedeReclamar(string $pista, int $nivel): bool
    {
        return in_array($pista, PaseBatalla::PISTAS, true) && $nivel >= 1 && $nivel <= $this->nivel()
            && ($pista === 'normal' || $this->premium) && ! $this->reclamado($pista, $nivel);
    }

    // Los premios listos para cobrar: [[pista, nivel], ...]
    public function pendientes(): array
    {
        $lista = [];
        for ($nivel = 1; $nivel <= $this->nivel(); $nivel++) {
            foreach (PaseBatalla::PISTAS as $pista) {
                if ($this->puedeReclamar($pista, $nivel)) {
                    $lista[] = [$pista, $nivel];
                }
            }
        }

        return $lista;
    }
}
