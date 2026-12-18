// Génère la page de garde (page 1) d'un PDF en JPEG.
// Appelé par « php artisan memoires:couvertures » : entrée JSON sur stdin,
// sortie JSON sur stdout. Aucun accès réseau, le PDF reste privé.
//
//   node scripts/generer-couvertures.mjs < dossier-jobs.json
//
// Entrée  : [{ "id": 12, "chemin": "C:/.../storage/app/private/memoires/x.pdf" }]
// Sortie  : [{ "id": 12, "ok": true, "octets": 48213 }] ou { "id", "ok": false, "erreur" }

import { readFile, mkdir, writeFile } from 'node:fs/promises';
import { dirname, resolve } from 'node:path';
import { createCanvas } from '@napi-rs/canvas';
import * as pdfjs from 'pdfjs-dist/legacy/build/pdf.mjs';

const LARGEUR = 640; // largeur cible de la miniature, hauteur proportionnelle
const QUALITE = 78; // JPEG : compromis netteté / poids

async function lireEntree() {
    const morceaux = [];
    for await (const morceau of process.stdin) {
        morceaux.push(morceau);
    }

    return JSON.parse(Buffer.concat(morceaux).toString('utf8') || '[]');
}

async function rendrePage1(chemin, sortie) {
    const donnees = new Uint8Array(await readFile(chemin));

    const chargement = pdfjs.getDocument({
        data: donnees,
        isEvalSupported: false,
        useSystemFonts: true,
        disableFontFace: true,
    });
    const document = await chargement.promise;

    try {
        const page = await document.getPage(1);
        const base = page.getViewport({ scale: 1 });
        const echelle = LARGEUR / base.width;
        const viewport = page.getViewport({ scale: echelle });

        const canvas = createCanvas(Math.ceil(viewport.width), Math.ceil(viewport.height));
        const contexte = canvas.getContext('2d');

        // Fond blanc : un PDF sans fond transparent ne doit pas sortir en noir
        contexte.fillStyle = '#ffffff';
        contexte.fillRect(0, 0, canvas.width, canvas.height);

        await page.render({ canvasContext: contexte, viewport, canvas }).promise;

        await mkdir(dirname(sortie), { recursive: true });
        const jpeg = await canvas.encode('jpeg', QUALITE);
        await writeFile(sortie, jpeg);

        return jpeg.length;
    } finally {
        await chargement.destroy();
    }
}

const jobs = await lireEntree();
const resultats = [];

for (const job of jobs) {
    try {
        const octets = await rendrePage1(resolve(job.chemin), resolve(job.sortie));
        resultats.push({ id: job.id, ok: true, octets });
    } catch (erreur) {
        resultats.push({ id: job.id, ok: false, erreur: String(erreur && erreur.message ? erreur.message : erreur) });
    }
}

process.stdout.write(JSON.stringify(resultats));
