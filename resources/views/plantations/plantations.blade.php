@extends('layout.main')

@section('title', 'Liste des plantations')

@section('page-heading')
    <div class="page-heading d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h3>Liste des plantations</h3>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('tickets.index') }}">Accueil</a></li>
                <li class="breadcrumb-item active" aria-current="page">Plantations</li>
            </ol>
        </nav>
    </div>
@endsection

@section('content')
    <style>
        .plantations-list-header th {
            color: #fff !important;
            font-size: 0.78rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            border-bottom: none;
            white-space: nowrap;
            background: #111;
        }

        .plantations-io-label {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            color: #1e3a5f;
            font-weight: 700;
            font-size: 0.95rem;
            white-space: nowrap;
        }

        .plantations-io-label i {
            color: #2f6fed;
            font-size: 1.15rem;
        }

        .plantations-io-btn {
            width: 72px;
            height: 72px;
            border: none;
            border-radius: 12px;
            display: inline-flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.2rem;
            font-weight: 700;
            font-size: 0.72rem;
            letter-spacing: 0.02em;
            text-transform: uppercase;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }

        .plantations-io-btn i {
            font-size: 1.45rem;
            line-height: 1;
        }

        .plantations-io-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }

        .plantations-io-btn:disabled {
            opacity: 0.65;
            transform: none;
            box-shadow: none;
        }

        .plantations-io-btn--pdf {
            background: #ffe4e6;
            color: #e11d48;
        }

        .plantations-io-btn--csv {
            background: #f3e8ff;
            color: #7c3aed;
        }

        .plantations-io-btn--xls {
            background: #dcfce7;
            color: #15803d;
        }

        .plantations-io-btn--import {
            background: #dbeafe;
            color: #1d4ed8;
        }
    </style>

    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="card mb-0">
                <div class="card-body">
                    <div class="text-muted small">Plantations (champs)</div>
                    <h3 class="mb-0 fw-bold" id="statPlantations">—</h3>
                    <div class="text-muted small" id="statPlanteurs"></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card mb-0">
                <div class="card-body">
                    <div class="text-muted small">Superficie totale</div>
                    <h3 class="mb-0 fw-bold" id="statSuperficie">—</h3>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card mb-0">
                <div class="card-body">
                    <div class="text-muted small">Parcelles tracées (GPS)</div>
                    <h3 class="mb-0 fw-bold" id="statTracees">—</h3>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <form id="filtersForm" class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label class="form-label small mb-1" for="filterQ">Planteur, N° fiche, téléphone ou N° champ</label>
                    <input type="text" class="form-control" id="filterQ" placeholder="Rechercher...">
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1" for="filterRegion">Région</label>
                    <select class="form-select" id="filterRegion">
                        <option value="">Toutes les régions</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1" for="filterVillage">Sous-préf. / village</label>
                    <input type="text" class="form-control" id="filterVillage" placeholder="Village...">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-fill"><i class="bi bi-search"></i></button>
                    <button type="button" class="btn btn-outline-secondary flex-fill" id="resetFilters" title="Réinitialiser">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body py-3">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="plantations-io-label">
                    <i class="bi bi-download"></i>
                    Exporter les données
                </span>
                <button type="button" class="plantations-io-btn plantations-io-btn--pdf" id="plantationsExportPdfBtn" title="Exporter en PDF">
                    <i class="bi bi-file-earmark-pdf"></i>
                    <span>PDF</span>
                </button>
                <button type="button" class="plantations-io-btn plantations-io-btn--csv" id="plantationsExportCsvBtn" title="Exporter en CSV">
                    <i class="bi bi-filetype-csv"></i>
                    <span>CSV</span>
                </button>
                <button type="button" class="plantations-io-btn plantations-io-btn--xls" id="plantationsExportXlsBtn" title="Exporter en Excel">
                    <i class="bi bi-file-earmark-excel"></i>
                    <span>XLS</span>
                </button>
                <span class="plantations-io-label ms-2">
                    <i class="bi bi-upload"></i>
                    Importer
                </span>
                <button type="button" class="plantations-io-btn plantations-io-btn--import" id="plantationsImportBtn" title="Importer des plantations" data-bs-toggle="modal" data-bs-target="#importPlantationsModal">
                    <i class="bi bi-filetype-csv"></i>
                    <span>CSV</span>
                </button>
            </div>
            <div class="text-muted small mt-2">L'export reprend les filtres de recherche en cours. L'import ajoute des plantations à des planteurs déjà enregistrés.</div>
        </div>
    </div>

    <div id="plantationsError" class="alert alert-danger d-none" role="alert"></div>
    <div id="plantationsSuccess" class="alert alert-success d-none" role="status"></div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span>Plantations et planteurs associés</span>
            <div class="d-flex align-items-center gap-2">
                <span class="text-muted small" id="paginationInfoTop"></span>
                <span class="text-muted small" id="loadedAt"></span>
                <button type="button" class="btn btn-sm btn-outline-primary" id="refreshPlantations" title="Relire les données du serveur (nouvelles synchronisations)">
                    <i class="bi bi-arrow-clockwise"></i> Actualiser
                </button>
            </div>
        </div>
        <div class="card-body">
            <div id="loader" class="text-center py-5">
                <div class="spinner-border text-primary" role="status"></div>
                <div class="text-muted mt-3">Chargement des plantations...</div>
            </div>

            <div class="table-responsive d-none" id="tableWrapper">
                <table class="table table-striped table-hover align-middle mb-0">
                    <thead class="plantations-list-header">
                        <tr>
                            <th>N° champ</th>
                            <th>Région</th>
                            <th>Sous-préfecture</th>
                            <th>Village</th>
                            <th>Culture</th>
                            <th class="text-end">Superficie (ha)</th>
                            <th>Parcelle</th>
                            <th>Planteur</th>
                            <th>Téléphone</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="plantationsTbody"></tbody>
                </table>
            </div>

            <div id="paginationContainer" class="d-none justify-content-between align-items-center flex-wrap gap-2 mt-3">
                <div class="text-muted small" id="paginationInfo"></div>
                <nav>
                    <ul class="pagination mb-0" id="paginationNav"></ul>
                </nav>
            </div>
        </div>
    </div>

    <div class="modal fade" id="plantationDeleteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title text-danger"><i class="bi bi-trash me-2"></i>Supprimer la plantation</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <div id="plantationDeleteError" class="alert alert-danger d-none"></div>
                    <p class="mb-2">Voulez-vous vraiment supprimer la plantation <code id="plantationDeleteCode" class="text-danger"></code> ?</p>
                    <ul class="list-unstyled small mb-2">
                        <li><span class="text-muted">Planteur :</span> <span id="plantationDeletePlanteur"></span></li>
                        <li><span class="text-muted">Champ :</span> <span id="plantationDeleteDetail"></span></li>
                    </ul>
                    <p class="text-muted small mb-0">La culture et sa parcelle tracée seront supprimées définitivement. Le planteur et ses autres plantations sont conservés.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="button" class="btn btn-danger" id="plantationDeleteConfirm">
                        <i class="bi bi-trash"></i> Supprimer
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="importPlantationsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="bi bi-upload me-2"></i>Importer des plantations (CSV)</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small mb-2">
                        Colonnes attendues : <code>numero_fiche</code>, <code>culture</code>, <code>superficie_ha</code>,
                        <code>age_culture</code>, <code>mode_culture</code>, <code>production_estimee_kg</code>,
                        <code>region</code>, <code>sous_prefecture_village</code>, <code>village</code>,
                        <code>latitude</code>, <code>longitude</code>.
                    </p>
                    <p class="text-muted small mb-3">
                        Le n° de fiche doit correspondre à un planteur déjà enregistré.
                        Une plantation identique (même culture, superficie et village) est ignorée.
                        <a href="{{ route('plantations.liste.import-modele') }}">Télécharger le modèle</a>
                    </p>
                    <div class="mb-0">
                        <label for="importPlantationsFile" class="form-label">Fichier CSV</label>
                        <input type="file" id="importPlantationsFile" class="form-control" accept=".csv,text/csv">
                    </div>
                    <div id="importPlantationsFeedback" class="alert d-none mt-3 mb-0" role="alert"></div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="button" class="btn btn-primary" id="confirmImportPlantationsBtn">
                        <i class="bi bi-upload"></i> Importer
                    </button>
                </div>
            </div>
        </div>
    </div>

    @include('plantations.partials.champ-edit-modal')
@endsection

@push('scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.31/jspdf.plugin.autotable.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const apiUrl = @json(route('plantations.api'));
            const logoUrl = @json(asset('assets/images/logo/logo.png'));
            const baseUrl = @json(url('/plantations'));
            const csrfToken = @json(csrf_token());
            const limit = 15;
            let currentPage = 1;
            let regionsLoaded = false;
            let rowsByChampId = {};
            let plantationToDelete = null;
            const deleteModal = new bootstrap.Modal(document.getElementById('plantationDeleteModal'));
            const deleteErrorEl = document.getElementById('plantationDeleteError');
            const successEl = document.getElementById('plantationsSuccess');

            const loaderEl = document.getElementById('loader');
            const errorEl = document.getElementById('plantationsError');
            const tableWrapper = document.getElementById('tableWrapper');
            const tbodyEl = document.getElementById('plantationsTbody');
            const paginationContainer = document.getElementById('paginationContainer');
            const paginationNav = document.getElementById('paginationNav');

            function escapeHtml(value) {
                return String(value ?? '')
                    .replaceAll('&', '&amp;')
                    .replaceAll('<', '&lt;')
                    .replaceAll('>', '&gt;')
                    .replaceAll('"', '&quot;');
            }

            function fmtHa(value) {
                const number = Number(value);
                if (!Number.isFinite(number) || number <= 0) return '—';
                return number.toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }

            function render(rows) {
                rowsByChampId = {};
                rows.forEach(function (row) {
                    if (row.champ_id) rowsByChampId[row.champ_id] = row;
                });
                if (!rows.length) {
                    tbodyEl.innerHTML = '<tr><td colspan="10" class="text-center text-muted py-4">Aucune plantation trouvée.</td></tr>';
                    return;
                }
                tbodyEl.innerHTML = rows.map(function (row) {
                    const planteurUrl = `${baseUrl}/${encodeURIComponent(row.planteur_id)}`;
                    const champUrl = row.champ_id
                        ? `${baseUrl}/${encodeURIComponent(row.planteur_id)}/champs/${encodeURIComponent(row.champ_id)}`
                        : `${planteurUrl}/champs`;
                    const superficie = row.superficie_ha > 0 ? row.superficie_ha : row.superficie_gps;
                    const parcelle = row.parcelle_tracee
                        ? `<span class="badge bg-success">Tracée</span>${row.superficie_gps > 0 ? ` <small class="text-muted">${fmtHa(row.superficie_gps)} ha GPS</small>` : ''}`
                        : '<span class="badge bg-secondary">Non tracée</span>';
                    return `
                        <tr>
                            <td><a href="${champUrl}" class="text-decoration-none" title="Détail du champ"><code class="text-danger">${escapeHtml(row.numero_champ)}</code></a></td>
                            <td>${escapeHtml(row.region || '—')}</td>
                            <td>${escapeHtml(row.sous_prefecture || '—')}</td>
                            <td>${escapeHtml(row.village || '—')}</td>
                            <td>${escapeHtml(row.type_culture || '—')}</td>
                            <td class="text-end fw-semibold">${fmtHa(superficie)}</td>
                            <td class="text-nowrap">${parcelle}</td>
                            <td>
                                <a href="${planteurUrl}" class="fw-semibold text-decoration-none">${escapeHtml(row.planteur_nom || '—')}</a>
                                <div class="small text-muted">${escapeHtml(row.numero_fiche || '')}</div>
                            </td>
                            <td>${escapeHtml(row.telephone || '—')}</td>
                            <td class="text-end text-nowrap">
                                <a class="btn btn-sm btn-outline-primary" href="${champUrl}" title="Détail du champ"><i class="bi bi-eye"></i></a>
                                <a class="btn btn-sm btn-outline-secondary ms-1" href="${planteurUrl}" title="Fiche du planteur"><i class="bi bi-person"></i></a>
                                ${row.champ_id ? `<button type="button" class="btn btn-sm btn-outline-success ms-1 btn-edit-plantation" data-champ-id="${escapeHtml(row.champ_id)}" title="Modifier le champ"><i class="bi bi-pencil"></i></button>` : ''}
                                ${row.champ_id ? `<button type="button" class="btn btn-sm btn-outline-danger ms-1 btn-delete-plantation" data-champ-id="${escapeHtml(row.champ_id)}" title="Supprimer la plantation"><i class="bi bi-trash"></i></button>` : ''}
                            </td>
                        </tr>
                    `;
                }).join('');
            }

            function renderStats(data) {
                document.getElementById('statPlantations').textContent = (data.total || 0).toLocaleString('fr-FR');
                document.getElementById('statPlanteurs').textContent = `${(data.nb_planteurs || 0).toLocaleString('fr-FR')} planteur(s)`;
                document.getElementById('statSuperficie').textContent = `${fmtHa(data.superficie_totale)} ha`;
                document.getElementById('statTracees').textContent =
                    `${(data.parcelles_tracees || 0).toLocaleString('fr-FR')} / ${(data.total || 0).toLocaleString('fr-FR')}`;
            }

            function renderRegions(regions) {
                if (regionsLoaded) return;
                regionsLoaded = true;
                const select = document.getElementById('filterRegion');
                (regions || []).forEach(function (region) {
                    const option = document.createElement('option');
                    option.value = region;
                    option.textContent = region;
                    select.appendChild(option);
                });
            }

            function renderPagination(data) {
                const total = data.total || 0;
                const totalPages = data.total_pages || 1;
                currentPage = data.page || 1;
                if (!total) {
                    paginationContainer.classList.add('d-none');
                    paginationContainer.classList.remove('d-flex');
                    document.getElementById('paginationInfoTop').textContent = '';
                    return;
                }
                paginationContainer.classList.remove('d-none');
                paginationContainer.classList.add('d-flex');

                const start = (currentPage - 1) * limit + 1;
                const end = Math.min(currentPage * limit, total);
                const info = `Affichage ${start} - ${end} sur ${total} plantations`;
                document.getElementById('paginationInfo').textContent = info;
                document.getElementById('paginationInfoTop').textContent = info;

                let startPage = Math.max(1, currentPage - 2);
                const endPage = Math.min(totalPages, startPage + 4);
                if (endPage - startPage < 4) startPage = Math.max(1, endPage - 4);

                let html = `<li class="page-item ${currentPage === 1 ? 'disabled' : ''}"><a class="page-link" href="#" data-page="${currentPage - 1}">Précédent</a></li>`;
                for (let page = startPage; page <= endPage; page++) {
                    html += `<li class="page-item ${page === currentPage ? 'active' : ''}"><a class="page-link" href="#" data-page="${page}">${page}</a></li>`;
                }
                html += `<li class="page-item ${currentPage === totalPages ? 'disabled' : ''}"><a class="page-link" href="#" data-page="${currentPage + 1}">Suivant</a></li>`;
                paginationNav.innerHTML = html;
            }

            const refreshBtn = document.getElementById('refreshPlantations');
            const loadedAtEl = document.getElementById('loadedAt');
            let lastPage = 1;

            async function load(page, refresh = false) {
                lastPage = page;
                loaderEl.classList.remove('d-none');
                errorEl.classList.add('d-none');
                errorEl.classList.remove('alert-warning');
                errorEl.classList.add('alert-danger');
                refreshBtn.disabled = true;
                const params = new URLSearchParams({
                    action: 'plantations',
                    page: page,
                    limit: limit,
                    q: document.getElementById('filterQ').value.trim(),
                    region: document.getElementById('filterRegion').value,
                    village: document.getElementById('filterVillage').value.trim(),
                });
                if (refresh) params.set('refresh', '1');
                try {
                    const res = await fetch(`${apiUrl}?${params}`, { cache: 'no-store' });
                    const json = await res.json();
                    if (!res.ok || !json?.success) {
                        throw new Error(json?.error || json?.message || 'Impossible de charger les plantations.');
                    }
                    const data = json.data || {};
                    renderRegions(data.regions);
                    renderStats(data);
                    render(data.plantations || []);
                    renderPagination(data);
                    loadedAtEl.textContent = data.loaded_at
                        ? `· données du ${new Date(data.loaded_at).toLocaleString('fr-FR', { dateStyle: 'short', timeStyle: 'medium' })}`
                        : '';
                    if (data.stale && data.warning) {
                        errorEl.classList.remove('alert-danger');
                        errorEl.classList.add('alert-warning');
                        errorEl.textContent = data.warning;
                        errorEl.classList.remove('d-none');
                    }
                    tableWrapper.classList.remove('d-none');
                } catch (error) {
                    errorEl.classList.remove('alert-warning');
                    errorEl.classList.add('alert-danger');
                    errorEl.textContent = error.message || String(error);
                    errorEl.classList.remove('d-none');
                } finally {
                    loaderEl.classList.add('d-none');
                    refreshBtn.disabled = false;
                }
            }

            refreshBtn.addEventListener('click', function () { load(lastPage, true); });

            tbodyEl.addEventListener('click', function (event) {
                const editButton = event.target.closest('.btn-edit-plantation');
                if (editButton) {
                    const row = rowsByChampId[editButton.dataset.champId];
                    if (!row) return;
                    window.openChampEdit({
                        planteurId: row.planteur_id,
                        champId: row.champ_id,
                        onDone: function () {
                            successEl.textContent = `Champ ${row.numero_champ} modifié.`;
                            successEl.classList.remove('d-none');
                            load(lastPage);
                        },
                    });
                    return;
                }

                const button = event.target.closest('.btn-delete-plantation');
                if (!button) return;
                const row = rowsByChampId[button.dataset.champId];
                if (!row) return;
                plantationToDelete = row;
                deleteErrorEl.classList.add('d-none');
                document.getElementById('plantationDeleteCode').textContent = row.numero_champ || '';
                document.getElementById('plantationDeletePlanteur').textContent =
                    [row.planteur_nom, row.numero_fiche].filter(Boolean).join(' · ') || '—';
                document.getElementById('plantationDeleteDetail').textContent = [
                    row.type_culture,
                    row.superficie_ha > 0 ? `${fmtHa(row.superficie_ha)} ha` : null,
                    [row.village, row.sous_prefecture].filter(Boolean).join(', ') || null,
                ].filter(Boolean).join(' · ') || '—';
                deleteModal.show();
            });

            document.getElementById('plantationDeleteConfirm').addEventListener('click', async function () {
                if (!plantationToDelete) return;
                const button = this;
                const label = button.innerHTML;
                button.disabled = true;
                button.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Suppression...';
                try {
                    const res = await fetch(apiUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({
                            action: 'delete_champ',
                            champ_id: plantationToDelete.champ_id,
                            planteur_id: plantationToDelete.planteur_id,
                        }),
                    });
                    const json = await res.json().catch(() => ({}));
                    if (!res.ok || !json?.success) {
                        throw new Error(json?.error || json?.message || 'Suppression impossible.');
                    }
                    deleteModal.hide();
                    successEl.textContent = `Plantation ${plantationToDelete.numero_champ} supprimée.`;
                    successEl.classList.remove('d-none');
                    plantationToDelete = null;
                    await load(lastPage);
                } catch (error) {
                    deleteErrorEl.textContent = error.message || String(error);
                    deleteErrorEl.classList.remove('d-none');
                } finally {
                    button.disabled = false;
                    button.innerHTML = label;
                }
            });

            paginationNav.addEventListener('click', function (event) {
                event.preventDefault();
                const target = event.target.closest('[data-page]');
                if (!target || target.parentElement.classList.contains('disabled')) return;
                load(parseInt(target.dataset.page, 10));
            });

            document.getElementById('filtersForm').addEventListener('submit', function (event) {
                event.preventDefault();
                load(1);
            });
            document.getElementById('filterRegion').addEventListener('change', function () { load(1); });
            document.getElementById('resetFilters').addEventListener('click', function () {
                document.getElementById('filtersForm').reset();
                load(1);
            });

            const EXPORT_HEADERS = [
                'N° champ', 'Région', 'Sous-préfecture', 'Village', 'Culture',
                'Superficie (ha)', 'Parcelle', 'Nom', 'Prénom', 'N° fiche', 'Téléphone',
                'Latitude planteur', 'Longitude planteur',
                'Latitude plantation', 'Longitude plantation',
            ];

            function exportFileStamp() {
                return new Date().toLocaleDateString('fr-FR').replace(/\//g, '-');
            }

            function exportHa(value) {
                const number = Number(value);
                if (!Number.isFinite(number) || number <= 0) return '';
                return number.toFixed(2).replace('.', ',');
            }

            /** nom_prenoms API : premier mot = nom, reste = prénom(s) */
            function splitPlanteurNom(fullName) {
                const parts = String(fullName || '').trim().split(/\s+/).filter(Boolean);
                if (!parts.length) return { nom: '', prenom: '' };
                if (parts.length === 1) return { nom: parts[0], prenom: '' };
                return { nom: parts[0], prenom: parts.slice(1).join(' ') };
            }

            function plantationExportRows(rows) {
                return rows.map(function (row) {
                    const superficie = row.superficie_ha > 0 ? row.superficie_ha : row.superficie_gps;
                    const name = splitPlanteurNom(row.planteur_nom);
                    return [
                        row.numero_champ || '',
                        row.region || '',
                        row.sous_prefecture || '',
                        row.village || '',
                        row.type_culture || '',
                        exportHa(superficie),
                        row.parcelle_tracee ? 'Tracée' : 'Non tracée',
                        name.nom,
                        name.prenom,
                        row.numero_fiche || '',
                        row.telephone || '',
                        row.planteur_latitude || '',
                        row.planteur_longitude || '',
                        row.plantation_latitude || '',
                        row.plantation_longitude || '',
                    ];
                });
            }

            async function fetchAllPlantations() {
                const params = new URLSearchParams({
                    action: 'plantations',
                    all: '1',
                    q: document.getElementById('filterQ').value.trim(),
                    region: document.getElementById('filterRegion').value,
                    village: document.getElementById('filterVillage').value.trim(),
                });
                const res = await fetch(`${apiUrl}?${params}`, {
                    cache: 'no-store',
                    headers: { 'Accept': 'application/json' },
                    credentials: 'same-origin',
                });
                const json = await res.json().catch(function () { return {}; });
                if (!res.ok || !json?.success) {
                    throw new Error(json?.error || json?.message || 'Impossible de charger les plantations à exporter.');
                }
                const rows = json.data?.plantations || [];
                if (!rows.length) {
                    throw new Error('Aucune plantation à exporter.');
                }
                return rows;
            }

            function downloadBlob(content, filename, mime) {
                const blob = new Blob([content], { type: mime });
                const url = URL.createObjectURL(blob);
                const link = document.createElement('a');
                link.href = url;
                link.download = filename;
                document.body.appendChild(link);
                link.click();
                link.remove();
                URL.revokeObjectURL(url);
            }

            function rowsToCsv(body) {
                const lines = [EXPORT_HEADERS.join(';')];
                body.forEach(function (row) {
                    lines.push(row.map(function (cell, index) {
                        const text = String(cell ?? '').replace(/;/g, ',');
                        if (index === 10 && text !== '') {
                            return '="' + text.replace(/"/g, '""') + '"';
                        }
                        return text;
                    }).join(';'));
                });
                return '\uFEFF' + lines.join('\n');
            }

            function rowsToXls(body) {
                const head = EXPORT_HEADERS.map(function (header) {
                    return `<th>${escapeHtml(header)}</th>`;
                }).join('');
                const rows = body.map(function (row) {
                    return '<tr>' + row.map(function (cell) {
                        return `<td style="mso-number-format:'\\@';">${escapeHtml(cell)}</td>`;
                    }).join('') + '</tr>';
                }).join('');
                return '\uFEFF<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta charset="UTF-8"></head><body><table><thead><tr>'
                    + head + '</tr></thead><tbody>' + rows + '</tbody></table></body></html>';
            }

            function loadLogoDataUrl(url) {
                return new Promise(function (resolve) {
                    if (!url) {
                        resolve(null);
                        return;
                    }
                    const img = new Image();
                    img.onload = function () {
                        const canvas = document.createElement('canvas');
                        canvas.width = img.naturalWidth || img.width;
                        canvas.height = img.naturalHeight || img.height;
                        const ctx = canvas.getContext('2d');
                        ctx.drawImage(img, 0, 0);
                        try {
                            resolve(canvas.toDataURL('image/png'));
                        } catch (error) {
                            resolve(null);
                        }
                    };
                    img.onerror = function () { resolve(null); };
                    img.src = url;
                });
            }

            async function exportPdf(body) {
                if (!window.jspdf || typeof window.jspdf.jsPDF !== 'function') {
                    throw new Error('Bibliothèque PDF indisponible. Rechargez la page.');
                }
                const { jsPDF } = window.jspdf;
                const doc = new jsPDF('l', 'mm', 'a4');
                const logoData = await loadLogoDataUrl(logoUrl);
                const date = new Date().toLocaleString('fr-FR');
                const filters = [];
                const q = document.getElementById('filterQ').value.trim();
                const region = document.getElementById('filterRegion').value;
                const village = document.getElementById('filterVillage').value.trim();
                if (q) filters.push('Recherche : ' + q);
                if (region) filters.push('Région : ' + region);
                if (village) filters.push('Village : ' + village);
                const subtitle = `Généré le ${date}  ·  ${body.length} plantation(s)`
                    + (filters.length ? '  ·  ' + filters.join('  ·  ') : '');

                function drawHeader() {
                    const pageWidth = doc.internal.pageSize.getWidth();
                    if (logoData) {
                        doc.addImage(logoData, 'PNG', 8, 6, 24, 24);
                    }
                    const textX = logoData ? 36 : 10;
                    doc.setFont('helvetica', 'bold');
                    doc.setFontSize(16);
                    doc.setTextColor(0, 128, 0);
                    doc.text('UNIPALM COOP - CA', textX, 14);
                    doc.setFont('helvetica', 'normal');
                    doc.setFontSize(9);
                    doc.setTextColor(46, 125, 50);
                    doc.text('Société Coopérative Agricole Unie pour le Palmier', textX, 20);

                    doc.setFont('helvetica', 'bold');
                    doc.setFontSize(12);
                    doc.setTextColor(17, 17, 17);
                    doc.text('LISTE DES PLANTATIONS', pageWidth / 2, 30, { align: 'center' });
                    doc.setFont('helvetica', 'normal');
                    doc.setFontSize(8);
                    doc.setTextColor(80, 80, 80);
                    doc.text(subtitle, pageWidth / 2, 35, { align: 'center' });

                    doc.setDrawColor(0, 128, 0);
                    doc.setLineWidth(0.4);
                    doc.line(8, 38, pageWidth - 8, 38);
                }

                doc.autoTable({
                    head: [EXPORT_HEADERS],
                    body: body,
                    startY: 42,
                    styles: { fontSize: 7, cellPadding: 1.5 },
                    headStyles: { fillColor: [17, 17, 17], textColor: 255, fontStyle: 'bold' },
                    alternateRowStyles: { fillColor: [245, 247, 250] },
                    margin: { top: 42, left: 8, right: 8, bottom: 12 },
                    didDrawPage: function () {
                        drawHeader();
                    },
                });

                doc.save(`plantations_${exportFileStamp()}.pdf`);
            }

            async function withExportLoading(button, handler) {
                const original = button.innerHTML;
                button.disabled = true;
                button.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
                errorEl.classList.add('d-none');
                try {
                    const rows = plantationExportRows(await fetchAllPlantations());
                    await handler(rows);
                } catch (error) {
                    errorEl.textContent = error?.message || String(error);
                    errorEl.classList.remove('d-none');
                } finally {
                    button.disabled = false;
                    button.innerHTML = original;
                }
            }

            document.getElementById('plantationsExportPdfBtn').addEventListener('click', function () {
                withExportLoading(this, exportPdf);
            });
            document.getElementById('plantationsExportCsvBtn').addEventListener('click', function () {
                const stamp = exportFileStamp();
                withExportLoading(this, function (rows) {
                    downloadBlob(rowsToCsv(rows), `plantations_${stamp}.csv`, 'text/csv;charset=utf-8;');
                });
            });
            document.getElementById('plantationsExportXlsBtn').addEventListener('click', function () {
                const stamp = exportFileStamp();
                withExportLoading(this, function (rows) {
                    downloadBlob(rowsToXls(rows), `plantations_${stamp}.xls`, 'application/vnd.ms-excel');
                });
            });

            function parsePlantationCsv(text) {
                const normalized = text.replace(/^\uFEFF/, '').replace(/\r\n/g, '\n').replace(/\r/g, '\n');
                const lines = normalized.split('\n').filter(function (line) { return line.trim() !== ''; });
                if (lines.length < 2) {
                    throw new Error('Le fichier CSV est vide ou invalide.');
                }

                const delimiter = lines[0].includes(';') ? ';' : ',';
                function splitLine(line) {
                    const cells = [];
                    let current = '';
                    let inQuotes = false;
                    for (let i = 0; i < line.length; i++) {
                        const char = line[i];
                        if (char === '"') {
                            if (inQuotes && line[i + 1] === '"') {
                                current += '"';
                                i++;
                            } else {
                                inQuotes = !inQuotes;
                            }
                        } else if (char === delimiter && !inQuotes) {
                            cells.push(current.trim());
                            current = '';
                        } else {
                            current += char;
                        }
                    }
                    cells.push(current.trim());
                    return cells;
                }

                const headers = splitLine(lines[0]);
                const rows = [];
                for (let i = 1; i < lines.length; i++) {
                    const cells = splitLine(lines[i]);
                    const row = {};
                    headers.forEach(function (header, index) {
                        row[header] = cells[index] ?? '';
                    });
                    rows.push(row);
                }
                if (!rows.length) {
                    throw new Error('Aucune ligne trouvée dans le CSV.');
                }
                return rows;
            }

            document.getElementById('confirmImportPlantationsBtn').addEventListener('click', async function () {
                const fileInput = document.getElementById('importPlantationsFile');
                const feedback = document.getElementById('importPlantationsFeedback');
                const button = this;
                const file = fileInput.files?.[0];

                feedback.classList.add('d-none');
                feedback.classList.remove('alert-success', 'alert-danger', 'alert-warning');

                if (!file) {
                    feedback.textContent = 'Veuillez sélectionner un fichier CSV.';
                    feedback.classList.remove('d-none');
                    feedback.classList.add('alert-danger');
                    return;
                }

                button.disabled = true;
                button.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Import…';

                try {
                    const rows = parsePlantationCsv(await file.text());
                    const res = await fetch(apiUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({
                            action: 'import_plantations',
                            rows: rows,
                        }),
                    });
                    const json = await res.json().catch(function () { return {}; });
                    const details = Array.isArray(json?.data?.errors) ? json.data.errors.slice(0, 8) : [];
                    const detailText = details.length ? ' ' + details.join(' · ') : '';
                    if (!res.ok || json?.success === false) {
                        throw new Error((json?.error || json?.message || 'Import impossible.') + detailText);
                    }

                    feedback.textContent = (json?.message || 'Import terminé.') + detailText;
                    feedback.classList.remove('d-none');
                    feedback.classList.add(details.length ? 'alert-warning' : 'alert-success');
                    fileInput.value = '';
                    successEl.textContent = json?.message || 'Import terminé.';
                    successEl.classList.remove('d-none');
                    await load(1, true);
                } catch (error) {
                    feedback.textContent = error?.message || String(error);
                    feedback.classList.remove('d-none');
                    feedback.classList.add('alert-danger');
                } finally {
                    button.disabled = false;
                    button.innerHTML = '<i class="bi bi-upload"></i> Importer';
                }
            });

            document.getElementById('importPlantationsModal').addEventListener('hidden.bs.modal', function () {
                document.getElementById('importPlantationsFile').value = '';
                const feedback = document.getElementById('importPlantationsFeedback');
                feedback.classList.add('d-none');
                feedback.textContent = '';
            });

            const initialQuery = new URLSearchParams(window.location.search).get('q');
            if (initialQuery) {
                document.getElementById('filterQ').value = initialQuery;
            }

            load(1);
        });
    </script>
@endpush
