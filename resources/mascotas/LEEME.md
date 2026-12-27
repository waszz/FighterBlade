Mascotas (App\Support\Mascota): de un modelo 3D (.glb) a un dibujo animado pixelado y su ícono, en varios colores.

- dragon: "Redspire" de Polyy, CC0 (https://polyyai.itch.io/3d-dragons-wyverns).
- oso: "Cinderback" de Polyy, CC0 (Fantasy Bears).
- Los modelos originales son los dos rojos; los demás colores se hacen acá (COLORES en armar.py). Los .glb no están en el repositorio (20 MB).

Para rehacerlos: en una carpeta aparte con estos 3 archivos, `npm i three@0.170`, el modelo como `dragon.glb` u `oso.glb`, y
`python correr.py "animar.html?m=oso" tira.png` y después `python armar.py oso {carpeta del juego}`.
Los íconos además van a storage/app/public/posts/botin (los copia la migración 2026_12_26_000019).
Los movimientos (alas, cola, respiración) están en `mover` de animar.html, a medida de cada modelo.
