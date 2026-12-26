<?php

namespace App\Models;

use App\Models\Post;
use App\Models\Personaje;
use Illuminate\Database\Eloquent\Model;

class Poder extends Model
{
    protected $table = 'poderes';
    protected $fillable = ['post_id', 'nombre', 'descripcion'];
    protected $casts = [
    'modificadores' => 'array',
];

// Archivo del ícono en public/images/poderes (null si no tiene)
public static function archivoIcono(?string $nombre, ?string $imagen): ?string
{
    $archivo = $imagen ?: \Illuminate\Support\Str::slug(\Illuminate\Support\Str::ascii((string) $nombre), '_') . '.png';

    return is_file(public_path('images/poderes/' . $archivo)) ? $archivo : null;
}

public function posts()
{
    return $this->belongsToMany(Post::class, 'poder_post', 'poder_id', 'post_id');
}



}