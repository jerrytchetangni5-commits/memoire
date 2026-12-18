if (document.querySelector('[data-extraction]')) {
    import('./extraction-document.js').catch((reason) => {
        console.error('Remplissage automatique indisponible.', reason);
    });
}

if (document.querySelector('[data-similarite]')) {
    import('./similarite.js').catch((reason) => {
        console.error('Détection de similarité indisponible.', reason);
    });
}

if (document.querySelector('[data-pdf-reader]')) {
    import('./pdf-reader.js').catch((reason) => {
        console.error('Unable to initialize the PDF reader.', reason);

        document.querySelectorAll('[data-pdf-reader]').forEach((root) => {
            const status = root.querySelector('[data-pdf-status]');
            const error = root.querySelector('[data-pdf-error]');
            const container = root.querySelector('[data-pdf-container]');

            status.textContent = 'Erreur de chargement du lecteur PDF.';
            error.hidden = false;
            container.hidden = true;
        });
    });
}