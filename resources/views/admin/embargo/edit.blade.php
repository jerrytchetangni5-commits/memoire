@extends('layouts.admin')

@section('title', 'Gestion de l’embargo')
@section('heading', 'Gestion de l’embargo')

@section('content')
    <div class="admin-screen">
        <section class="admin-page-banner admin-page-banner-compact">
            <div class="admin-page-banner-copy">
                <p class="admin-banner-kicker"><i class="bi bi-hourglass-split"></i> PARAMÈTRE DE PUBLICATION</p>
                <p class="admin-banner-description">
                    Définissez le délai global avant la publication des mémoires validés.
                </p>
            </div>
        </section>

        <section class="admin-panel admin-form-panel">
            <header class="admin-panel-heading">
                <div>
                    <p class="admin-panel-kicker">RÈGLE GLOBALE</p>
                    <h2>Délai avant publication</h2>
                    <p>Cette durée s’applique à tous les mémoires lors de leur validation.</p>
                </div>
                <span class="admin-panel-icon" aria-hidden="true"><i class="bi bi-hourglass-split"></i></span>
            </header>
            <div class="admin-form-body">
                <form class="admin-form" method="POST" action="{{ route('admin.embargo.update') }}">
                    @csrf
                    @method('PATCH')

                    <div class="admin-form-field">
                        <label class="admin-form-label" for="embargo_duration_days">Durée de l’embargo (en jours)</label>
                        <input
                            class="form-control admin-form-control @error('embargo_duration_days') is-invalid @enderror"
                            id="embargo_duration_days"
                            name="embargo_duration_days"
                            type="number"
                            min="0"
                            max="36500"
                            step="1"
                            value="{{ old('embargo_duration_days', $settings->embargo_duration_days) }}"
                            required
                        >
                        @error('embargo_duration_days')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <p class="admin-form-help">
                            Le délai commence à la validation du mémoire. Une valeur de 0 permet une publication immédiate.
                            Les mémoires déjà validés conservent leur date de publication prévue.
                        </p>
                    </div>

                    <div class="admin-form-actions">
                        <button class="admin-primary-link" type="submit">
                            Enregistrer le délai <i class="bi bi-arrow-right"></i>
                        </button>
                    </div>
                </form>
            </div>
        </section>
    </div>
@endsection
