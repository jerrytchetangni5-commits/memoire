// Remplissage automatique du formulaire de dépôt à partir du PDF choisi.
//
// Le fichier ne quitte jamais le navigateur : le texte de la page de garde
// (et des pages suivantes pour le résumé) est lu par pdf.js, puis les règles de
// resources/js/extraction-regles.js tirent le titre, les auteurs, l'encadreur,
// l'année, les mots-clés et le résumé. Aucun envoi réseau, aucun service tiers.
//
// Les champs déjà remplis par l'utilisateur ne sont jamais écrasés.

import { getDocument, GlobalWorkerOptions } from 'pdfjs-dist';
import workerUrl from 'pdfjs-dist/build/pdf.worker.min.mjs?url';
import {
    PAGES_LUES,
    sansAccents,
    lignesDePage,
    detecterDepuisPages,
    valeurOptionAnnee,
} from './extraction-regles.js';

GlobalWorkerOptions.workerSrc = workerUrl;

async function lirePages(fichier) {
    const donnees = new Uint8Array(await fichier.arrayBuffer());
    const chargement = getDocument({ data: donnees, isEvalSupported: false });

    try {
        const document = await chargement.promise;
        const pages = [];

        for (let numero = 1; numero <= Math.min(PAGES_LUES, document.numPages); numero++) {
            const page = await document.getPage(numero);
            pages.push(lignesDePage(await page.getTextContent()));
        }

        return pages;
    } finally {
        await chargement.destroy();
    }
}

function echapper(texte) {
    const div = document.createElement('div');
    div.textContent = texte;

    return div.innerHTML;
}

function initialiserPanneau(panneau) {
    const formulaire = panneau.closest('form');

    if (!formulaire) {
        return;
    }

    const champFichier = formulaire.querySelector('input[type="file"][name="fichier"]');
    const etat = panneau.querySelector('[data-extraction-etat]');
    const liste = panneau.querySelector('[data-extraction-liste]');
    const boutonAnnuler = panneau.querySelector('[data-extraction-annuler]');

    if (!champFichier || !etat || !liste) {
        return;
    }

    const champs = {
        titre: formulaire.querySelector('[name="titre"]'),
        resume: formulaire.querySelector('[name="resume"]'),
        motsCles: formulaire.querySelector('[name="mots_cles"]'),
        encadreur: formulaire.querySelector('[name="encadreur"]'),
        autresAuteurs: formulaire.querySelector('[name="autres_auteurs"]'),
        filiere: formulaire.querySelector('select[name="filiere_id"]'),
        annee: formulaire.querySelector('select[name="annee_academique_id"]'),
    };

    const remplis = new Map(); // champ => valeur d'origine (pour annuler)
    let fichierAnalyse = '';

    function ecrire(champ, valeur, libelle, valeurAffichee) {
        if (!champ || !valeur) {
            return false;
        }

        const origine = champ.value;

        if (champ.tagName === 'SELECT') {
            if (origine !== '') {
                return false;
            }

            champ.value = valeur;

            if (champ.value !== valeur) {
                return false;
            }
        } else {
            if (origine.trim() !== '') {
                return false;
            }

            champ.value = valeur;
        }

        champ.dispatchEvent(new Event('input', { bubbles: true }));
        champ.dispatchEvent(new Event('change', { bubbles: true }));

        if (!remplis.has(champ)) {
            remplis.set(champ, origine);
        }

        liste.insertAdjacentHTML(
            'beforeend',
            `<li class="flex items-start gap-2"><span aria-hidden="true">✓</span><span><span class="font-medium">${echapper(libelle)}</span> : ${echapper(valeurAffichee || valeur)}</span></li>`
        );

        return true;
    }

    function reinitialiser(message) {
        liste.innerHTML = '';
        remplis.clear();

        if (boutonAnnuler) {
            boutonAnnuler.hidden = true;
        }

        etat.textContent = message || '';
    }

    async function analyser() {
        const fichier = champFichier.files && champFichier.files[0];

        if (!fichier) {
            reinitialiser('');
            return;
        }

        if (fichier.type && !/pdf/i.test(fichier.type)) {
            reinitialiser('Le remplissage automatique ne fonctionne qu’avec un fichier PDF.');
            return;
        }

        // 'change' et 'input' peuvent se déclencher tous les deux pour le même fichier
        const signature = `${fichier.name}|${fichier.size}|${fichier.lastModified}`;

        if (signature === fichierAnalyse) {
            return;
        }

        fichierAnalyse = signature;

        reinitialiser('Lecture de la page de garde…');

        let detection;

        try {
            detection = detecterDepuisPages(await lirePages(fichier));
        } catch (erreur) {
            console.error('Analyse du PDF impossible.', erreur);
            reinitialiser('Le document n’a pas pu être lu automatiquement. Saisissez les informations à la main.');
            return;
        }

        liste.innerHTML = '';
        remplis.clear();

        let compte = 0;
        compte += ecrire(champs.titre, detection.titre, 'Titre') ? 1 : 0;
        compte += ecrire(champs.resume, detection.resume, 'Résumé', `${detection.resume.length} caractères`) ? 1 : 0;
        compte += ecrire(champs.encadreur, detection.encadreur, 'Encadreur') ? 1 : 0;
        compte += ecrire(champs.motsCles, detection.motsCles, 'Mots-clés') ? 1 : 0;

        // Co-auteurs : tous les auteurs de la page de garde sauf vous-même
        const moi = sansAccents(panneau.dataset.extractionUtilisateur || '').toUpperCase();
        const autres = detection.auteurs.filter((auteur) => {
            if (moi === '') {
                return true;
            }

            const morceaux = sansAccents(auteur)
                .toUpperCase()
                .split(/[\s\-']+/)
                .filter((morceau) => morceau.length > 2);

            return !(morceaux.length > 0 && morceaux.every((morceau) => moi.includes(morceau)));
        });
        compte += ecrire(champs.autresAuteurs, autres.join(', '), 'Autres auteurs') ? 1 : 0;

        if (champs.filiere) {
            const texte = sansAccents(detection.texteComplet).toUpperCase();
            const filiere = [...champs.filiere.options].find(
                (option) =>
                    option.value !== '' &&
                    option.textContent.trim() !== '' &&
                    texte.includes(sansAccents(option.textContent).toUpperCase())
            );

            if (filiere) {
                compte += ecrire(champs.filiere, filiere.value, 'Filière', filiere.textContent.trim()) ? 1 : 0;
            }
        }

        if (champs.annee && detection.annee) {
            const options = [...champs.annee.options]
                .filter((option) => option.value !== '')
                .map((option) => ({ valeur: option.value, libelle: option.textContent }));
            const valeur = valeurOptionAnnee(options, detection.annee);
            const libelle = options.find((option) => option.valeur === valeur)?.libelle;

            compte += ecrire(champs.annee, valeur, 'Année académique', libelle) ? 1 : 0;
        }

        const detecte = Boolean(
            detection.titre || detection.resume || detection.encadreur || detection.motsCles || detection.annee
        );

        if (compte === 0) {
            reinitialiser(
                detecte
                    ? 'Informations trouvées, mais vos champs étaient déjà remplis : rien n’a été modifié.'
                    : 'Aucune information exploitable trouvée (PDF scanné ?). Saisissez les champs à la main.'
            );

            return;
        }

        etat.textContent = `${compte} champ(s) rempli(s) automatiquement : vérifiez et corrigez si besoin.`;

        if (boutonAnnuler) {
            boutonAnnuler.hidden = false;
        }
    }

    if (boutonAnnuler) {
        boutonAnnuler.addEventListener('click', () => {
            remplis.forEach((valeur, champ) => {
                champ.value = valeur;
                champ.dispatchEvent(new Event('input', { bubbles: true }));
                champ.dispatchEvent(new Event('change', { bubbles: true }));
            });

            fichierAnalyse = '';
            reinitialiser('Remplissage automatique annulé.');
        });
    }

    // 'change' et 'input' : certains navigateurs n'émettent que l'un des deux
    champFichier.addEventListener('change', analyser);
    champFichier.addEventListener('input', analyser);
}

document.querySelectorAll('[data-extraction]').forEach(initialiserPanneau);
