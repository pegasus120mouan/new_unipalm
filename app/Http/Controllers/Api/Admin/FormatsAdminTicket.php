<?php

namespace App\Http\Controllers\Api\Admin;

use App\Models\Ticket;

trait FormatsAdminTicket
{
    /**
     * @return array<string, mixed>
     */
    protected function formatTicket(Ticket $ticket): array
    {
        $agent = $ticket->agent;
        $status = 'pending';

        if ($ticket->isNonConforme()) {
            $status = 'rejected';
        } elseif ($ticket->isPaid()) {
            $status = $ticket->isSold() ? 'sold' : 'paid';
        } elseif ($ticket->isVerified()) {
            $status = 'verified';
        } elseif ($ticket->isValidated()) {
            $status = 'validated';
        }

        return [
            'id_ticket' => $ticket->id_ticket,
            'numero_ticket' => $ticket->numero_ticket,
            'id_usine' => $ticket->id_usine,
            'nom_usine' => $ticket->usine?->nom_usine,
            'date_ticket' => $ticket->date_ticket?->format('Y-m-d'),
            'id_agent' => $ticket->id_agent,
            'agent_nom' => $agent?->full_name,
            'id_pont' => $ticket->id_pont,
            'nom_pont' => $ticket->pont?->nom_pont,
            'code_pont' => $ticket->pont?->code_pont,
            'vehicule_id' => $ticket->vehicule_id,
            'matricule_vehicule' => $ticket->vehicule?->matricule_vehicule,
            'poids' => $ticket->poids,
            'prix_unitaire' => $ticket->prix_unitaire !== null ? (float) $ticket->prix_unitaire : null,
            'montant_paie' => $ticket->montant_paie !== null ? (float) $ticket->montant_paie : null,
            'montant_payer' => $ticket->montant_payer !== null ? (float) $ticket->montant_payer : null,
            'montant_reste' => $ticket->montant_reste !== null ? (float) $ticket->montant_reste : null,
            'date_validation_boss' => $ticket->date_validation_boss?->toIso8601String(),
            'date_paie' => $ticket->date_paie?->toIso8601String(),
            'statut_ticket' => $ticket->statut_ticket,
            'status' => $status,
            'pending' => $ticket->isPending(),
            'validated' => $ticket->isValidated(),
            'verified' => $ticket->isVerified(),
            'paid' => $ticket->isPaid(),
            'sold' => $ticket->isSold(),
            'bismar' => (bool) $ticket->bismar,
            'code_transfert' => $ticket->code_transfert,
            'verification' => (bool) $ticket->verification,
            'non_conforme' => $ticket->isNonConforme(),
            'motif_non_conforme' => $ticket->motif_non_conforme,
            'created_at' => $ticket->created_at?->toIso8601String(),
            'created_by' => $ticket->utilisateur?->full_name,
        ];
    }
}
