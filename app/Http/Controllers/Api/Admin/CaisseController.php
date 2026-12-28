<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\ApprovisionnementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class CaisseController extends Controller
{
    public function __construct(
        private readonly ApprovisionnementService $approvisionnementService,
    ) {}

    public function __invoke(): JsonResponse
    {
        $stats = $this->approvisionnementService->stats();

        $recent = DB::table('transactions')
            ->orderByDesc('date_transaction')
            ->orderByDesc('id_transaction')
            ->limit(12)
            ->get()
            ->map(fn ($row) => [
                'id_transaction' => $row->id_transaction,
                'type_transaction' => $row->type_transaction,
                'montant' => (float) $row->montant,
                'date_transaction' => $row->date_transaction,
                'motifs' => $row->motifs,
                'source' => $row->source,
                'solde' => $row->solde !== null ? (float) $row->solde : null,
            ])
            ->values();

        return response()->json([
            'ok' => true,
            'stats' => $stats,
            'recent' => $recent,
        ]);
    }
}
