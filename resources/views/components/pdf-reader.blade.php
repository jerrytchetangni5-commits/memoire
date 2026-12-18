@props(['title', 'pdfUrl', 'progressUrl' => null, 'progression' => null, 'secureReading' => false, 'filigrane' => null])
@php
    // Filigrane : identifie le lecteur pour décourager la diffusion d'une capture
    $filigrane = $filigrane ?: trim((auth()->user()?->email ?? 'Lecteur externe').' · '.now()->format('d/m/Y H:i'));
@endphp

<div
    data-pdf-reader
    data-pdf-url="{{ $pdfUrl }}"
    data-progress-url="{{ $progressUrl ?? '' }}"
    data-csrf-token="{{ csrf_token() }}"
    data-progress-page="{{ $progression?->page_number ?? 1 }}"
    data-progress-x="{{ $progression?->position_x ?? 0 }}"
    data-progress-y="{{ $progression?->position_y ?? 0 }}"
    data-secure-reading="{{ $secureReading ? '1' : '0' }}"
    @class([
        'overflow-hidden rounded-xl border border-slate-300 bg-white',
        'secure-pdf-reader' => $secureReading,
    ])
>
    <p data-pdf-status role="status" aria-live="polite" class="sr-only">Chargement du document…</p>

    <div data-pdf-error role="alert" hidden class="m-4 rounded-lg border border-red-500 bg-red-50 p-4 text-sm text-red-900">
        <p>{{ $title }} n’a pas pu être affiché. Rechargez la page ou réessayez plus tard.</p>
        @unless ($secureReading)
            <a href="{{ $pdfUrl }}" target="_blank" rel="noopener" class="mt-2 inline-flex min-h-11 items-center font-medium underline underline-offset-2">
                Ouvrir le PDF dans un nouvel onglet
            </a>
        @endunless
    </div>

    @if ($secureReading)
        <p class="flex items-center gap-2 border-b border-slate-300 bg-slate-50 px-4 py-2 text-xs text-slate-700">
            <x-icone name="lock" class="size-4" />
            Lecture protégée : chaque page porte un filigrane à votre identifiant, la copie et l’impression sont bloquées.
        </p>
    @endif

    <div class="relative h-[75dvh] min-h-[28rem] bg-slate-200">
        <div data-pdf-container aria-label="{{ $title }}" class="pdf-reader-viewport absolute inset-0">
            <div data-pdf-viewer class="pdfViewer"></div>
        </div>

        @if ($secureReading)
            {{-- Filigrane au-dessus des pages : texte répété, non sélectionnable, non cliquable --}}
            <div class="secure-watermark" aria-hidden="true">
                @for ($i = 0; $i < 36; $i++)
                    <span>{{ $filigrane }}</span>
                @endfor
            </div>
        @endif
    </div>
    <p data-pdf-save-error role="alert" hidden class="m-4 rounded-lg border border-amber-500 bg-amber-50 p-4 text-sm text-amber-900">
        La position de lecture n’a pas pu être enregistrée. Elle sera réessayée lors de votre prochaine action.
    </p>
</div>

@if ($secureReading)
    {{-- Hors du bloc .secure-pdf-reader (masqué à l’impression) : c'est le message qui reste sur papier --}}
    <p class="secure-print-notice">
        Impression désactivée : ce mémoire est protégé. Le document ne peut pas être imprimé ni exporté.
    </p>
@endif
