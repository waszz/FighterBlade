// Equipos (resources/views/livewire/equipos.blade.php): cambiar el +, abrir una pieza y pasar de una a otra se resuelve acá, sin pedirle
// nada al servidor. Los marcos salen de los moldes de la vista (uno por cada +) y solo existen los de los equipos cercanos a la pantalla:
// son casi 300 y con todos puestos se trababa
document.addEventListener('alpine:init', () => {
    window.Alpine.data('equipos', (equipos, brillos, fotos) => ({
        equipos, brillos, forja: 0, viendo: null, cerca: {}, vigia: null,

        init() {
            this.vigia = new IntersectionObserver((vistos) => vistos.forEach((v) => { this.cerca[v.target.dataset.equipo] = v.isIntersecting; }),
                { root: this.$root.closest('main'), rootMargin: '500px 0px' });
            this.$root.querySelectorAll('[data-equipo]').forEach((seccion) => this.vigia.observe(seccion));
        },
        destroy() { this.vigia?.disconnect(); },

        marco(clave, tipo, clases = '') {
            return this.$root.querySelector(`template[data-molde="${this.forja}"]`).innerHTML
                .replace('marco-arma', `marco-${tipo} ${clases}`).replace('FOTO', fotos + this.equipos[clave].fotos[tipo]);
        },
        ver(clave, tipo) { this.viendo = { clave, tipo }; },
        get equipo() { return this.equipos[this.viendo?.clave]; },
    }));
});
