@props(['title', 'pdfUrl', 'progressUrl' => null, 'progression' => null])

<div
    data-pdf-reader
    data-pdf-url="{{ $pdfUrl }}"
    data-progress-url="{{ $progressUrl ?? '' }}"
    data-csrf-token="{{ csrf_token() }}"
    data-progress-page="{{ $progression?->page_number ?? 1 }}"
    data-progress-x="{{ $progression?->position_x ?? 0 }}"
    data-progress-y="{{ $progression?->position_y ?? 0 }}"
    class="overflow-hidden rounded-xl border border-slate-300 bg-white"
>
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-300 p-3">
        <div class="flex items-center gap-2">
            <button type="button" data-pdf-previous disabled aria-label="Page précédente" class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-500 px-3 text-sm font-medium text-slate-800 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50">
                Précédente
            </button>
            <label class="flex items-center gap-2 text-sm text-slate-700">
                Page
                <input data-pdf-page type="number" min="1" value="1" inputmode="numeric" aria-label="Numéro de page" class="h-10 w-20 rounded-lg border border-slate-500 px-2 text-center text-slate-900">
                <span>/ <span data-pdf-page-count>…</span></span>
            </label>
            <button type="button" data-pdf-next disabled aria-label="Page suivante" class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-500 px-3 text-sm font-medium text-slate-800 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50">
                Suivante
            </button>
        </div>
        <p data-pdf-status role="status" aria-live="polite" class="text-sm text-slate-600">Chargement du document…</p>
    </div>

    <div data-pdf-error role="alert" hidden class="m-4 rounded-lg border border-red-500 bg-red-50 p-4 text-sm text-red-900">
        <p>{{ $title }} n’a pas pu être affiché. Rechargez la page ou réessayez plus tard.</p>
        <a href="{{ $pdfUrl }}" target="_blank" rel="noopener" class="mt-2 inline-flex min-h-11 items-center font-medium underline underline-offset-2">
            Ouvrir le PDF dans un nouvel onglet
        </a>
    </div>

    <div class="relative h-[75dvh] min-h-[28rem] bg-slate-200">
        <div data-pdf-container aria-label="{{ $title }}" class="pdf-reader-viewport absolute inset-0">
            <div data-pdf-viewer class="pdfViewer"></div>
        </div>
    </div>
    <p data-pdf-save-error role="alert" hidden class="m-4 rounded-lg border border-amber-500 bg-amber-50 p-4 text-sm text-amber-900">
        La position de lecture n’a pas pu être enregistrée. Elle sera réessayée lors de votre prochaine action.
    </p>
</div>
