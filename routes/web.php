<?php

use App\Http\Controllers\AgentController;
use App\Http\Controllers\AgentDocumentController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BordereauBismarController;
use App\Http\Controllers\BordereauController;
use App\Http\Controllers\CaisseBanqueController;
use App\Http\Controllers\CaissePaiementController;
use App\Http\Controllers\CaisseSoldeController;
use App\Http\Controllers\CcaController;
use App\Http\Controllers\CollecteurController;
use App\Http\Controllers\CommisController;
use App\Http\Controllers\CommissionGroupeController;
use App\Http\Controllers\CompteAgentController;
use App\Http\Controllers\CompteGroupeController;
use App\Http\Controllers\DemandeSortieController;
use App\Http\Controllers\DoublonPlanteurController;
use App\Http\Controllers\FinancementController;
use App\Http\Controllers\GroupeController;
use App\Http\Controllers\LocalisationController;
use App\Http\Controllers\ParametreController;
use App\Http\Controllers\PlantationController;
use App\Http\Controllers\PlanteurTransfertController;
use App\Http\Controllers\PontBasculeController;
use App\Http\Controllers\PontDepartementController;
use App\Http\Controllers\PontRegionController;
use App\Http\Controllers\PontSousPrefectureController;
use App\Http\Controllers\PontVillageController;
use App\Http\Controllers\PretController;
use App\Http\Controllers\PrimeBismarController;
use App\Http\Controllers\PrixUnitaireController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\RecuPaiementController;
use App\Http\Controllers\RegionController;
use App\Http\Controllers\RolePermissionController;
use App\Http\Controllers\SortieDiverseController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TicketVerificationRegleController;
use App\Http\Controllers\TypePontController;
use App\Http\Controllers\UsineBismarController;
use App\Http\Controllers\UsineController;
use App\Http\Controllers\UsineFinancementController;
use App\Http\Controllers\UtilisateurController;
use App\Http\Controllers\UtilisateurPhotoController;
use App\Http\Controllers\VehiculeController;
use App\Http\Controllers\ZoneController;
use App\Models\Utilisateur;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::get('/', function () {
        $routeName = auth()->user()?->homeRouteName();

        if ($routeName) {
            return redirect()->route($routeName);
        }

        abort(403, 'Aucun module accessible pour votre profil.');
    });

    Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/export/csv', [TicketController::class, 'exportAll'])->name('tickets.export-all');
    Route::get('/tickets/export/csv/periode', [TicketController::class, 'exportPeriod'])->name('tickets.export-period');
    Route::get('/tickets/export/csv/periode-agent', [TicketController::class, 'exportPeriodByAgent'])->name('tickets.export-period-agent');
    Route::get('/tickets/impression-usine/pdf', [TicketController::class, 'pdfByUsine'])->name('tickets.pdf-by-usine');
    Route::get('/tickets/bordereau/pdf', [TicketController::class, 'pdfBordereau'])->name('tickets.pdf-bordereau');
    Route::get('/tickets/jour', [TicketController::class, 'today'])->name('tickets.today');
    Route::get('/tickets/en-attente', [TicketController::class, 'pending'])->name('tickets.pending');
    Route::get('/tickets/valides', [TicketController::class, 'validated'])->name('tickets.validated');
    Route::get('/tickets/verifies', [TicketController::class, 'verified'])->name('tickets.verified');
    Route::get('/parametres', [ParametreController::class, 'index'])->name('parametres.index');
    Route::post('/parametres/bordereaux/solder', [ParametreController::class, 'solderBordereaux'])->name('parametres.bordereaux.solder');
    Route::post('/parametres/bordereaux/valider', [ParametreController::class, 'validerBordereaux'])->name('parametres.bordereaux.valider');
    Route::post('/parametres/usines/solder', [ParametreController::class, 'solderUsines'])->name('parametres.usines.solder');
    Route::post('/parametres/financements/vider', [ParametreController::class, 'viderFinancements'])->name('parametres.financements.vider');
    Route::post('/parametres/prets/vider', [ParametreController::class, 'viderPrets'])->name('parametres.prets.vider');
    Route::post('/parametres/banques/vider', [ParametreController::class, 'viderBanques'])->name('parametres.banques.vider');
    Route::post('/parametres/caisse/vider', [ParametreController::class, 'viderCaisse'])->name('parametres.caisse.vider');
    Route::post('/parametres/cca/vider', [ParametreController::class, 'viderCcas'])->name('parametres.cca.vider');

    Route::get('/tickets/verification-regle', [TicketVerificationRegleController::class, 'edit'])->name('tickets.verification-regle');
    Route::post('/tickets/verification-regle', [TicketVerificationRegleController::class, 'update'])->name('tickets.verification-regle.update');
    Route::get('/tickets/payes', [TicketController::class, 'paid'])->name('tickets.paid');
    Route::get('/tickets/bismar', [TicketController::class, 'bismar'])->name('tickets.bismar');
    Route::get('/tickets/modifications', [TicketController::class, 'modifications'])->name('tickets.modifications');
    Route::get('/tickets/recherche', [TicketController::class, 'search'])->name('tickets.search');
    Route::get('/tickets/recherche/pdf', [TicketController::class, 'pdfSearch'])->name('tickets.search-pdf');
    Route::put('/tickets/{ticket:id_ticket}', [TicketController::class, 'update'])->name('tickets.update');
    Route::post('/tickets/{ticket:id_ticket}/validate', [TicketController::class, 'validate'])->name('tickets.validate');
    Route::post('/tickets/validate-bulk', [TicketController::class, 'validateBulk'])->name('tickets.validate-bulk');
    Route::post('/tickets', [TicketController::class, 'store'])->name('tickets.store');
    Route::delete('/tickets/{ticket:id_ticket}', [TicketController::class, 'destroy'])->name('tickets.destroy');

    Route::get('/financements', [FinancementController::class, 'index'])->name('financements.index');
    Route::get('/financements/agents/{agent:id_agent}', [FinancementController::class, 'show'])->name('financements.show');
    Route::get('/financements/agents/{agent:id_agent}/pdf', [FinancementController::class, 'pdf'])->name('financements.pdf');
    Route::post('/financements', [FinancementController::class, 'store'])->name('financements.store');
    Route::post('/financements/{financement}/valider', [FinancementController::class, 'valider'])->name('financements.valider');

    Route::get('/prets', [PretController::class, 'index'])->name('prets.index');
    Route::get('/prets/agents/{agent:id_agent}', [PretController::class, 'show'])->name('prets.show');
    Route::post('/prets/agents/{agent:id_agent}/remboursement', [PretController::class, 'rembourser'])->name('prets.rembourser');
    Route::post('/prets', [PretController::class, 'store'])->name('prets.store');

    Route::get('/comptes-agents', [CompteAgentController::class, 'index'])->name('comptes-agents.index');
    Route::get('/comptes-agents/{agent:id_agent}', [CompteAgentController::class, 'show'])->name('comptes-agents.show');
    Route::post('/comptes-agents/{agent:id_agent}/demande-financement', [CompteAgentController::class, 'storeDemandeFinancement'])
        ->name('comptes-agents.demande-financement.store');
    Route::post('/comptes-agents/bordereaux/{bordereau:id_bordereau}/paiement', [CompteAgentController::class, 'storeBordereauPayment'])
        ->name('comptes-agents.bordereaux.payment');
    Route::post('/comptes-agents/demandes-avance/{demande}/paiement', [CompteAgentController::class, 'storeDemandeAvancePayment'])
        ->name('comptes-agents.demandes-avance.payment');
    Route::get('/comptes-agents/{agent:id_agent}/historique-transactions/pdf', [CompteAgentController::class, 'transactionsHistoryPdf'])
        ->name('comptes-agents.transactions.pdf');

    Route::get('/comptes-groupes', [CompteGroupeController::class, 'index'])->name('comptes-groupes.index');
    Route::get('/comptes-groupes/{groupe:id_chef}', [CompteGroupeController::class, 'show'])->name('comptes-groupes.show');
    Route::post('/comptes-groupes/{groupe:id_chef}/bordereaux/{bordereau}/paiement', [CompteGroupeController::class, 'payBordereau'])
        ->name('comptes-groupes.bordereaux.payment');

    Route::get('/groupes', [GroupeController::class, 'index'])->name('groupes.index');
    Route::post('/groupes', [GroupeController::class, 'store'])->name('groupes.store');
    Route::get('/groupes/{groupe:id_chef}', [GroupeController::class, 'show'])->name('groupes.show');
    Route::put('/groupes/{groupe:id_chef}/credentials', [GroupeController::class, 'updateCredentials'])->name('groupes.credentials.update');

    Route::get('/agents', [AgentController::class, 'index'])->name('agents.index');
    Route::get('/agents/autocomplete', [AgentController::class, 'autocomplete'])->name('agents.autocomplete');
    Route::post('/agents', [AgentController::class, 'store'])->name('agents.store');
    Route::get('/agents/{agent:id_agent}', [AgentController::class, 'show'])->name('agents.show');
    Route::post('/agents/{agent:id_agent}/documents/{type}', [AgentDocumentController::class, 'store'])->name('agents.documents.store');
    Route::get('/agents/{agent:id_agent}/documents/{type}', [AgentDocumentController::class, 'show'])->name('agents.documents.show');
    Route::put('/agents/{agent:id_agent}', [AgentController::class, 'update'])->name('agents.update');
    Route::post('/agents/{agent:id_agent}/ponts', [AgentController::class, 'associatePont'])->name('agents.associate-pont');
    Route::patch('/agents/{agent:id_agent}/inline', [AgentController::class, 'inlineUpdate'])->name('agents.inline-update');
    Route::delete('/agents/{agent:id_agent}', [AgentController::class, 'destroy'])->name('agents.destroy');

    Route::get('/commis', [CommisController::class, 'index'])->name('commis.index');
    Route::get('/commis/agents/autocomplete', [AgentController::class, 'autocomplete'])->name('commis.agents-autocomplete');
    Route::get('/commis/agents/{agent:id_agent}/ponts', [CommisController::class, 'pontsForAgent'])->name('commis.ponts-for-agent');
    Route::post('/commis', [CommisController::class, 'store'])->name('commis.store');
    Route::put('/commis/{commis:id_commis}', [CommisController::class, 'update'])->name('commis.update');
    Route::delete('/commis/{commis:id_commis}', [CommisController::class, 'destroy'])->name('commis.destroy');

    Route::get('/usines', [UsineController::class, 'index'])->name('usines.index');
    Route::post('/usines', [UsineController::class, 'store'])->name('usines.store');
    Route::get('/usines/bismar', [UsineBismarController::class, 'index'])->name('usines.bismar.index');
    Route::post('/usines/bismar', [UsineBismarController::class, 'store'])->name('usines.bismar.store');
    Route::get('/usines/bismar/{usine:id_usine}', [UsineBismarController::class, 'show'])->name('usines.bismar.show');
    Route::delete('/usines/bismar/{usine:id_usine}', [UsineBismarController::class, 'destroy'])->name('usines.bismar.destroy');
    Route::put('/usines/{usine:id_usine}', [UsineController::class, 'update'])->name('usines.update');
    Route::get('/usines/{usine:id_usine}/localisation', [UsineController::class, 'location'])->name('usines.location');
    Route::get('/usines/montants', [UsineController::class, 'montants'])->name('usines.montants');
    Route::get('/usines/montants/{usine:id_usine}', [UsineController::class, 'montantsShow'])->name('usines.montants.show');
    Route::post('/usines/montants/{usine:id_usine}/entrees', [UsineController::class, 'storeEntree'])->name('usines.montants.entrees.store');
    Route::get('/usines/montants/{usine:id_usine}/tickets/{date}/pdf', [UsineController::class, 'montantsDayPdf'])
        ->where('date', '\d{4}-\d{2}-\d{2}')
        ->name('usines.montants.day.pdf');
    Route::post('/usines/montants/{usine:id_usine}/paiement', [UsineController::class, 'storePayment'])
        ->name('usines.montants.payment');
    Route::get('/usines/montants/{usine:id_usine}/historique-paiements/pdf', [UsineController::class, 'paymentsHistoryPdf'])
        ->name('usines.montants.payments.pdf');
    Route::get('/usines/financements', [UsineFinancementController::class, 'index'])->name('usines.financements.index');
    Route::get('/usines/financements/{usine:id_usine}', [UsineFinancementController::class, 'show'])->name('usines.financements.show');
    Route::post('/usines/financements/{usine:id_usine}', [UsineFinancementController::class, 'store'])->name('usines.financements.store');
    Route::get('/montants-usines', [UsineController::class, 'amounts'])->name('usines.amounts');
    Route::get('/montants-usines/{usine:id_usine}', [UsineController::class, 'amountsShow'])->name('usines.amounts.show');
    Route::get('/montants-usines/{usine:id_usine}/historique-paiements/pdf', [UsineController::class, 'paymentsHistoryPdf'])
        ->name('usines.amounts.payments.pdf');
    Route::post('/montants-usines/{usine:id_usine}/paiement', [UsineController::class, 'storePayment'])->name('usines.amounts.payment');

    Route::get('/sorties/en-attente', [DemandeSortieController::class, 'pending'])->name('sorties.pending.index');
    Route::post('/sorties/en-attente/{demandeSortie:id_demande}/approuver', [DemandeSortieController::class, 'approve'])->name('sorties.pending.approve');
    Route::post('/sorties/en-attente/{demandeSortie:id_demande}/refuser', [DemandeSortieController::class, 'reject'])->name('sorties.pending.reject');

    Route::get('/sorties/demandes', [DemandeSortieController::class, 'index'])->name('sorties.demandes.index');
    Route::post('/sorties/demandes', [DemandeSortieController::class, 'store'])->name('sorties.demandes.store');
    Route::put('/sorties/demandes/{demandeSortie:id_demande}', [DemandeSortieController::class, 'update'])->name('sorties.demandes.update');
    Route::delete('/sorties/demandes/{demandeSortie:id_demande}', [DemandeSortieController::class, 'destroy'])->name('sorties.demandes.destroy');

    Route::get('/sorties/diverses', [SortieDiverseController::class, 'index'])->name('sorties.diverses.index');
    Route::post('/sorties/diverses', [SortieDiverseController::class, 'store'])->name('sorties.diverses.store');
    Route::delete('/sorties/diverses/{sortieDiverse:id_sorties}', [SortieDiverseController::class, 'destroy'])->name('sorties.diverses.destroy');

    Route::get('/caisse/banques', [CaisseBanqueController::class, 'index'])->name('caisse.banques.index');
    Route::get('/caisse/banques/approvisionnement-caisse', [CaisseBanqueController::class, 'approvisionnementCaisseIndex'])->name('caisse.banques.approvisionnement-caisse.index');
    Route::post('/caisse/banques/approvisionnement-caisse', [CaisseBanqueController::class, 'storeApprovisionnementCaisse'])->name('caisse.banques.approvisionnement-caisse.store');
    Route::post('/caisse/banques', [CaisseBanqueController::class, 'store'])->name('caisse.banques.store');
    Route::get('/caisse/banques/{banque:id_banque}', [CaisseBanqueController::class, 'show'])->name('caisse.banques.show');
    Route::post('/caisse/banques/{banque:id_banque}/approvisionnement', [CaisseBanqueController::class, 'storeApprovisionnement'])->name('caisse.banques.approvisionnement');
    Route::post('/caisse/banques/{banque:id_banque}/paiement-usine', [CaisseBanqueController::class, 'storePaiementUsine'])->name('caisse.banques.paiement-usine');
    Route::put('/caisse/banques/{banque:id_banque}', [CaisseBanqueController::class, 'update'])->name('caisse.banques.update');
    Route::delete('/caisse/banques/{banque:id_banque}', [CaisseBanqueController::class, 'destroy'])->name('caisse.banques.destroy');
    Route::get('/caisse/cca', [CcaController::class, 'index'])->name('caisse.cca.index');
    Route::post('/caisse/cca', [CcaController::class, 'store'])->name('caisse.cca.store');
    Route::post('/caisse/cca/rembourser', [CcaController::class, 'rembourser'])->name('caisse.cca.rembourser');
    Route::get('/caisse/cca/{cca:id_cca}', [CcaController::class, 'show'])->name('caisse.cca.show');
    Route::put('/caisse/cca/{cca:id_cca}', [CcaController::class, 'update'])->name('caisse.cca.update');
    Route::delete('/caisse/cca/{cca:id_cca}', [CcaController::class, 'destroy'])->name('caisse.cca.destroy');

    Route::get('/caisse/solde', [CaisseSoldeController::class, 'index'])->name('caisse.solde.index');
    Route::post('/caisse/utilisable', [CaisseSoldeController::class, 'updateMontantUtilisable'])->name('caisse.utilisable.update');

    Route::get('/caisse/paiements', [CaissePaiementController::class, 'index'])->name('caisse.paiements.index');
    Route::post('/caisse/paiements/demandes/{demande:id_demande}', [CaissePaiementController::class, 'storeDemandePayment'])->name('caisse.paiements.demandes.store');
    Route::post('/caisse/paiements/financement', [CaissePaiementController::class, 'storeFinancement'])->name('caisse.paiements.financement.store');
    Route::post('/caisse/paiements/divers', [CaissePaiementController::class, 'storeSortieDiverse'])->name('caisse.paiements.divers.store');

    Route::get('/recus/tickets-bordereaux', [RecuPaiementController::class, 'index'])->name('recus.tickets.index');
    Route::get('/recus/tickets-bordereaux/{recu:id_recu}/pdf', [RecuPaiementController::class, 'pdf'])->name('recus.tickets.pdf');

    Route::get('/vehicules', [VehiculeController::class, 'index'])->name('vehicules.index');
    Route::post('/vehicules', [VehiculeController::class, 'store'])->name('vehicules.store');
    Route::put('/vehicules/{vehicule:vehicules_id}', [VehiculeController::class, 'update'])->name('vehicules.update');
    Route::post('/vehicules/bulk-destroy', [VehiculeController::class, 'bulkDestroy'])->name('vehicules.bulk-destroy');
    Route::delete('/vehicules/{vehicule:vehicules_id}', [VehiculeController::class, 'destroy'])->name('vehicules.destroy');

    Route::get('/ponts/types', [TypePontController::class, 'index'])->name('ponts.types.index');
    Route::post('/ponts/types', [TypePontController::class, 'store'])->name('ponts.types.store');
    Route::put('/ponts/types/{typePont:id_type_pont}', [TypePontController::class, 'update'])->name('ponts.types.update');
    Route::delete('/ponts/types/{typePont:id_type_pont}', [TypePontController::class, 'destroy'])->name('ponts.types.destroy');

    Route::get('/ponts/regions/ponts-map-data', [PontRegionController::class, 'pontsMapData'])->name('ponts.regions.ponts-map-data');
    Route::get('/ponts/regions/map-data', [PontRegionController::class, 'mapData'])->name('ponts.regions.map-data');
    Route::get('/ponts/regions/{region}/departements', [PontRegionController::class, 'departements'])->name('ponts.regions.departements');
    Route::get('/ponts/regions/{region}', [PontRegionController::class, 'show'])->name('ponts.regions.show');
    Route::post('/ponts/regions/import', [PontRegionController::class, 'import'])->name('ponts.regions.import');
    Route::get('/ponts/regions', [PontRegionController::class, 'index'])->name('ponts.regions.index');
    Route::post('/ponts/regions', [PontRegionController::class, 'store'])->name('ponts.regions.store');
    Route::put('/ponts/regions/{region}', [PontRegionController::class, 'update'])->name('ponts.regions.update');
    Route::delete('/ponts/regions/{region}', [PontRegionController::class, 'destroy'])->name('ponts.regions.destroy');

    Route::get('/ponts/departements/map-data', [PontDepartementController::class, 'mapData'])->name('ponts.departements.map-data');
    Route::post('/ponts/departements/import', [PontDepartementController::class, 'import'])->name('ponts.departements.import');
    Route::get('/ponts/departements/{departement}/sous-prefectures', [PontSousPrefectureController::class, 'byDepartement'])->name('ponts.departements.sous-prefectures');
    Route::get('/ponts/departements/{departement}', [PontDepartementController::class, 'show'])->name('ponts.departements.show');
    Route::get('/ponts/departements', [PontDepartementController::class, 'index'])->name('ponts.departements.index');

    Route::get('/ponts/sous-prefectures/map-data', [PontSousPrefectureController::class, 'mapData'])->name('ponts.sous-prefectures.map-data');
    Route::post('/ponts/sous-prefectures/import', [PontSousPrefectureController::class, 'import'])->name('ponts.sous-prefectures.import');
    Route::get('/ponts/sous-prefectures/{sousPrefecture}/villages-options', [PontBasculeController::class, 'villagesForSousPrefecture'])->name('ponts.sous-prefectures.villages-options');
    Route::get('/ponts/sous-prefectures/{sousPrefecture}', [PontSousPrefectureController::class, 'show'])->name('ponts.sous-prefectures.show');
    Route::get('/ponts/sous-prefectures', [PontSousPrefectureController::class, 'index'])->name('ponts.sous-prefectures.index');

    Route::get('/ponts/villages/regions/{region}/departements-options', [PontVillageController::class, 'departementsForRegion'])->name('ponts.villages.departements-options');
    Route::get('/ponts/villages/departements/{departement}/sous-prefectures-options', [PontVillageController::class, 'sousPrefecturesForDepartement'])->name('ponts.villages.sous-prefectures-options');
    Route::get('/ponts/villages', [PontVillageController::class, 'index'])->name('ponts.villages.index');
    Route::post('/ponts/villages', [PontVillageController::class, 'store'])->name('ponts.villages.store');
    Route::put('/ponts/villages/{village}', [PontVillageController::class, 'update'])->name('ponts.villages.update');
    Route::delete('/ponts/villages/{village}', [PontVillageController::class, 'destroy'])->name('ponts.villages.destroy');

    Route::get('/ponts/regions/{region}/departements-options', [PontBasculeController::class, 'departementsForRegion'])->name('ponts.regions.departements-options');
    Route::get('/ponts/departements/{departement}/sous-prefectures-options', [PontBasculeController::class, 'sousPrefecturesForDepartement'])->name('ponts.departements.sous-prefectures-options');

    Route::get('/ponts/agents/{agent:id_agent}/commis-options', [PontBasculeController::class, 'commisOptions'])->name('ponts.commis-options');
    Route::get('/ponts', [PontBasculeController::class, 'index'])->name('ponts.index');
    Route::get('/ponts/export/excel', [PontBasculeController::class, 'exportExcel'])->name('ponts.export');
    Route::get('/ponts/localisation/regions/{region}', [PontBasculeController::class, 'locationRegion'])->name('ponts.location.region');
    Route::get('/ponts/localisation', [PontBasculeController::class, 'location'])->name('ponts.location');
    Route::post('/ponts', [PontBasculeController::class, 'store'])->name('ponts.store');
    Route::put('/ponts/{pont:id_pont}', [PontBasculeController::class, 'update'])->name('ponts.update');
    Route::delete('/ponts/{pont:id_pont}', [PontBasculeController::class, 'destroy'])->name('ponts.destroy');

    Route::get('/plantations', [PlantationController::class, 'index'])->name('plantations.index');
    Route::get('/plantations/create', [PlantationController::class, 'create'])->name('plantations.create');
    Route::get('/plantations/liste', [PlantationController::class, 'plantations'])->name('plantations.liste');
    Route::get('/plantations/liste/export/{format}', [PlantationController::class, 'export'])
        ->name('plantations.liste.export')
        ->whereIn('format', ['pdf', 'csv', 'xls']);
    Route::get('/plantations/liste/import-modele', [PlantationController::class, 'importTemplate'])
        ->name('plantations.liste.import-modele');
    Route::get('/plantations/{id}/champs/{champId}', [PlantationController::class, 'champShow'])
        ->name('plantations.champ.show')
        ->whereNumber('id')
        ->whereNumber('champId');
    Route::get('/plantations/{id}/champs', [PlantationController::class, 'champs'])->name('plantations.champs')->whereNumber('id');
    Route::get('/plantations/{id}/fiches', [PlantationController::class, 'champs'])->name('plantations.fiches')->whereNumber('id');
    Route::get('/plantations/{id}', [PlantationController::class, 'show'])->name('plantations.show')->whereNumber('id');
    Route::get('/plantations/{id}/edit', [PlantationController::class, 'edit'])->name('plantations.edit')->whereNumber('id');
    Route::get('/plantations/{id}/transferts', [PlanteurTransfertController::class, 'index'])->name('plantations.transferts')->whereNumber('id');
    Route::post('/plantations/{id}/transfert', [PlanteurTransfertController::class, 'store'])->name('plantations.transfert')->whereNumber('id');
    Route::get('/api/planteurs/collecteurs-transfert', [PlanteurTransfertController::class, 'collecteurs'])->name('plantations.transfert.collecteurs');
    Route::get('/api/planteurs/referentiel-regions', [RegionController::class, 'referentiel'])->name('plantations.referentiel.regions');
    Route::match(['get', 'post'], '/api/planteurs', [PlantationController::class, 'api'])->name('plantations.api');

    Route::get('/plantations/collecteurs', [CollecteurController::class, 'index'])->name('plantations.collecteurs');
    Route::get('/plantations/collecteurs/{id}/point-pdf', [CollecteurController::class, 'pointPdf'])
        ->name('plantations.collecteurs.point-pdf')
        ->whereNumber('id');
    Route::get('/plantations/collecteurs/{id}', [CollecteurController::class, 'show'])->name('plantations.collecteurs.show')->whereNumber('id');
    Route::match(['get', 'post'], '/api/collecteurs', [CollecteurController::class, 'api'])->name('plantations.collecteurs.api');
    Route::post('/api/collecteurs/photo', [CollecteurController::class, 'updatePhoto'])->name('plantations.collecteurs.photo');

    Route::get('/plantations/regions', [RegionController::class, 'index'])->name('plantations.regions');
    Route::match(['get', 'post'], '/api/regions', [RegionController::class, 'api'])->name('plantations.regions.api');

    Route::get('/plantations/zones', [ZoneController::class, 'index'])->name('plantations.zones');
    Route::match(['get', 'post'], '/api/zones', [ZoneController::class, 'api'])->name('plantations.zones.api');

    Route::get('/plantations/localisation', [LocalisationController::class, 'index'])->name('plantations.localisation');
    Route::get('/plantations/localisation/{region}', [LocalisationController::class, 'show'])
        ->name('plantations.localisation.show')
        ->whereNumber('region');
    Route::get('/api/localisation/{region}/map-data', [LocalisationController::class, 'mapData'])
        ->name('plantations.localisation.api')
        ->whereNumber('region');

    Route::get('/plantations/doublons', [DoublonPlanteurController::class, 'index'])->name('plantations.doublons');
    Route::match(['get', 'post'], '/api/doublons-planteurs', [DoublonPlanteurController::class, 'api'])->name('plantations.doublons.api');

    Route::get('/utilisateurs', [UtilisateurController::class, 'index'])->name('utilisateurs.index');
    Route::post('/utilisateurs', [UtilisateurController::class, 'store'])->name('utilisateurs.store');
    Route::get('/utilisateurs/{utilisateur}/photo', fn (Utilisateur $utilisateur) => redirect()->route('utilisateurs.show', $utilisateur))->name('utilisateurs.photo.edit');
    Route::post('/utilisateurs/{utilisateur}/photo', [UtilisateurPhotoController::class, 'store'])->name('utilisateurs.photo.store');
    Route::get('/utilisateurs/{utilisateur}/avatar', [UtilisateurPhotoController::class, 'show'])->name('utilisateurs.avatar');
    Route::put('/utilisateurs/{utilisateur}', [UtilisateurController::class, 'update'])->name('utilisateurs.update');
    Route::post('/utilisateurs/{utilisateur}/password', [UtilisateurController::class, 'updatePassword'])->name('utilisateurs.password.update');
    Route::post('/utilisateurs/{utilisateur}/password/reset', [UtilisateurController::class, 'resetPassword'])->name('utilisateurs.password.reset');
    Route::post('/utilisateurs/{utilisateur}/pin', [UtilisateurController::class, 'updatePin'])->name('utilisateurs.pin.update');
    Route::get('/utilisateurs/{utilisateur}', [UtilisateurController::class, 'show'])->name('utilisateurs.show');
    Route::patch('/utilisateurs/{utilisateur}/inline', [UtilisateurController::class, 'inlineUpdate'])->name('utilisateurs.inline-update');
    Route::post('/utilisateurs/{utilisateur}/statut', [UtilisateurController::class, 'toggleStatut'])->name('utilisateurs.toggle-statut');
    Route::delete('/utilisateurs/{utilisateur}', [UtilisateurController::class, 'destroy'])->name('utilisateurs.destroy');

    Route::get('/roles', [RolePermissionController::class, 'index'])->name('role-permissions.index');
    Route::get('/roles/{role}', [RolePermissionController::class, 'edit'])->name('role-permissions.edit');
    Route::put('/roles/{role}', [RolePermissionController::class, 'update'])->name('role-permissions.update');

    Route::get('/prix-unitaires', [PrixUnitaireController::class, 'index'])->name('prix-unitaires.index');
    Route::post('/prix-unitaires', [PrixUnitaireController::class, 'store'])->name('prix-unitaires.store');
    Route::put('/prix-unitaires/{prixUnitaire}', [PrixUnitaireController::class, 'update'])->name('prix-unitaires.update');

    Route::get('/primes-bismar', [PrimeBismarController::class, 'index'])->name('primes-bismar.index');
    Route::post('/primes-bismar', [PrimeBismarController::class, 'store'])->name('primes-bismar.store');
    Route::put('/primes-bismar/{primeBismar}', [PrimeBismarController::class, 'update'])->name('primes-bismar.update');
    Route::delete('/primes-bismar/{primeBismar}', [PrimeBismarController::class, 'destroy'])->name('primes-bismar.destroy');

    Route::get('/commissions-groupe', [CommissionGroupeController::class, 'index'])->name('commissions-groupe.index');
    Route::post('/commissions-groupe', [CommissionGroupeController::class, 'store'])->name('commissions-groupe.store');
    Route::put('/commissions-groupe/{commissionGroupe}', [CommissionGroupeController::class, 'update'])->name('commissions-groupe.update');
    Route::delete('/commissions-groupe/{commissionGroupe}', [CommissionGroupeController::class, 'destroy'])->name('commissions-groupe.destroy');

    Route::get('/bordereaux', [BordereauController::class, 'index'])->name('bordereaux.index');
    Route::post('/bordereaux/preview', [BordereauController::class, 'preview'])->name('bordereaux.preview');
    Route::post('/bordereaux', [BordereauController::class, 'store'])->name('bordereaux.store');
    Route::post('/bordereaux/{bordereau}/validate', [BordereauController::class, 'validate'])->name('bordereaux.validate');
    Route::delete('/bordereaux/{bordereau}', [BordereauController::class, 'destroy'])->name('bordereaux.destroy');
    Route::get('/bordereaux/{numero}/pdf', [BordereauController::class, 'pdf'])
        ->where('numero', 'BORD-[0-9\-]+')
        ->name('bordereaux.pdf');

    Route::get('/bordereaux-bismar', [BordereauBismarController::class, 'index'])->name('bordereaux-bismar.index');
    Route::post('/bordereaux-bismar/preview', [BordereauBismarController::class, 'preview'])->name('bordereaux-bismar.preview');
    Route::post('/bordereaux-bismar', [BordereauBismarController::class, 'store'])->name('bordereaux-bismar.store');
    Route::post('/bordereaux-bismar/{bordereauBismar}/validate', [BordereauBismarController::class, 'valider'])->name('bordereaux-bismar.validate');
    Route::delete('/bordereaux-bismar/{bordereauBismar}', [BordereauBismarController::class, 'destroy'])->name('bordereaux-bismar.destroy');
    Route::get('/bordereaux-bismar/{numero}/pdf', [BordereauBismarController::class, 'pdf'])
        ->where('numero', 'BISM-[0-9\-]+')
        ->name('bordereaux-bismar.pdf');

    Route::get('/mon-profil', [ProfilController::class, 'show'])->name('profil.show');
    Route::post('/mon-profil/mot-de-passe', [ProfilController::class, 'updatePassword'])->name('profil.password.update');
    Route::post('/mon-profil/pin', [ProfilController::class, 'updatePin'])->name('profil.pin.update');
    Route::post('/mon-profil/photo', [ProfilController::class, 'updatePhoto'])->name('profil.photo.update');
    Route::get('/mon-profil/avatar', [ProfilController::class, 'avatar'])->name('profil.avatar');

    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
});
