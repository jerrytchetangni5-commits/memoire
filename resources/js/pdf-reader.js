import 'pdfjs-dist/web/pdf_viewer.css';
import { getDocument, GlobalWorkerOptions } from 'pdfjs-dist';
import workerUrl from 'pdfjs-dist/build/pdf.worker.min.mjs?url';
import { EventBus, PDFLinkService, PDFViewer } from 'pdfjs-dist/web/pdf_viewer.mjs';

GlobalWorkerOptions.workerSrc = workerUrl;

function clamp(value, min, max) {
    return Math.min(Math.max(value, min), max);
}

function initializeReader(root) {
    const container = root.querySelector('[data-pdf-container]');
    const viewerElement = root.querySelector('[data-pdf-viewer]');
    const status = root.querySelector('[data-pdf-status]');
    const error = root.querySelector('[data-pdf-error]');
    const saveError = root.querySelector('[data-pdf-save-error]');
    const progressUrl = root.dataset.progressUrl;

    let viewer;
    let currentLocation;
    let saveTimer;
    let restoring = true;
    let lastSavedLocation;
    const secureReading = root.dataset.secureReading === '1';

    // Message passager (copie, impression, capture) : discret, non bloquant, accessible
    function avertir(message) {
        let bandeau = root.querySelector('[data-secure-warning]');

        if (!bandeau) {
            bandeau = document.createElement('p');
            bandeau.dataset.secureWarning = '';
            bandeau.setAttribute('role', 'alert');
            bandeau.className =
                'm-0 border-b border-amber-500 bg-amber-50 px-4 py-2 text-sm text-amber-900';
            root.prepend(bandeau);
        }

        bandeau.textContent = message;
        clearTimeout(avertir.minuterie);
        avertir.minuterie = setTimeout(() => bandeau.remove(), 4000);
    }

    if (secureReading) {
        // 1. Clic droit et glisser-déposer des pages
        root.addEventListener('contextmenu', (event) => event.preventDefault());
        root.addEventListener('dragstart', (event) => event.preventDefault());

        // 2. Copie : on vide le presse-papiers au lieu de laisser partir le texte
        ['copy', 'cut'].forEach((evenement) => {
            document.addEventListener(
                evenement,
                (event) => {
                    event.preventDefault();
                    event.clipboardData?.setData('text/plain', '');
                    avertir('Copie désactivée : ce mémoire est protégé par un filigrane.');
                },
                true
            );
        });

        document.addEventListener('selectstart', (event) => {
            if (root.contains(event.target)) {
                event.preventDefault();
            }
        });

        // 3. Raccourcis de capture, d'enregistrement et d'impression
        document.addEventListener(
            'keydown',
            (event) => {
                const key = event.key.toLowerCase();
                const avecModificateur = event.ctrlKey || event.metaKey;
                const bloque = avecModificateur && ['p', 's', 'c', 'x', 'a', 'u'].includes(key);
                const outils = event.key === 'F12' || (avecModificateur && event.shiftKey && ['i', 'j', 'c'].includes(key));

                if (bloque || outils) {
                    event.preventDefault();
                    event.stopPropagation();

                    if (key === 'p') {
                        avertir('Impression désactivée : ce mémoire est protégé.');
                    }
                }

                // Touche Impr. écran (Windows) : la capture part au système, on masque le document
                if (key === 'printscreen' || key === 'snapshot') {
                    root.classList.add('is-hidden');
                    avertir('Capture d’écran détectée : le document est masqué.');
                    setTimeout(() => root.classList.remove('is-hidden'), 2500);
                }
            },
            true
        );

        // 4. Impression (Ctrl+P, menu du navigateur, impression silencieuse)
        document.addEventListener('beforeprint', () => root.classList.add('is-hidden'));
        document.addEventListener('afterprint', () => root.classList.remove('is-hidden'));

        const impressionNative = window.print?.bind(window);

        if (impressionNative) {
            window.print = () => avertir('Impression désactivée : ce mémoire est protégé.');
        }

        // 5. Onglet inactif ou fenêtre sans focus : le document se brouille
        document.addEventListener('visibilitychange', () => {
            root.classList.toggle('is-hidden', document.hidden);
        });

        window.addEventListener('blur', () => root.classList.add('is-hidden'));
        window.addEventListener('focus', () => root.classList.remove('is-hidden'));
    }

    function locationKey(location) {
        return [
            location.pageNumber,
            Math.round(location.left * 10) / 10,
            Math.round(location.top * 10) / 10,
        ].join(':');
    }

    async function saveProgress(keepalive) {
        if (!progressUrl || !currentLocation || restoring) {
            return;
        }

        const location = {
            page_number: currentLocation.pageNumber,
            position_x: clamp(currentLocation.left, 0, 100000),
            position_y: clamp(currentLocation.top, 0, 100000),
        };
        const key = locationKey(currentLocation);

        if (key === lastSavedLocation) {
            return;
        }

        try {
            const response = await fetch(progressUrl, {
                method: 'POST',
                credentials: 'same-origin',
                keepalive,
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': root.dataset.csrfToken,
                },
                body: JSON.stringify(location),
            });

            if (!response.ok) {
                throw new Error(`Progress save returned HTTP ${response.status}`);
            }

            lastSavedLocation = key;
            saveError.hidden = true;
            status.textContent = 'Progression de lecture enregistrée.';
        } catch (reason) {
            console.error('Unable to save PDF reading progress.', reason);
            saveError.hidden = false;
        }
    }

    function scheduleSave(location) {
        currentLocation = location;
        if (!saveTimer) {
            saveTimer = setTimeout(() => {
                saveTimer = null;
                saveProgress(false);
            }, 2500);
        }
    }

    async function load() {
        try {
            const loadingTask = getDocument({
                url: root.dataset.pdfUrl,
                withCredentials: true,
            });
            const pdfDocument = await loadingTask.promise;
            const eventBus = new EventBus();
            const linkService = new PDFLinkService({ eventBus });

            viewer = new PDFViewer({
                container,
                viewer: viewerElement,
                eventBus,
                linkService,
                ...(secureReading ? { textLayerMode: 0 } : {}),
            });
            linkService.setViewer(viewer);

            eventBus.on('updateviewarea', ({ location }) => {
                if (!restoring) {
                    scheduleSave(location);
                }
            });

            viewer.setDocument(pdfDocument);
            linkService.setDocument(pdfDocument);
            await viewer.pagesPromise;

            viewer.currentScaleValue = 'page-width';

            const savedPage = clamp(Number(root.dataset.progressPage) || 1, 1, pdfDocument.numPages);
            const savedX = clamp(Number(root.dataset.progressX) || 0, 0, 100000);
            const savedY = clamp(Number(root.dataset.progressY) || 0, 0, 100000);
            const hasSavedProgress = Number(root.dataset.progressPage) > 1 || savedX > 0 || savedY > 0;

            restoring = false;
            if (hasSavedProgress) {
                viewer.scrollPageIntoView({
                    pageNumber: savedPage,
                    destArray: [null, { name: 'XYZ' }, savedX, savedY, null],
                });
            } else {
                viewer.scrollPageIntoView({
                    pageNumber: 1,
                    destArray: [null, { name: 'XYZ' }, 0, 0, null],
                });
            }

            status.textContent = !progressUrl
                ? 'Document chargé.'
                : hasSavedProgress
                    ? 'Reprise à votre dernière position de lecture.'
                    : 'Votre progression sera enregistrée automatiquement.';
        } catch (reason) {
            console.error('Unable to load PDF document.', reason);
            status.textContent = 'Erreur de chargement du document.';
            error.hidden = false;
            container.hidden = true;
        }
    }

    window.addEventListener('pagehide', () => {
        clearTimeout(saveTimer);
        saveProgress(true);
    });

    load();
}

document.querySelectorAll('[data-pdf-reader]').forEach(initializeReader);
