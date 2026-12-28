<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\PontBascule;
use App\Models\Ticket;
use App\Models\Usine;
use App\Services\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TicketController extends Controller
{
    use FormatsAdminTicket;

    public function __construct(
        private readonly TicketService $ticketService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $scope = (string) $request->query('scope', 'all');
        $search = trim((string) $request->query('q', ''));

        $query = Ticket::query()
            ->visibleToCurrentUser()
            ->with(['usine', 'agent', 'pont', 'vehicule', 'utilisateur']);

        match ($scope) {
            'today' => $query->whereDate('created_at', today()),
            'pending' => $query->pending(),
            'validated' => $query->validated(),
            'verified' => $query->verified(),
            'paid' => $query->paid(),
            default => $query,
        };

        if ($search !== '') {
            $query->where('numero_ticket', 'like', '%'.$search.'%');
        }

        $paginator = $query
            ->orderByDesc('date_ticket')
            ->orderByDesc('id_ticket')
            ->paginate(20)
            ->withQueryString();

        return response()->json([
            'ok' => true,
            'tickets' => $paginator->getCollection()
                ->map(fn (Ticket $ticket) => $this->formatTicket($ticket))
                ->values(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function show(Request $request, Ticket $ticket): JsonResponse
    {
        $this->authorizeTicketAccess($ticket);

        $ticket->load(['usine', 'agent', 'pont', 'vehicule', 'utilisateur']);

        return response()->json([
            'ok' => true,
            'ticket' => $this->formatTicket($ticket),
            'can_validate' => $request->user()?->canValidateTickets() && $ticket->isPending(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date_ticket' => ['required', 'date'],
            'numero_ticket' => ['required', 'string', 'max:255', Rule::unique('tickets', 'numero_ticket')],
            'id_usine' => ['required', 'integer', 'exists:usines,id_usine'],
            'id_agent' => ['required', 'integer', 'exists:agents,id_agent'],
            'id_pont' => ['nullable', 'integer', Rule::exists('pont_bascule', 'id_pont')],
            'vehicule_id' => ['required', 'integer', 'exists:vehicules,vehicules_id'],
            'poids' => $this->poidsRules(),
            'bismar' => ['nullable', 'boolean'],
            'code_transfert' => ['nullable', 'string', 'max:255'],
        ]);

        $usine = Usine::query()->find($validated['id_usine']);

        if ($usine?->requiresBismar()) {
            if (! array_key_exists('bismar', $validated)) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Veuillez indiquer si le ticket est BISMAR.',
                ], 422);
            }

            $validated['bismar'] = (bool) $validated['bismar'];
            $validated['code_transfert'] = $validated['bismar']
                ? trim((string) ($validated['code_transfert'] ?? ''))
                : null;

            if ($validated['bismar'] && $validated['code_transfert'] === '') {
                return response()->json([
                    'ok' => false,
                    'message' => 'Veuillez saisir le code transfert du ticket BISMAR.',
                ], 422);
            }
        } else {
            $validated['bismar'] = false;
            $validated['code_transfert'] = null;
        }

        $agentPontsCount = PontBascule::query()
            ->where('id_agent', $validated['id_agent'])
            ->count();

        if ($agentPontsCount > 0) {
            if (empty($validated['id_pont'])) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Veuillez sélectionner le pont-bascule associé à cet agent.',
                ], 422);
            }

            $pontBelongsToAgent = PontBascule::query()
                ->where('id_pont', $validated['id_pont'])
                ->where('id_agent', $validated['id_agent'])
                ->exists();

            if (! $pontBelongsToAgent) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Le pont sélectionné n\'est pas associé à cet agent.',
                ], 422);
            }

            $validated['id_pont'] = (int) $validated['id_pont'];
        } else {
            $validated['id_pont'] = null;
        }

        try {
            $ticket = $this->ticketService->create([
                ...$validated,
                'id_utilisateur' => $request->user()->id,
            ]);
        } catch (\InvalidArgumentException $exception) {
            return response()->json([
                'ok' => false,
                'message' => $exception->getMessage(),
            ], 422);
        }

        $ticket->load(['usine', 'agent', 'pont', 'vehicule', 'utilisateur']);

        return response()->json([
            'ok' => true,
            'message' => 'Ticket enregistré.',
            'ticket' => $this->formatTicket($ticket),
        ], 201);
    }

    public function validateTicket(Request $request, Ticket $ticket): JsonResponse
    {
        if (! $request->user()?->canValidateTickets()) {
            return response()->json([
                'ok' => false,
                'message' => 'Les opérateurs ne peuvent pas valider un ticket.',
            ], 403);
        }

        $this->authorizeTicketAccess($ticket);

        if (! $ticket->isPending()) {
            return response()->json([
                'ok' => false,
                'message' => 'Ce ticket n\'est plus en attente de validation.',
            ], 422);
        }

        $validated = $request->validate([
            'prix_unitaire' => ['nullable', 'numeric', 'min:0.01'],
        ]);

        try {
            $ticket = $this->ticketService->validate(
                $ticket,
                isset($validated['prix_unitaire']) ? (float) $validated['prix_unitaire'] : null,
            );
        } catch (\InvalidArgumentException $exception) {
            return response()->json([
                'ok' => false,
                'message' => $exception->getMessage(),
            ], 422);
        }

        $ticket->load(['usine', 'agent', 'pont', 'vehicule', 'utilisateur']);

        return response()->json([
            'ok' => true,
            'message' => 'Ticket validé.',
            'ticket' => $this->formatTicket($ticket),
        ]);
    }

    private function authorizeTicketAccess(Ticket $ticket): void
    {
        $user = auth()->user();

        if ($user?->limitsTicketsToOwn() && (int) $ticket->id_utilisateur !== (int) $user->id) {
            abort(403, 'Vous ne pouvez accéder qu\'aux tickets que vous avez enregistrés.');
        }
    }

    /**
     * @return list<mixed>
     */
    private function poidsRules(): array
    {
        return [
            'required',
            function (string $attribute, mixed $value, \Closure $fail): void {
                $raw = str_replace(' ', '', (string) $value);

                if (
                    str_contains($raw, '.')
                    || str_contains($raw, ',')
                    || filter_var($raw, FILTER_VALIDATE_INT) === false
                ) {
                    $fail('Enregistrement nombre à virgule interdit');

                    return;
                }

                if (! str_ends_with($raw, '0')) {
                    $fail('Le poids doit se terminer par 0');
                }
            },
        ];
    }
}
