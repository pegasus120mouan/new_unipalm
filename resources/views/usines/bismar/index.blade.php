@extends('layout.main')

@section('title', 'Usines BISMAR')

@section('page-heading')
    <div class="page-heading d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h3 class="mb-0">Usines BISMAR</h3>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('tickets.index') }}">Accueil</a></li>
                <li class="breadcrumb-item active" aria-current="page">Usines BISMAR</li>
            </ol>
        </nav>
    </div>
@endsection

@section('content')
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ $errors->first() }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
        </div>
    @endif

    <section class="row mb-3">
        <div class="col-12">
            <div class="card">
                <div class="card-body py-3">
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUsineBismarModal"
                        @disabled($availableUsines->isEmpty())>
                        <i class="bi bi-plus-lg"></i> Ajouter une usine BISMAR
                    </button>
                    @if ($availableUsines->isEmpty())
                        <span class="text-muted small ms-2">Toutes les usines sont déjà en BISMAR.</span>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <section class="row mb-3">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <i class="bi bi-funnel"></i> Recherche
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('usines.bismar.index') }}" class="row g-3 align-items-end">
                        <div class="col-md-6 col-lg-5">
                            <label for="search" class="form-label">Usine</label>
                            <input type="text" name="search" id="search" class="form-control"
                                placeholder="Rechercher une usine BISMAR..." value="{{ $search }}">
                        </div>
                        <div class="col-md-6 col-lg-4 d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-search"></i> Rechercher
                            </button>
                            <a href="{{ route('usines.bismar.index') }}" class="btn btn-secondary">
                                <i class="bi bi-arrow-counterclockwise"></i> Réinitialiser
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <section class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Liste des usines BISMAR</span>
                    <span class="text-muted">{{ $usines->total() }} usine(s)</span>
                </div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-striped table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Usine</th>
                                <th class="text-center">Tickets BISMAR</th>
                                <th class="text-end">Poids (kg)</th>
                                <th class="text-end">Montant primes</th>
                                <th class="text-center">Bordereaux</th>
                                <th class="text-center" style="width: 180px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($usines as $usine)
                                <tr>
                                    <td class="fw-semibold">
                                        <a href="{{ route('usines.bismar.show', $usine) }}" class="text-decoration-none">
                                            <i class="bi bi-award text-warning me-1"></i>
                                            {{ $usine->nom_usine }}
                                        </a>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-info">{{ number_format((int) $usine->bismar_tickets_count, 0, '', ' ') }}</span>
                                    </td>
                                    <td class="text-end">
                                        {{ number_format((float) $usine->bismar_poids_total, 0, '', ' ') }}
                                    </td>
                                    <td class="text-end fw-semibold text-success">
                                        {{ number_format((float) $usine->bismar_montant_primes, 0, '', ' ') }} FCFA
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-secondary">{{ number_format((int) $usine->bismar_bordereaux_count, 0, '', ' ') }}</span>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-inline-flex gap-1">
                                            <a href="{{ route('usines.bismar.show', $usine) }}" class="btn btn-sm btn-outline-primary">
                                                Voir
                                            </a>
                                            <form method="POST" action="{{ route('usines.bismar.destroy', $usine) }}"
                                                onsubmit="return confirm('Retirer {{ $usine->nom_usine }} des usines BISMAR ?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Retirer">
                                                    <i class="bi bi-x-lg"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        @if ($search !== '')
                                            Aucune usine BISMAR ne correspond à votre recherche.
                                        @else
                                            Aucune usine BISMAR. Cliquez sur « Ajouter une usine BISMAR ».
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($usines->hasPages())
                    <div class="card-footer">
                        {{ $usines->links() }}
                    </div>
                @endif
            </div>
        </div>
    </section>

    <div class="modal fade" id="addUsineBismarModal" tabindex="-1" aria-labelledby="addUsineBismarModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="{{ route('usines.bismar.store') }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title" id="addUsineBismarModalLabel">Ajouter une usine BISMAR</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-muted small">
                            Sélectionnez une usine existante. Lors de la création d’un ticket pour cette usine,
                            la question BISMAR (code transfert) sera proposée.
                        </p>
                        <div class="mb-0">
                            <label for="id_usine" class="form-label">Usine</label>
                            <select name="id_usine" id="id_usine"
                                class="form-select @error('id_usine') is-invalid @enderror" required>
                                <option value="">Choisir une usine…</option>
                                @foreach ($availableUsines as $option)
                                    <option value="{{ $option->id_usine }}" @selected((string) old('id_usine') === (string) $option->id_usine)>
                                        {{ $option->nom_usine }}
                                    </option>
                                @endforeach
                            </select>
                            @error('id_usine')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary" @disabled($availableUsines->isEmpty())>
                            Ajouter
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
