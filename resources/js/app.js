import './bootstrap';
import './forja';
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
