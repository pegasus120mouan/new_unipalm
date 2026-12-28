<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\PontBascule;
use App\Models\Usine;
use App\Models\Vehicule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $idAgent = $request->filled('id_agent') ? (int) $request->query('id_agent') : null;

        $usines = Usine::query()
            ->orderBy('nom_usine')
            ->get(['id_usine', 'nom_usine', 'est_bismar'])
            ->map(fn (Usine $usine) => [
                'id_usine' => $usine->id_usine,
                'nom_usine' => $usine->nom_usine,
                'requires_bismar' => $usine->requiresBismar(),
            ])
            ->values();

        $agents = Agent::query()
            ->whereNull('date_suppression')
            ->orderBy('nom')
            ->orderBy('prenom')
            ->get()
            ->map(fn (Agent $agent) => [
                'id_agent' => $agent->id_agent,
                'nom' => $agent->full_name,
            ])
            ->values();

        $vehicules = Vehicule::query()
            ->orderBy('matricule_vehicule')
            ->get(['vehicules_id', 'matricule_vehicule', 'type_vehicule'])
            ->map(fn (Vehicule $vehicule) => [
                'vehicule_id' => $vehicule->vehicules_id,
                'matricule_vehicule' => $vehicule->matricule_vehicule,
                'type_vehicule' => $vehicule->type_vehicule,
            ])
            ->values();

        $pontsQuery = PontBascule::query()->orderBy('nom_pont');

        if ($idAgent !== null) {
            $pontsQuery->where('id_agent', $idAgent);
        }

        $ponts = $pontsQuery
            ->get(['id_pont', 'nom_pont', 'code_pont', 'id_agent'])
            ->map(fn (PontBascule $pont) => [
                'id_pont' => $pont->id_pont,
                'nom_pont' => $pont->nom_pont,
                'code_pont' => $pont->code_pont,
                'id_agent' => $pont->id_agent,
            ])
            ->values();

        return response()->json([
            'ok' => true,
            'usines' => $usines,
            'agents' => $agents,
            'vehicules' => $vehicules,
            'ponts' => $ponts,
        ]);
    }
}
