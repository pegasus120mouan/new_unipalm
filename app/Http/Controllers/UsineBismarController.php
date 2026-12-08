<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\Usine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class UsineBismarController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $allUsines = Usine::query()->orderBy('nom_usine')->get();

        $usines = $allUsines
            ->filter(fn (Usine $usine): bool => $usine->requiresBismar())
            ->values();

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $usines = $usines
                ->filter(fn (Usine $usine): bool => str_contains(mb_strtolower($usine->nom_usine), $needle))
                ->values();
        }

        $usineIds = $usines->pluck('id_usine')->all();
        $statsByUsine = $this->bismarStatsByUsine($usineIds);

        $usines = $usines->map(function (Usine $usine) use ($statsByUsine) {
            $stats = $statsByUsine[$usine->id_usine] ?? [
                'tickets_count' => 0,
                'poids_total' => 0.0,
                'montant_primes' => 0.0,
                'bordereaux_count' => 0,
            ];

            $usine->setAttribute('bismar_tickets_count', $stats['tickets_count']);
            $usine->setAttribute('bismar_poids_total', $stats['poids_total']);
            $usine->setAttribute('bismar_montant_primes', $stats['montant_primes']);
            $usine->setAttribute('bismar_bordereaux_count', $stats['bordereaux_count']);

            return $usine;
        });

        $page = max(1, (int) $request->query('page', 1));
        $perPage = 15;
        $paginator = new LengthAwarePaginator(
            $usines->forPage($page, $perPage)->values(),
            $usines->count(),
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        $availableUsines = $allUsines
            ->reject(fn (Usine $usine): bool => $usine->requiresBismar())
            ->values();

        return view('usines.bismar.index', [
            'usines' => $paginator,
            'search' => $search,
            'availableUsines' => $availableUsines,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureBismarColumn();

        $validated = $request->validate([
            'id_usine' => ['required', 'integer', 'exists:usines,id_usine'],
        ]);

        $usine = Usine::query()->findOrFail((int) $validated['id_usine']);

        if ($usine->requiresBismar()) {
            return redirect()
                ->route('usines.bismar.index')
                ->with('success', 'Cette usine est déjà configurée comme BISMAR.');
        }

        $usine->update(['est_bismar' => true]);

        return redirect()
            ->route('usines.bismar.index')
            ->with('success', "L'usine {$usine->nom_usine} a été ajoutée aux usines BISMAR.");
    }

    public function destroy(Usine $usine): RedirectResponse
    {
        $this->ensureBismarColumn();

        if (! $usine->requiresBismar()) {
            return redirect()
                ->route('usines.bismar.index')
                ->withErrors(['id_usine' => 'Cette usine n’est pas une usine BISMAR.']);
        }

        $usine->update(['est_bismar' => false]);

        return redirect()
            ->route('usines.bismar.index')
            ->with('success', "L'usine {$usine->nom_usine} a été retirée des usines BISMAR.");
    }

    public function show(Request $request, Usine $usine): View
    {
        if (! $usine->requiresBismar()) {
            throw new NotFoundHttpException;
        }

        $filters = [
            'date_debut' => $request->input('date_debut'),
            'date_fin' => $request->input('date_fin'),
            'code_transfert' => trim((string) $request->input('code_transfert', '')),
        ];

        $query = Ticket::query()
            ->with(['agent', 'vehicule'])
            ->where('id_usine', $usine->id_usine)
            ->whereNotNull('code_transfert')
            ->where('code_transfert', '<>', '');

        if ($filters['date_debut']) {
            $query->whereDate('date_ticket', '>=', $filters['date_debut']);
        }

        if ($filters['date_fin']) {
            $query->whereDate('date_ticket', '<=', $filters['date_fin']);
        }

        if ($filters['code_transfert'] !== '') {
            $query->where('code_transfert', 'like', '%'.$filters['code_transfert'].'%');
        }

        $statsQuery = clone $query;
        $stats = [
            'tickets_count' => (clone $statsQuery)->count(),
            'poids_total' => (float) (clone $statsQuery)->sum('poids'),
            'montant_primes' => (float) (clone $statsQuery)->sum(
                DB::raw('COALESCE(prime_bismar, 0) * COALESCE(poids, 0)')
            ),
            'en_bordereau' => (clone $statsQuery)
                ->whereNotNull('numero_bordereau_bismar')
                ->where('numero_bordereau_bismar', '<>', '')
                ->count(),
        ];

        $tickets = $query
            ->orderByDesc('date_ticket')
            ->orderByDesc('id_ticket')
            ->paginate(20)
            ->withQueryString();

        return view('usines.bismar.show', [
            'usine' => $usine,
            'tickets' => $tickets,
            'stats' => $stats,
            'filters' => $filters,
        ]);
    }

    private function ensureBismarColumn(): void
    {
        if (! Schema::hasColumn('usines', 'est_bismar')) {
            abort(503, 'La colonne est_bismar est absente. Exécutez les migrations.');
        }
    }

    /**
     * @param  list<int>  $usineIds
     * @return array<int, array{tickets_count: int, poids_total: float, montant_primes: float, bordereaux_count: int}>
     */
    private function bismarStatsByUsine(array $usineIds): array
    {
        if ($usineIds === []) {
            return [];
        }

        $rows = Ticket::query()
            ->whereIn('id_usine', $usineIds)
            ->whereNotNull('code_transfert')
            ->where('code_transfert', '<>', '')
            ->selectRaw('id_usine')
            ->selectRaw('COUNT(*) as tickets_count')
            ->selectRaw('COALESCE(SUM(poids), 0) as poids_total')
            ->selectRaw('COALESCE(SUM(COALESCE(prime_bismar, 0) * COALESCE(poids, 0)), 0) as montant_primes')
            ->selectRaw('COUNT(DISTINCT NULLIF(numero_bordereau_bismar, "")) as bordereaux_count')
            ->groupBy('id_usine')
            ->get()
            ->keyBy('id_usine');

        $result = [];
        foreach ($usineIds as $id) {
            $row = $rows->get($id);
            $result[$id] = [
                'tickets_count' => (int) ($row->tickets_count ?? 0),
                'poids_total' => (float) ($row->poids_total ?? 0),
                'montant_primes' => (float) ($row->montant_primes ?? 0),
                'bordereaux_count' => (int) ($row->bordereaux_count ?? 0),
            ];
        }

        return $result;
    }
}
