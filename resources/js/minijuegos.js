// Sección Actividades: la cuenta regresiva de los trabajos y los minijuegos (resources/views/livewire/minijuegos.blade.php).
// Acá solo se dibuja: cada jugada va al servidor, que tiene la solución y contesta qué pasó
const esperar = (ms) => new Promise((listo) => setTimeout(listo, ms));

document.addEventListener('alpine:init', () => {
    // Cuenta regresiva: al llegar a cero vuelve a pedir la pantalla
    window.Alpine.data('cuentaActividad', (segundos, total = 0) => ({
        s: segundos, fin: Date.now() / 1000 + segundos, reloj: null,
        init() {
            if (segundos <= 0) return;
            this.reloj = setInterval(() => {
                this.s = Math.max(0, Math.ceil(this.fin - Date.now() / 1000));
                if (this.s <= 0) { clearInterval(this.reloj); this.$wire.$refresh(); }
            }, 500);
        },
        destroy() { clearInterval(this.reloj); },
        get texto() { return [this.s / 3600, this.s % 3600 / 60, this.s % 60].map((n) => String(Math.floor(n)).padStart(2, '0')).join(':'); },
        get avance() { return total ? Math.min(100, 100 - this.s / total * 100) : 0; },
    }));

    window.Alpine.data('minijuego', (vista) => ({
        v: vista, final: null, ocupado: false, dicho: '',
        // memoria
        fuera: {},
        // ganzúas
        angulo: 90, giro: 0, movida: null,
        // reflejos
        empieza: 0, marca: 0, cuadro: null, golpe: null, tarde: false,
        // runas
        prueba: [],

        init() { if (vista?.juego === 'reflejos') this.correr(); },
        destroy() { cancelAnimationFrame(this.cuadro); },

        async jugar(valor) {
            if (this.ocupado || this.final) return null;
            this.ocupado = true;
            try {
                const jugada = await this.$wire.jugar(valor);
                if (!jugada) this.dicho = 'Esa jugada no valió. Probá de nuevo.';
                return jugada;
            } finally {
                this.ocupado = false;
            }
        },
        async terminar(jugada, pausa = 700) {
            this.v = jugada.vista;
            if (!jugada.final) return;
            this.ocupado = true;
            await esperar(pausa);
            this.final = jugada.final;
            this.ocupado = false;
            this.$nextTick(() => this.$refs.final?.focus());
        },

        // ===== Memoria =====
        carta(i) { return this.fuera[i] ?? this.v.cartas[i]; },
        async destapar(i) {
            if (this.carta(i) !== null) return;
            const jugada = await this.jugar(i);
            if (!jugada) return;
            const { carta, dibujo, pareja, otra, error } = jugada.pasa;
            this.dicho = pareja === null ? '' : pareja ? '¡Pareja!' : error ? 'Esa ya la habías visto: perdés un intento.' : 'No son iguales. Acordate dónde están.';
            if (pareja === false) {
                // Se ven un momento y se vuelven a tapar
                const deLaOtra = this.v.cartas[otra];
                this.fuera = { [carta]: dibujo, [otra]: deLaOtra };
                this.v.errores = jugada.vista.errores;
                this.ocupado = true;
                await esperar(900);
                this.ocupado = false;
                this.fuera = {};
            }
            await this.terminar(jugada);
        },

        // ===== Ganzúas =====
        colorPrueba(gira) { return gira >= 70 ? '#22c55e' : gira >= 30 ? '#eab308' : gira > 0 ? '#f97316' : '#dc2626'; },
        async girar() {
            const jugada = await this.jugar(Number(this.angulo));
            if (!jugada) return;
            const { gira, abrio } = jugada.pasa;
            this.giro = gira;
            this.movida = abrio ? 'abrio' : 'trabada';
            this.dicho = abrio ? (jugada.vista.fin ? '¡Se abrió el cofre!' : '¡Clic! Traba abierta. Va la que sigue.')
                : gira >= 70 ? 'Casi: está muy cerca.' : gira >= 30 ? 'Gira un poco: vas bien.' : gira > 0 ? 'Apenas se mueve.' : 'No se mueve nada: es para otro lado.';
            this.ocupado = true;
            await esperar(600);
            this.ocupado = false;
            this.giro = 0;
            this.movida = null;
            await this.terminar(jugada, 200);
        },

        // ===== Reflejos =====
        // Igual que App\Support\Minijuegos::marca
        lugar(ms) { const x = (ms / this.v.vuelta + this.v.fase) % 1 * 2; return (x <= 1 ? x : 2 - x) * 100; },
        correr() {
            cancelAnimationFrame(this.cuadro);
            this.empieza = performance.now() - this.v.va;
            this.golpe = null;
            this.tarde = false;
            const paso = () => {
                if (this.golpe !== null || this.final) return;
                const ms = performance.now() - this.empieza;
                this.marca = this.lugar(ms);
                // Se acabó el tiempo de la ronda: cuenta como error
                if (ms > this.v.limite * 1000 && !this.tarde) { this.tarde = true; this.tocar(); }
                this.cuadro = requestAnimationFrame(paso);
            };
            this.cuadro = requestAnimationFrame(paso);
        },
        async tocar() {
            const ms = Math.round(performance.now() - this.empieza);
            if (this.golpe !== null || ms < 700) return;
            this.golpe = 'espera';
            this.marca = this.lugar(ms);
            const jugada = await this.jugar(ms).catch(() => null);
            if (!jugada) { this.golpe = null; return this.$wire.seguir('reflejos'); }
            this.golpe = jugada.pasa.bien ? 'bien' : 'mal';
            this.dicho = jugada.pasa.bien ? '¡Justo!' : this.tarde ? 'Tardaste demasiado.' : '¡Afuera!';
            if (jugada.final) return this.terminar(jugada);
            const llego = performance.now();
            await esperar(550);
            this.v = jugada.vista;
            this.v.va += performance.now() - llego;
            this.correr();
        },

        // ===== Runas =====
        poner(runa) { if (!this.ocupado && this.prueba.length < this.v.largo) this.prueba.push(runa); },
        sacar(i) { if (!this.ocupado) this.prueba.splice(i, 1); },
        // Lo que va en cada lugar del tablero: los intentos hechos, el que se está armando y los que quedan
        celda(fila, i) {
            const hecha = this.v.pruebas[fila];
            return hecha ? { runa: hecha.runas[i], marca: hecha.marcas?.[i] } : { runa: fila === this.v.pruebas.length ? this.prueba[i] : undefined };
        },
        // Lo mejor que se sabe de una runa, para marcarla también en las de abajo
        sabe(runa) {
            const marcas = this.v.pruebas.flatMap((p) => p.runas.map((r, i) => r === runa && p.marcas?.[i]));
            return ['bien', 'esta', 'no'].find((m) => marcas.includes(m)) ?? '';
        },
        async probar() {
            if (this.prueba.length !== this.v.largo) return;
            const jugada = await this.jugar([...this.prueba]);
            if (!jugada) return;
            const cuantas = (m) => jugada.pasa.marcas.filter((x) => x === m).length;
            const [bien, esta] = [cuantas('bien'), cuantas('esta')];
            this.dicho = bien === this.v.largo ? '¡Esa es la combinación!' : !bien && !esta ? 'Ninguna de esas está: probá con otras.'
                : [bien && `${bien} en su lugar`, esta && `${esta} para cambiar de lugar`].filter(Boolean).join(' y ') + '.';
            this.prueba = [];
            await this.terminar(jugada, 1500);
        },
    }));
});
