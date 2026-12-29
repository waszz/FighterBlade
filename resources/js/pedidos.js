// Dos fallas de Livewire 3.6.3 que dejaban la pantalla vacía al cambiar de sección (sobre todo en el celular, con la conexión lenta).
// Al actualizar Livewire, probar si siguen haciendo falta
document.addEventListener('livewire:init', () => {
    // 1. Con un pedido de un componente en camino, si otro componente mandaba algo, salía también lo que el primero tenía en espera,
    //    con sus datos viejos: las dos respuestas se pisaban. Ahora eso espera a que vuelva el que está en camino
    const enCamino = new Set();
    let esperan = [];
    let cola = null;

    Livewire.hook('commit.pooling', ({ commits }) => {
        cola = commits;
        esperan = [...commits].filter((pedido) => enCamino.has(pedido.component));
        esperan.forEach((pedido) => commits.delete(pedido));
    });
    // La cola ya se vació: vuelven a ella, y Livewire los manda cuando termina el que está en camino
    Livewire.hook('commit.pooled', () => {
        esperan.forEach((pedido) => cola.add(pedido));
        esperan = [];
    });
    Livewire.hook('commit', ({ component, respond }) => {
        enCamino.add(component);
        respond(() => enCamino.delete(component)); // al volver la respuesta, buena o mala
    });

    // 2. "Component not found": buscaba a un hijo que ya se sacó (o que todavía no se dibujó) y se perdía el pedido. Se saltean
    let listo = false;
    Livewire.hook('component.init', ({ component }) => {
        if (listo) return;
        listo = true;
        Object.defineProperty(Object.getPrototypeOf(component), 'children', {
            configurable: true,
            get() {
                const hijos = new Set(Object.values(this.snapshot.memo.children).map(([, id]) => id));

                return Livewire.all().filter((hijo) => hijos.has(hijo.id));
            },
        });
    });
});
