// Détection de plagiat en direct dans le formulaire de dépôt.
// Envoie titre + résumé + année à l'endpoint du dépôt et affiche le score
// avant l'envoi du PDF. Même règle (même seuil) que le rejet automatique serveur.

function formater(score) {
    return `${score.toLocaleString('fr-FR', { minimumFractionDigits: 1, maximumFractionDigits: 1 })} %`;
}

function initialiserPanneau(panneau) {
    const url = panneau.dataset.similariteUrl;
    const seuil = Number(panneau.dataset.similariteSeuil || 20);
    const classes = {
        barre: panneau.dataset.similariteClasseBarre || 'h-full rounded-full transition-all duration-300',
        faible: panneau.dataset.similariteClasseFaible || 'bg-green-600',
        moyenne: panneau.dataset.similariteClasseMoyenne || 'bg-amber-500',
        forte: panneau.dataset.similariteClasseForte || 'bg-red-600',
    };
    let couleurAffichee = classes.faible;

    function teinter(couleur) {
        barre.classList.remove(couleurAffichee);
        couleurAffichee = couleur;
        barre.classList.add(couleur);
    }
    const formulaire = panneau.closest('form');

    if (!url || !formulaire) {
        return;
    }

    const champTitre = formulaire.querySelector('[name="titre"]');
    const champResume = formulaire.querySelector('[name="resume"]');
    const champAnnee = formulaire.querySelector('[name="annee_academique_id"]');
    const jeton = formulaire.querySelector('input[name="_token"]');

    const etat = panneau.querySelector('[data-similarite-etat]');
    const resultat = panneau.querySelector('[data-similarite-resultat]');
    const scoreElement = panneau.querySelector('[data-similarite-score]');
    const barre = panneau.querySelector('[data-similarite-barre]');
    const jauge = panneau.querySelector('[data-similarite-jauge]');
    const detail = panneau.querySelector('[data-similarite-detail]');

    if (!champTitre || !champResume || !champAnnee || !jeton) {
        return;
    }

    let minuterie;
    let requeteEnCours = null;
    let dernierEnvoi = '';

    function reinitialiser(message) {
        etat.textContent = message;
        resultat.hidden = true;
    }

    function afficher(donnees) {
        resultat.hidden = false;

        if (donnees.score === null || donnees.score === undefined) {
            scoreElement.textContent = 'aucune comparaison possible';
            barre.style.width = '0%';
            barre.className = classes.barre;
            couleurAffichee = classes.faible;
            jauge.setAttribute('aria-valuenow', '0');
            detail.textContent =
                'Aucun mémoire d’une année académique antérieure ne peut être comparé pour le moment.';

            return;
        }

        const score = Number(donnees.score);
        scoreElement.textContent = formater(score);
        barre.style.width = `${Math.min(100, Math.max(0, score))}%`;
        jauge.setAttribute('aria-valuenow', String(Math.round(score)));

        let couleur = classes.faible;
        let message;

        if (donnees.depasse) {
            couleur = classes.forte;
            message = `Similarité trop élevée : au-delà de ${seuil} %, le dépôt est rejeté automatiquement. Modifiez le titre ou le résumé.`;
        } else if (score > seuil / 2) {
            couleur = classes.moyenne;
            message = `Similarité sous le seuil de rejet (${seuil} %), mais proche. Vérifiez la formulation de votre résumé.`;
        } else {
            message = `Similarité sous le seuil de rejet (${seuil} %) : le dépôt peut être envoyé.`;
        }

        barre.classList.remove(couleurAffichee);
        couleurAffichee = couleur;
        barre.classList.add(couleur);

        if (donnees.memoire) {
            const annee = donnees.memoire.annee ? ` (${donnees.memoire.annee})` : '';
            message += donnees.memoire.titre
                ? ` Mémoire le plus proche : « ${donnees.memoire.titre} »${annee}.`
                : ` Un dépôt antérieur${annee} s’en approche.`;
        }

        detail.textContent = message;
    }

    async function verifier() {
        const titre = champTitre.value.trim();
        const resume = champResume.value.trim();
        const annee = champAnnee.value;

        if (!annee || (titre.length < 3 && resume.length < 30)) {
            reinitialiser('Renseignez le titre, le résumé et l’année académique pour lancer la vérification.');

            return;
        }

        const signature = `${annee}|${titre}|${resume}`;

        if (signature === dernierEnvoi) {
            return;
        }

        dernierEnvoi = signature;

        if (requeteEnCours) {
            requeteEnCours.abort();
        }

        requeteEnCours = new AbortController();
        etat.textContent = 'Vérification en cours…';

        try {
            const reponse = await fetch(url, {
                method: 'POST',
                signal: requeteEnCours.signal,
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': jeton.value,
                },
                body: JSON.stringify({ titre, resume, annee_academique_id: annee }),
            });

            if (!reponse.ok) {
                throw new Error('réponse ' + reponse.status);
            }

            const donnees = await reponse.json();
            etat.textContent = 'Résultat de la comparaison :';
            afficher(donnees);
        } catch (erreur) {
            if (erreur.name === 'AbortError') {
                return;
            }

            dernierEnvoi = '';
            reinitialiser(
                'La vérification n’a pas pu être faite maintenant. Elle sera appliquée à l’envoi du formulaire.'
            );
        }
    }

    function planifier() {
        clearTimeout(minuterie);
        minuterie = setTimeout(verifier, 600);
    }

    [champTitre, champResume, champAnnee].forEach((champ) => {
        champ.addEventListener('input', planifier);
        champ.addEventListener('change', planifier);
    });

    // Une vérification peut déjà avoir été saisie (retour arrière du navigateur)
    if (champAnnee.value && (champTitre.value.trim().length >= 3 || champResume.value.trim().length >= 30)) {
        verifier();
    }
}

document.querySelectorAll('[data-similarite]').forEach(initialiserPanneau);
