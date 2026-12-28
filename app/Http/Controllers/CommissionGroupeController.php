<?php

namespace App\Http\Controllers;

use App\Models\CommissionGroupe;
use App\Models\Usine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommissionGroupeController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'usine_id' => $request->input('usine_id'),
            'date_debut' => $request->input('date_debut'),
            'date_fin' => $request->input('date_fin'),
        ];

        $query = CommissionGroupe::query()
            ->with(['createur', 'usine'])
            ->orderByDesc('date_debut')
            ->orderByDesc('id');

        if ($filters['usine_id']) {
            $query->where('id_usine', (int) $filters['usine_id']);
        }

        if ($filters['date_debut']) {
            $query->whereDate('date_fin', '>=', $filters['date_debut']);
        }

        if ($filters['date_fin']) {
            $query->whereDate('date_debut', '<=', $filters['date_fin']);
        }

        $commissions = $query->paginate(15)->withQueryString();
        $usines = Usine::query()->orderBy('nom_usine')->get();

        return view('commissions-groupe.index', compact('commissions', 'filters', 'usines'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateCommission($request);

        if ($conflict = $this->findOverlap($validated, null)) {
            return back()
                ->withInput()
                ->withErrors(['date_debut' => $this->overlapMessage($conflict, $validated['montant'])]);
        }

        CommissionGroupe::query()->create([
            ...$validated,
            'created_by' => auth()->id(),
        ]);

        return redirect()
            ->route('commissions-groupe.index')
            ->with('success', 'Commission groupe enregistrée avec succès.');
    }

    public function update(Request $request, CommissionGroupe $commissionGroupe): RedirectResponse
    {
        $validated = $this->validateCommission($request);

        if ($conflict = $this->findOverlap($validated, (int) $commissionGroupe->id)) {
            return back()
                ->withInput()
                ->with('edit_commission_id', $commissionGroupe->id)
                ->withErrors(['date_debut' => $this->overlapMessage($conflict, $validated['montant'])]);
        }

        $commissionGroupe->update($validated);

        return redirect()
            ->route('commissions-groupe.index')
            ->with('success', 'Commission groupe modifiée avec succès.');
    }

    public function destroy(CommissionGroupe $commissionGroupe): RedirectResponse
    {
        $commissionGroupe->delete();

        return redirect()
            ->route('commissions-groupe.index')
            ->with('success', 'Commission groupe supprimée.');
    }

    /**
     * @return array{id_usine: int, date_debut: string, date_fin: string, montant: string}
     */
    private function validateCommission(Request $request): array
    {
        $validated = $request->validate([
            'id_usine' => ['required', 'integer', 'exists:usines,id_usine'],
            'date_debut' => ['required', 'date'],
            'date_fin' => ['required', 'date', 'after_or_equal:date_debut'],
            'montant' => ['required', 'numeric', 'min:0'],
        ], [
            'id_usine.required' => 'Veuillez choisir une usine.',
            'date_fin.after_or_equal' => 'La date de fin doit être postérieure ou égale à la date de début.',
            'montant.min' => 'Le montant de la commission ne peut pas être négatif.',
        ]);

        $validated['id_usine'] = (int) $validated['id_usine'];

        return $validated;
    }

    /**
     * @param  array{id_usine: int, date_debut: string, date_fin: string, montant: string}  $validated
     */
    private function findOverlap(array $validated, ?int $excludeId = null): ?CommissionGroupe
    {
        return CommissionGroupe::query()
            ->with('usine')
            ->where('id_usine', $validated['id_usine'])
            ->overlapping($validated['date_debut'], $validated['date_fin'])
            ->when($excludeId, fn ($query) => $query->where('id', '!=', $excludeId))
            ->orderBy('date_debut')
            ->first();
    }

    private function overlapMessage(CommissionGroupe $conflict, string $montant): string
    {
        $suffix = (float) $conflict->montant === (float) $montant
            ? ' Sur une même période, une usine ne peut pas avoir deux fois le même montant.'
            : ' Les périodes d’une même usine ne peuvent pas se chevaucher.';

        return sprintf(
            'Une commission de %s FCFA existe déjà pour %s du %s au %s.%s',
            number_format((float) $conflict->montant, 0, '', ' '),
            $conflict->usine?->nom_usine ?? 'cette usine',
            $conflict->date_debut->format('d/m/Y'),
            $conflict->date_fin->format('d/m/Y'),
            $suffix,
        );
    }
}
