import './bootstrap';
import './forja';
import './equipos';
import './minijuegos';
import './pedidos';
import 'swiper/css';
import 'swiper/css/navigation';
import 'swiper/css/pagination';


// Alpine lo carga y arranca Livewire 3 (@livewireScripts). No importarlo acá:
// con dos copias de Alpine se pisan y deja de existir $wire en los componentes.
import Swiper from 'swiper/bundle';
import Swal from 'sweetalert2';

window.Swal = Swal;
document.addEventListener('DOMContentLoaded', () => {
    new Swiper('.swiper', {
        loop: true,
        pagination: {
            el: '.swiper-pagination',
        },
        navigation: {
            nextEl: '.swiper-button-next',
            prevEl: '.swiper-button-prev',
        },
    });
});

// Marcos 3D de las partes (x-marco-parte): se inclinan hacia el mouse y la luz lo sigue
let marcoInclinado = null;
document.addEventListener('pointermove', (e) => {
    const marco = e.target.closest?.('.marco-parte') ?? null;
    if (marcoInclinado && marcoInclinado !== marco) {
        ['--rx', '--ry', '--lx', '--ly'].forEach((v) => marcoInclinado.style.removeProperty(v));
    }
    marcoInclinado = marco;
    if (!marco) return;
    const r = marco.getBoundingClientRect();
    const x = Math.min(1, Math.max(0, (e.clientX - r.left) / r.width));
    const y = Math.min(1, Math.max(0, (e.clientY - r.top) / r.height));
    marco.style.setProperty('--rx', `${(0.5 - y) * 36}deg`);
    marco.style.setProperty('--ry', `${(x - 0.5) * 36}deg`);
    marco.style.setProperty('--lx', `${x * 100}%`);
    marco.style.setProperty('--ly', `${y * 100}%`);
}, { passive: true });

// La bolsa del inventario llega vacía si no cambió nada (App\Livewire\Inventario::$bolsaDibujada): se deja la que ya está
document.addEventListener('livewire:init', () => {
    Livewire.hook('morph.updating', ({ el, toEl, skip }) => {
        if (el.dataset?.huella && el.dataset.huella === toEl.dataset?.huella && el.childElementCount) skip();
    });
    Livewire.hook('request', ({ options }) => {
        options.headers['X-Conserva-Bolsa'] = '1';
    });
    // Si igual quedó vacía, se pide entera
    Livewire.hook('morphed', ({ el, component }) => {
        const bolsa = el.querySelector?.('.bolsa[data-huella]');
        if (bolsa && !bolsa.childElementCount && bolsa.closest('[wire\\:id]') === component.el) component.$wire.redibujarBolsa();
    });
});

// Inventario: con click derecho, o arrastrando entre la bolsa y el personaje, se equipa y se desequipa.
// data-guardado: un objeto de la bolsa (data-va-en: su ranura); data-ranura: una ranura; data-soltar: el panel donde se suelta
let arrastrado = null;
let moviendoObjeto = false;
const objetoDe = (el) => {
    const nodo = el.closest?.('[data-guardado], [data-ranura][draggable]');
    return nodo && { nodo, accion: nodo.dataset.guardado ? 'equipar' : 'desequipar', valor: nodo.dataset.guardado ?? nodo.dataset.ranura };
};
const moverObjeto = async ({ nodo, accion, valor }) => {
    const componente = window.Livewire?.find(nodo.closest('[wire\\:id]')?.getAttribute('wire:id'));
    if (!componente || moviendoObjeto) return;
    moviendoObjeto = true;
    try {
        await (accion === 'equipar' ? componente.call('equiparRapido', Number(valor)) : componente.call('desequiparRapido', valor));
    } finally {
        moviendoObjeto = false;
    }
};
const terminarArrastre = () => {
    arrastrado = null;
    document.querySelectorAll('.soltar-aca').forEach((el) => el.classList.remove('soltar-aca'));
};
document.addEventListener('contextmenu', (e) => {
    const objeto = objetoDe(e.target);
    if (!objeto) return;
    e.preventDefault();
    // En el celular, mantener apretado también llega acá: ahí no se equipa solo
    if (!e.pointerType || e.pointerType === 'mouse') moverObjeto(objeto);
});
document.addEventListener('dragstart', (e) => {
    const objeto = objetoDe(e.target);
    if (!objeto) return;
    arrastrado = objeto;
    e.dataTransfer.effectAllowed = 'move';
    e.dataTransfer.setData('text/plain', '');
    const marco = objeto.nodo.querySelector('.marco-parte');
    if (marco) e.dataTransfer.setDragImage(marco, marco.offsetWidth / 2, marco.offsetHeight / 2);
    // Se marca dónde va
    document.querySelector(objeto.accion === 'equipar' ? `[data-ranura="${objeto.nodo.dataset.vaEn}"]` : '[data-soltar="desequipar"]')?.classList.add('soltar-aca');
});
document.addEventListener('dragover', (e) => {
    if (arrastrado && e.target.closest?.(`[data-soltar="${arrastrado.accion}"]`)) e.preventDefault();
});
document.addEventListener('drop', (e) => {
    if (!arrastrado || !e.target.closest?.(`[data-soltar="${arrastrado.accion}"]`)) return;
    e.preventDefault();
    moverObjeto(arrastrado);
    terminarArrastre();
});
document.addEventListener('dragend', terminarArrastre);
