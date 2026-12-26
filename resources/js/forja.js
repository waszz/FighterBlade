// Animación de la Herrería: la luz se junta sobre la pieza y después sale bien (estalla la luz), falla (se apaga) o se rompe (vuela en pedazos).
// En la fusión las 3 piezas giran y se juntan en una esfera por la que van pasando los poderes; si sale, se abre y muestra el que tocó.
// La dispara App\Livewire\Forja cuando el resultado ya está guardado: cerrarla antes no cambia nada. Los estilos están en app.css (.forja-…)
import { sonar } from './sonido';

const COLORES = [[100, '#ffd700'], [75, '#ff6a00'], [50, '#a855f7'], [25, '#38bdf8'], [0, '#ffb347']];
const CARGA = 1500; // ms juntando luz
const CARGA_FUSION = 2200; // igual que --carga en .forja-fusion (app.css)
const VISTA_PODER = 6000; // más tiempo, para leer qué hace el poder
const VISTA = { exito: 2600, fallo: 2000, roto: 3200 }; // ms mostrando el resultado antes de cerrarse sola
let cerrarActual = null;

const azar = (min, max) => min + Math.random() * (max - min);
const crear = (clase, padre, texto = '') => {
    const el = document.createElement('div');
    el.className = clase;
    el.textContent = texto;
    padre.append(el);
    return el;
};
const chispas = (padre, clase, cuantas, lejos) => {
    for (let i = 0; i < cuantas; i++) {
        const c = crear(`forja-chispa ${clase}`, padre);
        const angulo = (i / cuantas) * Math.PI * 2 + azar(-0.2, 0.2);
        const largo = azar(lejos * 0.55, lejos);
        c.style.setProperty('--x', `${Math.cos(angulo) * largo}px`);
        c.style.setProperty('--y', `${Math.sin(angulo) * largo}px`);
        c.style.setProperty('--t', `${azar(3, 8)}px`);
        c.style.animationDelay = `${azar(0, clase === 'entra' ? 0.9 : 0.12)}s`;
    }
};

// Los poderes pasan por la esfera. Devuelve una función para frenarlos
const pasarPoderes = (orbe, iconos) => {
    if (! iconos.length) return () => {};
    const imagenes = iconos.map((src) => {
        const img = document.createElement('img');
        img.src = src;
        img.alt = '';
        orbe.append(img);
        return img;
    });
    let i = 0;
    const pasar = () => {
        imagenes[i % imagenes.length].classList.remove('visible');
        imagenes[++i % imagenes.length].classList.add('visible');
    };
    pasar();
    const reloj = setInterval(pasar, 110);
    return () => clearInterval(reloj);
};
const mostrarPoderes = (escena, poderes) => {
    const fila = crear('forja-poderes', escena);
    poderes.forEach(({ nombre, descripcion, icono }, i) => {
        const poder = crear('forja-poder', fila);
        poder.style.animationDelay = `${i * 0.25}s`;
        const marco = crear('forja-poder-icono', poder, icono ? '' : nombre.slice(0, 2));
        if (icono) {
            const img = document.createElement('img');
            img.src = icono;
            img.alt = '';
            marco.append(img);
        }
        crear('forja-poder-nombre', poder, nombre);
        crear('forja-poder-texto', poder, descripcion ?? '');
    });
};

// Corta la pieza en triángulos desde un punto cerca del centro: cada pedazo es una copia recortada que sale volando
const romper = (piezas) => {
    const copia = piezas.innerHTML;
    const [cx, cy] = [azar(42, 58), azar(42, 58)];
    const borde = [[-12, -12], [22, -12], [55, -12], [112, -12], [112, 30], [112, 66], [112, 112], [70, 112], [34, 112], [-12, 112], [-12, 68], [-12, 28]];
    piezas.innerHTML = '';
    borde.forEach(([x, y], i) => {
        const [x2, y2] = borde[(i + 1) % borde.length];
        const [mx, my] = [(x + x2) / 2 - cx, (y + y2) / 2 - cy];
        const p = crear('forja-pedazo', piezas);
        p.innerHTML = copia;
        p.style.clipPath = `polygon(${cx}% ${cy}%, ${x}% ${y}%, ${x2}% ${y2}%)`;
        p.style.setProperty('--x', `${mx * azar(2, 3.4)}px`);
        p.style.setProperty('--y', `${my * azar(1.6, 2.6) - 40}px`);
        p.style.setProperty('--g', `${azar(-260, 260)}deg`);
    });
};

window.addEventListener('forja-animacion', ({ detail }) => {
    cerrarActual?.();
    if (localStorage.getItem('forja-animacion') === '0' || matchMedia('(prefers-reduced-motion: reduce)').matches) {
        sonar(detail.resultado); // sin animación queda solo el sonido del resultado
        return;
    }

    const { resultado, titulo, mensaje, antes, despues, forja, fusion } = detail;
    document.activeElement?.blur(); // que Enter o espacio no vuelvan a forjar por detrás

    const capa = crear('forja-capa', document.body);
    capa.style.setProperty('--luz', fusion ? '#c084fc' : '#ffb347');
    const escena = crear('forja-escena', capa);
    crear('forja-rayos', escena);
    crear('forja-haz', escena);
    crear('forja-circulo', escena);
    crear('forja-onda', escena);
    const piezas = crear('forja-piezas', escena);
    piezas.innerHTML = antes;
    let frenarPoderes = () => {};
    let orbe = null;
    if (fusion) {
        capa.classList.add('forja-fusion');
        orbe = crear('forja-orbe', escena);
        frenarPoderes = pasarPoderes(orbe, fusion.pasan);
        fusion.tocaron.forEach(({ icono }) => { if (icono) new Image().src = icono; }); // para que ya esté cargado al abrirse
    }
    chispas(escena, 'entra', 26, 260);
    const cartel = crear('forja-cartel', capa);
    cartel.setAttribute('role', 'status');
    crear('forja-destello', capa);

    const callarCarga = sonar(fusion ? 'fusion' : 'carga');
    let reloj;
    let mostrado = false;
    const cerrar = () => {
        clearTimeout(reloj);
        frenarPoderes();
        callarCarga();
        document.removeEventListener('keydown', tecla);
        cerrarActual = null;
        capa.classList.add('forja-fuera');
        setTimeout(() => capa.remove(), 250);
    };
    const mostrar = () => {
        clearTimeout(reloj);
        mostrado = true;
        frenarPoderes();
        orbe?.remove();
        callarCarga();
        sonar(resultado);
        escena.querySelectorAll('.entra').forEach((c) => c.remove());
        if (resultado === 'exito' && ! fusion) capa.style.setProperty('--luz', COLORES.find(([desde]) => forja >= desde)[1]);
        if (resultado === 'roto') {
            capa.style.setProperty('--luz', '#ef4444');
            romper(piezas);
        } else {
            piezas.innerHTML = despues;
        }
        const tocaron = fusion?.tocaron ?? [];
        if (tocaron.length) mostrarPoderes(escena, tocaron);
        if (resultado !== 'fallo') chispas(escena, 'sale', resultado === 'exito' ? 34 : 22, 300);
        crear('forja-titulo', cartel, titulo);
        crear('forja-mensaje', cartel, mensaje);
        crear('forja-seguir', cartel, 'Tocá para seguir');
        capa.classList.add(`forja-${resultado}`);
        reloj = setTimeout(cerrar, tocaron.length ? VISTA_PODER : VISTA[resultado]);
    };
    const avanzar = () => (mostrado ? cerrar() : mostrar());
    const tecla = (e) => {
        if (['Escape', 'Enter', ' '].includes(e.key)) {
            e.preventDefault();
            avanzar();
        }
    };

    cerrarActual = cerrar;
    capa.addEventListener('click', avanzar);
    document.addEventListener('keydown', tecla);
    reloj = setTimeout(mostrar, fusion ? CARGA_FUSION : CARGA);
});
