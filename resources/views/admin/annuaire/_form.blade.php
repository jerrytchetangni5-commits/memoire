<form class="admin-form" method="POST" action="{{ $action }}">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="admin-form-field">
        <label class="admin-form-label" for="prenom">Prénom</label>
        <input
            class="form-control admin-form-control @error('prenom') is-invalid @enderror"
            id="prenom"
            name="prenom"
            type="text"
            maxlength="100"
            value="{{ old('prenom', $etudiant?->prenom) }}"
            required
        >
        @error('prenom') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="admin-form-field">
        <label class="admin-form-label" for="nom">Nom</label>
        <input
            class="form-control admin-form-control @error('nom') is-invalid @enderror"
            id="nom"
            name="nom"
            type="text"
            maxlength="100"
            value="{{ old('nom', $etudiant?->nom) }}"
            required
        >
        @error('nom') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="admin-form-field">
        <label class="admin-form-label" for="matricule">Matricule</label>
        <input
            class="form-control admin-form-control @error('matricule') is-invalid @enderror"
            id="matricule"
            name="matricule"
            type="text"
            inputmode="numeric"
            maxlength="8"
            value="{{ old('matricule', $etudiant?->matricule) }}"
            @if (! empty($matriculeVerrouille)) readonly aria-describedby="matricule-help" @endif
            required
        >
        @if (! empty($matriculeVerrouille))
            <div class="admin-form-help" id="matricule-help">Verrouillé car un compte étudiant existe déjà pour ce matricule.</div>
        @else
            <div class="admin-form-help">8 chiffres. Ce matricule sera demandé à l’inscription.</div>
        @endif
        @error('matricule') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="admin-form-field">
        <label class="admin-form-label" for="email">Adresse e-mail</label>
        <input
            class="form-control admin-form-control @error('email') is-invalid @enderror"
            id="email"
            name="email"
            type="email"
            maxlength="150"
            value="{{ old('email', $etudiant?->email) }}"
            required
        >
        <div class="admin-form-help">L’étudiant devra saisir exactement cette adresse pour s’inscrire.</div>
        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="admin-form-field">
        <label class="admin-form-label" for="filiere_id">Filière (facultative)</label>
        <select
            class="form-select admin-form-control @error('filiere_id') is-invalid @enderror"
            id="filiere_id"
            name="filiere_id"
        >
            <option value="">Non renseignée</option>
            @foreach ($filieres as $filiere)
                <option value="{{ $filiere->id }}" @selected((string) old('filiere_id', $etudiant?->filiere_id) === (string) $filiere->id)>
                    {{ $filiere->nom }}
                </option>
            @endforeach
        </select>
        <div class="admin-form-help">Sans filière, l’étudiant pourra s’inscrire mais ne pourra pas déposer de mémoire avant la mise à jour de son compte.</div>
        @error('filiere_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="admin-form-actions">
        <button class="admin-primary-link" type="submit">{{ $submitLabel }} <i class="bi bi-arrow-right"></i></button>
        <a class="admin-secondary-link" href="{{ route('admin.annuaire.index') }}">Annuler</a>
    </div>
</form>
