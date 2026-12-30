Mascotas (App\Support\Mascota): dibujos animados de 88 px y sus íconos.

- dragoncito: "Pets & Companions - Free Sampler" de GegX (https://gegx.itch.io/pets-companions). Uso comercial permitido; no se pueden
  repartir los archivos originales, así que la hoja no va en el repositorio. dragoncito.py lo hace volar en vez de caminar (cómo usarlo, adentro).
- gato, tigrillo, bulldog, kitsune, encadenado, coloso, grifo, centella, halcon, escorpion, mecanico, gorila, titan y rex: poses recortadas de hojas hechas con IA para el juego (al bulldog se le cambiaron los colores); sapo, lobo, brasas, cocodrilo, centauro y aguila:
  diseños propios generados con Canva. Todas se animan con
  `python pose.py {carpeta del juego} [vista.png [solo estas...]]` (unos 40 segundos cada una)

Los íconos además van a storage/app/public/posts/botin (los copian las migraciones 2026_12_26_000020 y 2026_12_28_000007).
Los dragones y osos 3D que había antes están en el historial de git (7b1aba5).
Las que llevan `aparte` en Mascota::TODAS (cabra, renek, neon, glacial, trol, umbra y aurum) no tienen sus dibujos acá: van en storage/app/public/mascotas y posts/botin, y al hosting se suben a mano.
