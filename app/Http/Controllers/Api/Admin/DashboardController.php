<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Services\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    use FormatsAdminTicket;

    public function __construct(
        private readonly TicketService $ticketService,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        $stats = $this->ticketService->getDashboardStats();

        $base = Ticket::query()->visibleToCurrentUser();

        $recent = (clone $base)
            ->with(['usine', 'agent', 'pont', 'vehicule', 'utilisateur'])
            ->orderByDesc('date_ticket')
            ->orderByDesc('id_ticket')
            ->limit(8)
            ->get()
            ->map(fn (Ticket $ticket) => $this->formatTicket($ticket))
            ->values();

        return response()->json([
            'ok' => true,
            'stats' => [
                ...$stats,
                'du_jour' => (clone $base)->whereDate('created_at', today())->count(),
                'a_verifier' => (clone $base)
                    ->where(function ($query) {
                        $query->where('verification', false)->orWhereNull('verification');
                    })
                    ->conforme()
                    ->count(),
            ],
            'recent' => $recent,
            'can_validate' => (bool) $user?->canValidateTickets(),
            'can_create' => (bool) $user?->canAccessModule('tickets.index'),
        ]);
    }
}
