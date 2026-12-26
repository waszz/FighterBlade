<?php

namespace App\Models;

use App\Models\Personaje;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Clan extends Model
{
    use HasFactory;

    protected $fillable = ['nombre', 'tag', 'imagen', 'fundador_id', 'prestigio'];

    public function fundador()
    {
        return $this->belongsTo(User::class, 'fundador_id');
    }

    public function personajes()
    {
        return $this->hasMany(Personaje::class);
    }

    // Sus datos para una fila de x-ranking
    public function filaRanking(bool $yo = false): array
    {
        return [
            'id' => $this->id, 'nombre' => $this->nombre, 'foto' => $this->imagen, 'tag' => $this->tag, 'clase' => '', 'marca' => '', 'yo' => $yo,
            'dato' => new \Illuminate\Support\HtmlString('<span class="text-yellow-300">' . number_format((int) $this->prestigio, 0, ',', '.') . ' de prestigio</span>'),
        ];
    }
}
