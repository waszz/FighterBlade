// Sonidos del juego, hechos en el momento con Web Audio (sin archivos). Se prenden y apagan con el parlante de arriba (x-boton-sonido)
const CLAVE = 'sonido';
let ctx = null;

export const sonidoActivo = () => localStorage.getItem(CLAVE) !== '0';

const contexto = () => {
    const Audio = window.AudioContext || window.webkitAudioContext;
    if (! ctx && Audio) ctx = new Audio();
    if (ctx?.state === 'suspended') ctx.resume();
    return ctx;
};
// iPhone solo deja sonar si el audio se abrió con un toque
['pointerdown', 'keydown'].forEach((e) => document.addEventListener(e, () => sonidoActivo() && contexto(), { passive: true }));

// Una nota: arranca de golpe y se apaga. hasta: la frecuencia a la que se desliza
const nota = (c, sale, cuando, { de, hasta = de, dura, fuerza, tipo = 'sine' }) => {
    const o = c.createOscillator();
    const g = c.createGain();
    o.type = tipo;
    o.frequency.setValueAtTime(de, cuando);
    o.frequency.exponentialRampToValueAtTime(hasta, cuando + dura);
    g.gain.setValueAtTime(0.0001, cuando);
    g.gain.exponentialRampToValueAtTime(fuerza, cuando + 0.006);
    g.gain.exponentialRampToValueAtTime(0.0001, cuando + dura);
    o.connect(g).connect(sale);
    o.start(cuando);
    o.stop(cuando + dura + 0.02);
};
const ruido = (c, sale, cuando, { de, hasta, dura, fuerza, filtro = 'lowpass', crece = false }) => {
    const muestra = c.createBuffer(1, Math.ceil(c.sampleRate * dura), c.sampleRate);
    const datos = muestra.getChannelData(0);
    for (let i = 0; i < datos.length; i++) datos[i] = Math.random() * 2 - 1;
    const r = c.createBufferSource();
    const f = c.createBiquadFilter();
    const g = c.createGain();
    r.buffer = muestra;
    f.type = filtro;
    f.frequency.setValueAtTime(de, cuando);
    f.frequency.exponentialRampToValueAtTime(hasta, cuando + dura);
    g.gain.setValueAtTime(crece ? 0.0001 : fuerza, cuando);
    g.gain.exponentialRampToValueAtTime(crece ? fuerza : 0.0001, cuando + dura);
    r.connect(f).connect(g).connect(sale);
    r.start(cuando);
};
const martillo = (c, sale, cuando, fuerza) => {
    ruido(c, sale, cuando, { de: 6000, hasta: 1500, dura: 0.05, fuerza: fuerza * 0.8 });
    nota(c, sale, cuando, { de: 190, hasta: 70, dura: 0.12, fuerza });
    [1180, 1890, 2710, 3950].forEach((hz, i) => nota(c, sale, cuando, { de: hz, dura: 0.55 - i * 0.1, fuerza: fuerza * (0.32 - i * 0.06) }));
};

export const SONIDOS = {
    // Dura lo mismo que la carga de luz (1,5 s): zumbido que sube y tres martillazos
    carga(c, sale, t) {
        nota(c, sale, t, { de: 90, hasta: 150, dura: 1.5, fuerza: 0.12, tipo: 'triangle' });
        ruido(c, sale, t, { de: 300, hasta: 5000, dura: 1.5, fuerza: 0.12, filtro: 'bandpass', crece: true });
        [0.15, 0.6, 1.05].forEach((s, i) => martillo(c, sale, t + s, 0.32 + i * 0.07));
    },
    // Fusión (2,2 s): un coro que sube, campanitas cada vez más seguidas y el golpe de las piezas al juntarse
    fusion(c, sale, t) {
        [110, 165, 220].forEach((hz) => nota(c, sale, t, { de: hz, hasta: hz * 2, dura: 2.2, fuerza: 0.09, tipo: 'triangle' }));
        ruido(c, sale, t, { de: 400, hasta: 7000, dura: 2.1, fuerza: 0.1, filtro: 'bandpass', crece: true });
        for (let i = 0, s = 0; s < 1.95; i++, s += Math.max(0.06, 0.2 - i * 0.01)) {
            nota(c, sale, t + s, { de: [523, 622, 784, 932][i % 4] * (1 + Math.floor(i / 4) * 0.25), dura: 0.22, fuerza: 0.07 });
        }
        nota(c, sale, t + 2, { de: 160, hasta: 45, dura: 0.35, fuerza: 0.4 });
    },
    exito(c, sale, t) {
        ruido(c, sale, t, { de: 9000, hasta: 1200, dura: 0.5, fuerza: 0.16 });
        [523, 659, 784, 1047, 1568].forEach((hz, i) => {
            nota(c, sale, t + i * 0.08, { de: hz, dura: 1.1, fuerza: 0.2 });
            nota(c, sale, t + i * 0.08, { de: hz * 2.01, dura: 0.6, fuerza: 0.05 });
        });
    },
    fallo(c, sale, t) {
        ruido(c, sale, t, { de: 2500, hasta: 200, dura: 0.6, fuerza: 0.18 });
        nota(c, sale, t, { de: 330, hasta: 110, dura: 0.6, fuerza: 0.22, tipo: 'triangle' });
    },
    roto(c, sale, t) {
        nota(c, sale, t, { de: 130, hasta: 32, dura: 0.7, fuerza: 0.55 });
        ruido(c, sale, t, { de: 7000, hasta: 250, dura: 0.55, fuerza: 0.45 });
        for (let i = 0; i < 16; i++) { // los pedazos cayendo
            nota(c, sale, t + 0.05 + Math.random() * 0.8, { de: 1800 + Math.random() * 4200, dura: 0.08 + Math.random() * 0.2, fuerza: 0.05 + Math.random() * 0.06 });
        }
    },
};

// Devuelve una función para cortarlo
export const sonar = (cual) => {
    const c = sonidoActivo() ? contexto() : null;
    if (! c) return () => {};
    const salida = c.createGain();
    salida.gain.value = 0.6;
    salida.connect(c.destination);
    SONIDOS[cual](c, salida, c.currentTime + 0.02);
    return () => salida.gain.setTargetAtTime(0, c.currentTime, 0.03);
};

window.sonidoJuego = {
    activo: sonidoActivo,
    alternar() {
        localStorage.setItem(CLAVE, sonidoActivo() ? '0' : '1');
        window.dispatchEvent(new CustomEvent('sonido-cambio'));
        if (sonidoActivo()) sonar('exito'); // para escuchar que quedó prendido
    },
};
