@extends('layout.main')

@section('title', 'Usine BISMAR — '.$usine->nom_usine)

@section('page-heading')
    <div class="page-heading d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h3 class="mb-1">Usine BISMAR — {{ $usine->nom_usine }}</h3>
            <small class="text-muted">Tickets avec code transfert</small>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('tickets.bismar', ['usine_id' => $usine->id_usine]) }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-ticket-perforated"></i> Tickets BISMAR
            </a>
            <a href="{{ route('bordereaux-bismar.index') }}" class="btn btn-outline-success btn-sm">
                <i class="bi bi-file-earmark-text"></i> Bordereaux BISMAR
            </a>
            <a href="{{ route('usines.bismar.index') }}" class="btn btn-secondary btn-sm">
                <i class="bi bi-arrow-left"></i> Retour
            </a>
        </div>
    </div>
@endsection

@section('content')
    <section class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="card h-100 border-0 text-white" style="background-color: #0d6efd;">
                <div class="card-body">
                    <div class="small opacity-75">Tickets BISMAR</div>
                    <div class="fw-bold fs-4">{{ number_format($stats['tickets_count'], 0, '', ' ') }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card h-100 border-0 text-white" style="background-color: #fd7e14;">
                <div class="card-body">
                    <div class="small opacity-75">Poids total</div>
                    <div class="fw-bold fs-4">{{ number_format($stats['poids_total'], 0, '', ' ') }} kg</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card h-100 border-0 text-white" style="background-color: #198754;">
                <div class="card-body">
                    <div class="small opacity-75">Montant primes</div>
                    <div class="fw-bold fs-4">{{ number_format($stats['montant_primes'], 0, '', ' ') }} FCFA</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card h-100 border-0 text-white" style="background-color: #6f42c1;">
                <div class="card-body">
                    <div class="small opacity-75">Dans un bordereau</div>
                    <div class="fw-bold fs-4">{{ number_format($stats['en_bordereau'], 0, '', ' ') }}</div>
                </div>
            </div>
        </div>
    </section>

    <section class="row mb-3">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <i class="bi bi-funnel"></i> Filtres
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('usines.bismar.show', $usine) }}" class="row g-3 align-items-end">
                        <div class="col-md-3">
                            <label for="date_debut" class="form-label">Date début</label>
                            <input type="date" name="date_debut" id="date_debut" class="form-control"
                                value="{{ $filters['date_debut'] }}">
                        </div>
                        <div class="col-md-3">
                            <label for="date_fin" class="form-label">Date fin</label>
                            <input type="date" name="date_fin" id="date_fin" class="form-control"
                                value="{{ $filters['date_fin'] }}">
                        </div>
                        <div class="col-md-3">
                            <label for="code_transfert" class="form-label">Code transfert</label>
                            <input type="text" name="code_transfert" id="code_transfert" class="form-control"
                                value="{{ $filters['code_transfert'] }}" placeholder="Code…">
                        </div>
                        <div class="col-md-3 d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-search"></i> Filtrer
                            </button>
                            <a href="{{ route('usines.bismar.show', $usine) }}" class="btn btn-outline-secondary">
                                Réinitialiser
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
                    <span>Tickets BISMAR</span>
                    <span class="text-muted">{{ $tickets->total() }} ticket(s)</span>
                </div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-striped table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>N° ticket</th>
                                <th>Code transfert</th>
                                <th>Agent</th>
                                <th class="text-end">Poids</th>
                                <th class="text-end">Prime</th>
                                <th>Bordereau BISMAR</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($tickets as $ticket)
                                @php
                                    $prime = (float) ($ticket->prime_bismar ?? 0);
                                    $montant = $prime * (float) ($ticket->poids ?? 0);
                                @endphp
                                <tr>
                                    <td>{{ $ticket->date_ticket?->format('d/m/Y') ?? '—' }}</td>
                                    <td class="fw-semibold">{{ $ticket->numero_ticket }}</td>
                                    <td><span class="badge bg-primary">{{ $ticket->code_transfert }}</span></td>
                                    <td>{{ $ticket->agent?->full_name ?? '—' }}</td>
                                    <td class="text-end">{{ number_format((float) $ticket->poids, 0, '', ' ') }}</td>
                                    <td class="text-end">
                                        @if ($prime > 0)
                                            {{ number_format($montant, 0, '', ' ') }} FCFA
                                            <div class="small text-muted">{{ number_format($prime, 0, '', ' ') }}/kg</div>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($ticket->numero_bordereau_bismar)
                                            <span class="badge bg-success">{{ $ticket->numero_bordereau_bismar }}</span>
                                        @else
                                            <span class="badge bg-secondary">Non lié</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">
                                        Aucun ticket BISMAR pour cette usine.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($tickets->hasPages())
                    <div class="card-footer">
                        {{ $tickets->links() }}
                    </div>
                @endif
            </div>
        </div>
    </section>
@endsection
