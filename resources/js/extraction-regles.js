// Règles de lecture de la page de garde d'un mémoire (aucun DOM, aucun réseau).
// Module pur, testable hors navigateur : utilisé par resources/js/extraction-document.js
// et vérifié par `node scripts/verifier-extraction.mjs`.

export const PAGES_LUES = 4; // page de garde + début du document (résumé)

export const LABEL_AUTEURS =
    /(r[ée]alis[ée]e?s?r?|pr[ée]sent[ée]e?s?r?|r[ée]dig[ée]e?s?r?|auteur(?:e)?s?)\s*(?:et\s+soutenu\s*)?(?:par)?\s*[:\-–]?\s*(.*)$/i;

export const LABEL_ENCADREUR =
    /(sous\s+la\s+direction\s+de|sous\s+la\s+supervision\s+de|sous\s+l['’]encadrement\s+de|supervis[ée]e?s?r?\s*par|encadr[ée]e?s?r?\s*par|directeur(?:rice)?\s*(?:de\s*m[ée]moire)?)\s*[:\-–]?\s*(.*)$/i;

export const ANNEE = /(20\d{2})\s*[-–—/]\s*(20\d{2})/;

const MOTS_PARASITES =
    /(ann[ée]e|projet|sous\s+la|supervis|encadr|m[ée]moire|fili[èe]re|r[ée]sum[ée]|sommaire|r[ée]publique|minist[èe]re|universit|institut|nationale?|ecole|[ée]cole|pr[ée]sent[ée]|r[ée]alis[ée]|soutenu|dipl[ôo]me|licence|master|juillet|juin|septembre|octobre|novembre|d[ée]cembre|janvier|f[ée]vrier|mars|avril|mai|ao[ûu]t)/i;

export function normaliserTexte(texte) {
    return texte
        .replace(/[\u00A0\u202F]/g, ' ')
        .replace(/[’‘`]/g, "'")
        .replace(/\s+/g, ' ')
        .trim();
}

export function sansAccents(texte) {
    return texte.normalize('NFD').replace(/[\u0300-\u036F]/g, '');
}

// Regroupe les fragments de texte de pdf.js en lignes lisibles, avec leur taille de police
export function lignesDePage(contenu) {
    const lignes = new Map();

    for (const item of contenu.items) {
        const texte = (item.str || '').trim();

        if (texte === '') {
            continue;
        }

        const taille = Math.abs(item.transform[3]) || 0;
        const y = Math.round(item.transform[5]);

        // Tolérance verticale : les fragments d'une même ligne ne sont pas toujours au même pixel
        let cle = null;

        for (const existante of lignes.keys()) {
            if (Math.abs(existante - y) <= 3) {
                cle = existante;
                break;
            }
        }

        if (cle === null) {
            cle = y;
            lignes.set(cle, { y, taille: 0, texte: '' });
        }

        const ligne = lignes.get(cle);
        ligne.taille = Math.max(ligne.taille, taille);
        ligne.texte = ligne.texte === '' ? texte : `${ligne.texte} ${texte}`;
    }

    return [...lignes.values()]
        .sort((a, b) => b.y - a.y)
        .map((ligne) => ({ ...ligne, texte: normaliserTexte(ligne.texte) }))
        .filter((ligne) => ligne.texte !== '');
}

// Titre : la police la plus grande de la page de garde (souvent sur 2 ou 3 lignes)
export function detecterTitre(garde) {
    if (garde.length === 0) {
        return '';
    }

    const tailleMax = Math.max(...garde.map((ligne) => ligne.taille));

    if (!Number.isFinite(tailleMax) || tailleMax < 11) {
        return '';
    }

    // Les libellés de la page de garde (auteur, encadreur, année) ne font pas partie du titre
    const retenues = garde.filter(
        (ligne) =>
            ligne.taille >= tailleMax * 0.85 &&
            ligne.texte.length >= 3 &&
            !ANNEE.test(ligne.texte) &&
            !LABEL_AUTEURS.test(ligne.texte) &&
            !LABEL_ENCADREUR.test(ligne.texte) &&
            !/^[-–—:;,.•·\s]+$/.test(ligne.texte)
    );

    return retenues
        .map((ligne) => ligne.texte)
        .join(' ')
        .replace(/\s+/g, ' ')
        .replace(/^[-–—:;,. ]+|[-–—:;,. ]+$/g, '')
        .slice(0, 255)
        .trim();
}

export function ressembleANom(texte) {
    if (texte.length < 4 || texte.length > 70) {
        return false;
    }

    if (MOTS_PARASITES.test(texte) || /[:;!?]/.test(texte)) {
        return false;
    }

    return /^[\p{L}][\p{L}'’.\- ]{3,}$/u.test(texte);
}

// Récupère les lignes qui suivent un libellé (« Réalisé par : », « Supervisé par : »…)
export function lireApresLibelle(lignes, modele, nombreMax) {
    const valeurs = [];

    for (let i = 0; i < lignes.length; i++) {
        const correspondance = lignes[i].texte.match(modele);

        if (!correspondance) {
            continue;
        }

        const resteSurLaLigne = normaliserTexte(correspondance[correspondance.length - 1] || '');

        if (resteSurLaLigne !== '' && ressembleANom(resteSurLaLigne)) {
            valeurs.push(resteSurLaLigne);
        }

        for (let j = i + 1; j < lignes.length && valeurs.length < nombreMax; j++) {
            const texte = lignes[j].texte;

            if (LABEL_AUTEURS.test(texte) || LABEL_ENCADREUR.test(texte) || ANNEE.test(texte)) {
                break;
            }

            if (!ressembleANom(texte)) {
                // Une ligne « : » orpheline sépare parfois le libellé de sa valeur
                continue;
            }

            valeurs.push(texte);
        }

        if (valeurs.length > 0) {
            return valeurs;
        }
    }

    return valeurs;
}

export function detecterAnnee(texteComplet) {
    const correspondance = texteComplet.match(ANNEE);

    return correspondance ? `${correspondance[1]}-${correspondance[2]}` : '';
}

export function detecterMotsCles(texteComplet) {
    const correspondance = texteComplet.match(/mots?\s*[-–]?\s*cl[ée]s?\s*[:\-–]\s*([^\n]{3,240})/i);

    return correspondance ? normaliserTexte(correspondance[1]).slice(0, 255) : '';
}

// Résumé : bloc qui suit le mot « RÉSUMÉ » (ou « ABSTRACT ») avant les mots-clés
export function detecterResume(pages) {
    const lignes = pages.flat();
    const debut = lignes.findIndex((ligne) => /^(r[ée]sum[ée]|abstract)\b/i.test(ligne.texte));

    if (debut === -1) {
        return '';
    }

    const morceaux = [];
    let longueur = 0;

    for (let i = debut; i < lignes.length && longueur < 2200; i++) {
        const texte = lignes[i].texte;

        if (
            i > debut &&
            /^(mots?\s*[-–]?\s*cl[ée]s?|abstract|introduction|sommaire|table des mati[èe]res|liste des abr)/i.test(texte)
        ) {
            break;
        }

        // La ligne du titre « RÉSUMÉ » elle-même est écartée
        if (i === debut && /^(r[ée]sum[ée]|abstract)$/i.test(texte)) {
            continue;
        }

        morceaux.push(texte.replace(/^(r[ée]sum[ée]|abstract)\s*[:\-–]?\s*/i, ''));
        longueur += texte.length;
    }

    return morceaux.join('\n').slice(0, 4000).trim();
}

export function valeurOptionAnnee(optionLibelles, annee) {
    if (!annee) {
        return null;
    }

    const [debut, fin] = annee.split('-');

    for (const option of optionLibelles) {
        const correspondance = normaliserTexte(option.libelle).match(ANNEE);

        if (correspondance && correspondance[1] === debut && correspondance[2] === fin) {
            return option.valeur;
        }
    }

    return null;
}

/**
 * Détection complète à partir des pages déjà lues.
 *
 * @param {Array<Array<{texte: string, taille: number, y: number}>>} pages
 */
export function detecterDepuisPages(pages) {
    const garde = pages[0] || [];
    const texteComplet = pages.map((page) => page.map((ligne) => ligne.texte).join('\n')).join('\n');

    const auteurs = lireApresLibelle(garde, LABEL_AUTEURS, 6);
    const encadreurs = lireApresLibelle(garde, LABEL_ENCADREUR, 2);

    return {
        titre: detecterTitre(garde),
        auteurs,
        encadreur: encadreurs.join(', '),
        annee: detecterAnnee(texteComplet),
        motsCles: detecterMotsCles(texteComplet),
        resume: detecterResume(pages),
        texteComplet,
    };
}
