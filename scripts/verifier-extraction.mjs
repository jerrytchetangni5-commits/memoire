// Vérifie les règles de lecture de la page de garde (resources/js/extraction-regles.js)
// sur des cas réels et des cas limites, sans navigateur.
//
//   node scripts/verifier-extraction.mjs
//
// Sortie : une ligne par contrôle, code de sortie 1 en cas d'échec.

import { readFile } from 'node:fs/promises';
import * as regles from '../resources/js/extraction-regles.js';

let echecs = 0;

function verifier(nom, obtenu, attendu) {
    const ok = JSON.stringify(obtenu) === JSON.stringify(attendu);

    if (!ok) {
        echecs += 1;
    }

    console.log(`${ok ? '✓' : '✗'} ${nom}${ok ? '' : `\n    obtenu : ${JSON.stringify(obtenu)}\n    attendu: ${JSON.stringify(attendu)}`}`);
}

// Construit une ligne pdf.js factice à partir de son texte et de sa taille
function ligne(texte, taille = 11, y = 0) {
    return { texte: regles.normaliserTexte(texte), taille, y };
}

// 1. Page de garde de type ENEAM (titres sur deux lignes, auteurs multiples, encadreur)
const garde = [
    ligne('Système de Gestion', 28, 780),
    ligne('des Examens Universitaires', 28, 745),
    ligne('———————————————', 11, 700),
    ligne('Projet 17', 14, 650),
    ligne('Réaliser par', 11, 600),
    ligne(':', 11, 585),
    ligne('AKIZANON Astride', 11, 560),
    ligne('TCHETANGNI Jerry', 11, 540),
    ligne('YABI Anderson', 11, 520),
    ligne('ZOSSOUNGBO Gracia', 11, 500),
    ligne('Supervisé par', 11, 460),
    ligne(':', 11, 445),
    ligne('Mr Maurice COMLAN', 11, 420),
    ligne('Année Scolaire', 11, 380),
    ligne(': 2025-2026', 11, 365),
];

verifier('titre sur deux lignes', regles.detecterTitre(garde), 'Système de Gestion des Examens Universitaires');
verifier('auteurs', regles.lireApresLibelle(garde, regles.LABEL_AUTEURS, 6), [
    'AKIZANON Astride',
    'TCHETANGNI Jerry',
    'YABI Anderson',
    'ZOSSOUNGBO Gracia',
]);
verifier('encadreur', regles.lireApresLibelle(garde, regles.LABEL_ENCADREUR, 2), ['Mr Maurice COMLAN']);
verifier(
    'année académique',
    regles.detecterAnnee(garde.map((l) => l.texte).join('\n')),
    '2025-2026'
);

// 2. Résumé + mots-clés
const pages = [
    [ligne('MEMOIRE DE FIN DE FORMATION', 18), ligne('Gestion des déchets plastiques', 26)],
    [
        ligne('RESUME', 14),
        ligne('Cette étude analyse la collecte et le tri des déchets plastiques à Cotonou.', 11),
        ligne('Elle propose un modèle de valorisation par les PME locales.', 11),
        ligne('Mots-clés : déchets, plastique, recyclage, Cotonou', 11),
        ligne('INTRODUCTION', 14),
        ligne('Le premier chapitre présente le contexte.', 11),
    ],
];

const detection = regles.detecterDepuisPages(pages);
verifier('titre (autre mise en page)', detection.titre, 'Gestion des déchets plastiques');
verifier(
    'résumé arrêté aux mots-clés',
    detection.resume,
    'Cette étude analyse la collecte et le tri des déchets plastiques à Cotonou.\nElle propose un modèle de valorisation par les PME locales.'
);
verifier('mots-clés', detection.motsCles, 'déchets, plastique, recyclage, Cotonou');

// 3. Document sans page de garde exploitable (PDF scanné en images)
verifier('document vide', regles.detecterDepuisPages([[], []]).titre, '');
verifier('aucun auteur détecté', regles.lireApresLibelle([], regles.LABEL_AUTEURS, 6), []);

// 4. Correspondance de l'année avec les libellés du formulaire
const options = [
    { valeur: '1', libelle: '2026-2027' },
    { valeur: '2', libelle: '2025 - 2026' },
];
verifier('année vers option du select', regles.valeurOptionAnnee(options, '2025-2026'), '2');
verifier('année absente du select', regles.valeurOptionAnnee(options, '2019-2020'), null);

// 5. Un PDF réel du dépôt, si présent (texte déjà extrait par pdf.js côté serveur)
const chemin = 'storage/app/private/memoires/9HgrlyZP7NKzSjXeRWY5ljuwYZSfFeskogSdWvBi.pdf';

try {
    const { getDocument } = await import('pdfjs-dist/legacy/build/pdf.mjs');
    const donnees = new Uint8Array(await readFile(chemin));
    const chargement = getDocument({ data: donnees, isEvalSupported: false });
    const document = await chargement.promise;
    const pagesReelles = [];

    for (let numero = 1; numero <= Math.min(4, document.numPages); numero++) {
        const page = await document.getPage(numero);
        pagesReelles.push(regles.lignesDePage(await page.getTextContent()));
    }

    await chargement.destroy();

    const reel = regles.detecterDepuisPages(pagesReelles);
    verifier('PDF réel : titre', reel.titre, 'Système de Gestion des Examens Universitaires');
    verifier('PDF réel : encadreur', reel.encadreur, 'Mr Maurice COMLAN');
    verifier('PDF réel : année', reel.annee, '2025-2026');
    verifier('PDF réel : quatre auteurs', reel.auteurs.length, 4);
} catch (erreur) {
    console.log(`… contrôle sur PDF réel ignoré (${erreur.message})`);
}

console.log(echecs === 0 ? '\nTous les contrôles sont passés.' : `\n${echecs} contrôle(s) en échec.`);
process.exit(echecs === 0 ? 0 : 1);
