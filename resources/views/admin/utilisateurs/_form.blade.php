@php
    $selectedRole = old('role', $user?->role ?? 'etudiant');
    $hasExistingPassword = (bool) ($user?->password);
@endphp

<form class="admin-form" method="POST" action="{{ $action }}">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <section class="admin-form-section">
        <div class="admin-form-section-heading">
            <span>01</span>
            <div>
                <h3>Identité</h3>
                <p>Les informations personnelles du compte.</p>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6 admin-form-field">
                <label class="admin-form-label" for="prenom">Prénom</label>
                <input
                    class="form-control admin-form-control @error('prenom') is-invalid @enderror"
                    id="prenom"
                    name="prenom"
                    type="text"
                    maxlength="100"
                    value="{{ old('prenom', $user?->prenom) }}"
                    required
                >
                @error('prenom') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-6 admin-form-field">
                <label class="admin-form-label" for="nom">Nom</label>
                <input
                    class="form-control admin-form-control @error('nom') is-invalid @enderror"
                    id="nom"
                    name="nom"
                    type="text"
                    maxlength="100"
                    value="{{ old('nom', $user?->nom) }}"
                    required
                >
                @error('nom') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </div>
        <div class="admin-form-field">
            <label class="admin-form-label" for="email">Adresse e-mail</label>
            <input
                class="form-control admin-form-control @error('email') is-invalid @enderror"
                id="email"
                name="email"
                type="email"
                maxlength="150"
                value="{{ old('email', $user?->email) }}"
                required
            >
            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </section>

    <section class="admin-form-section">
        <div class="admin-form-section-heading">
            <span>02</span>
            <div>
                <h3>Rôle et rattachement</h3>
                <p>Déterminez les accès et le parcours associé.</p>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6 admin-form-field">
                <label class="admin-form-label" for="role">Rôle</label>
                <select
                    class="form-select admin-form-control @error('role') is-invalid @enderror"
                    id="role"
                    name="role"
                    data-user-role
                    required
                >
                    <option value="etudiant" @selected($selectedRole === 'etudiant')>Étudiant</option>
                    <option value="responsable" @selected($selectedRole === 'responsable')>Responsable</option>
                    <option value="admin" @selected($selectedRole === 'admin')>Administrateur</option>
                </select>
                @error('role') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-6 admin-form-field">
                <label class="admin-form-label" for="matricule">Matricule</label>
                <input
                    class="form-control admin-form-control @error('matricule') is-invalid @enderror"
                    id="matricule"
                    name="matricule"
                    type="text"
                    inputmode="numeric"
                    maxlength="8"
                    value="{{ old('matricule', $user?->matricule) }}"
                    data-required-roles="etudiant"
                >
                <div class="admin-form-help">Obligatoire pour un étudiant (8 chiffres).</div>
                @error('matricule') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </div>
        <div class="admin-form-field">
            <label class="admin-form-label" for="filiere_id">Filière</label>
            <select
                class="form-select admin-form-control @error('filiere_id') is-invalid @enderror"
                id="filiere_id"
                name="filiere_id"
                data-required-roles="etudiant"
            >
                <option value="">Sélectionner une filière</option>
                @foreach ($filieres as $filiere)
                    <option value="{{ $filiere->id }}" @selected((string) old('filiere_id', $user?->filiere_id) === (string) $filiere->id)>
                        {{ $filiere->nom }}
                    </option>
                @endforeach
            </select>
            <div class="admin-form-help">Obligatoire pour un étudiant. Le responsable de la bibliothèque intervient sur toutes les filières.</div>
            @error('filiere_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </section>

    <section class="admin-form-section">
        <div class="admin-form-section-heading">
            <span>03</span>
            <div>
                <h3>Sécurité du compte</h3>
                <p>Le mot de passe n’est utilisé que pour les rôles administrateur et responsable.</p>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6 admin-form-field">
                <label class="admin-form-label" for="password">Mot de passe</label>
                <input
                    class="form-control admin-form-control @error('password') is-invalid @enderror"
                    id="password"
                    name="password"
                    type="password"
                    minlength="8"
                    autocomplete="new-password"
                    data-required-roles="admin,responsable"
                    data-optional-if-existing="true"
                    data-has-existing-value="{{ $hasExistingPassword ? 'true' : 'false' }}"
                >
                <div class="admin-form-help">
                    @if ($user)
                        Laissez vide pour conserver le mot de passe actuel.
                    @else
                        Obligatoire pour un administrateur ou un responsable.
                    @endif
                </div>
                @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-6 admin-form-field">
                <label class="admin-form-label" for="password_confirmation">Confirmer le mot de passe</label>
                <input
                    class="form-control admin-form-control"
                    id="password_confirmation"
                    name="password_confirmation"
                    type="password"
                    minlength="8"
                    autocomplete="new-password"
                    data-required-roles="admin,responsable"
                    data-optional-if-existing="true"
                    data-has-existing-value="{{ $hasExistingPassword ? 'true' : 'false' }}"
                >
            </div>
        </div>
    </section>

    <div class="admin-form-actions">
        <button class="admin-primary-link" type="submit">
            <i class="bi bi-check2"></i> {{ $submitLabel }}
        </button>
        <a class="admin-secondary-link" href="{{ route('admin.utilisateurs.index') }}">Annuler</a>
    </div>
</form>
