<?php
namespace App\Livewire;

use App\Models\Post;
use Livewire\Component;
use Livewire\WithPagination;

class MostrarPosts extends Component
{
    use WithPagination;

    public $search = '';  // Propiedad para la búsqueda
    public $categoria = ''; // Propiedad para la categoría
    public $isAdmin = false; // Verificar si el usuario es admin
    public $nivelSeleccionado = '';

    protected $listeners = ['eliminarPost'];

    public function mount($categoria = null)
    {
        $this->categoria = $categoria;  // Establecer la categoría desde la URL
        $this->isAdmin = auth()->user() && auth()->user()->role === 'admin';  // Verificar si el usuario es admin
    }

    // Al cambiar la búsqueda o el nivel se vuelve a la primera página
    public function updated($propiedad)
    {
        if (in_array($propiedad, ['search', 'nivelSeleccionado'], true)) {
            $this->resetPage();
        }
    }

    public function eliminarPost(Post $id)
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        $id->delete();
        $this->dispatch('success', ['message' => "Eliminaste a {$id->titulo}."]);
    }

   public function render()
{
    // Los rivales de misión y el enemigo de bienvenida están en Personajes especiales.
    // Los admins ven todos los sets (los haya creado quien sea); si no, solo los propios
    $posts = Post::query()
        ->when(! auth()->user()->isAdmin(), fn ($query) => $query->where('user_id', auth()->id()))
        ->where('titulo', 'like', '%' . $this->search . '%')
        ->when($this->categoria, function($query) {
            $query->where('categoria', $this->categoria);
        })
        ->when($this->nivelSeleccionado, function($query) {
            $query->where('nivel', $this->nivelSeleccionado);
        })
        ->latest()
        ->paginate(24);

    return view('livewire.mostrar-posts', [
        'posts' => $posts
    ])->layout('layouts.app');
}
}
