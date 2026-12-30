<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PlanteurApiService
{
    public function __construct(
        private readonly MinioStorageService $minio,
    ) {}

    public function getPlanteurs(array $query = []): array
    {
        $url = config('planteurs.api_base').'/planteurs.php';

        // Ne pas transmettre le paramètre local "action" à l'API distante.
        unset($query['action']);

        return $this->proxyRemoteGet($url, $query);
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{success: bool, data: array{planteurs: list<array<string, mixed>>, total: int, page: int, limit: int, total_pages: int}}
     */
    public function searchPlanteurs(array $query): array
    {
        $nom = $this->normalizeName((string) ($query['nom'] ?? $query['nom_prenoms'] ?? ''));
        $fiche = mb_strtolower(trim((string) ($query['numero_fiche'] ?? '')));
        $tel = $this->normalizePhone((string) ($query['telephone'] ?? ''));
        $collecteur = $this->normalizeName((string) ($query['collecteur'] ?? ''));

        $matched = [];
        foreach ($this->allPlanteurs() as $planteur) {
            if ($nom !== '') {
                $planteurNom = $this->normalizeName((string) ($planteur['nom_prenoms'] ?? ''));
                if ($planteurNom === '' || ! str_contains($planteurNom, $nom)) {
                    continue;
                }
            }

            if ($fiche !== '') {
                $planteurFiche = mb_strtolower(trim((string) ($planteur['numero_fiche'] ?? '')));
                if ($planteurFiche === '' || ! str_contains($planteurFiche, $fiche)) {
                    continue;
                }
            }

            if ($tel !== '') {
                $planteurTel = $this->normalizePhone((string) ($planteur['telephone'] ?? ''));
                if ($planteurTel === '' || ! str_contains($planteurTel, $tel)) {
                    continue;
                }
            }

            if ($collecteur !== '') {
                $collecteurNom = '';
                if (is_array($planteur['collecteur'] ?? null)) {
                    $collecteurNom = $this->normalizeName(trim(
                        (string) ($planteur['collecteur']['nom'] ?? '').' '.(string) ($planteur['collecteur']['prenoms'] ?? '')
                    ));
                } elseif (is_string($planteur['collecteur'] ?? null)) {
                    $collecteurNom = $this->normalizeName((string) $planteur['collecteur']);
                }
                if ($collecteurNom === '' || ! str_contains($collecteurNom, $collecteur)) {
                    continue;
                }
            }

            $matched[] = $planteur;
        }

        $page = max(1, (int) ($query['page'] ?? 1));
        $limit = max(1, min(100, (int) ($query['limit'] ?? 15)));
        $total = count($matched);
        $totalPages = max(1, (int) ceil($total / $limit));
        if ($page > $totalPages) {
            $page = $totalPages;
        }

        return [
            'success' => true,
            'message' => 'Résultats de la recherche',
            'data' => [
                'planteurs' => array_slice($matched, ($page - 1) * $limit, $limit),
                'total' => $total,
                'page' => $page,
                'limit' => $limit,
                'total_pages' => $totalPages,
            ],
        ];
    }

    /**
     * @return array{success: bool, data: array{planteur: array<string, mixed>, champs: list<array<string, mixed>>}}
     */
    public function getChampsForPlanteur(int $id): array
    {
        $json = $this->getPlanteurs(['id' => $id]);
        $planteur = $this->extractPlanteur($json, $id);

        if ($planteur === null) {
            throw new RuntimeException('Planteur introuvable.');
        }

        return [
            'success' => true,
            'data' => [
                'planteur' => $planteur,
                'champs' => $this->extractChamps($planteur),
            ],
        ];
    }

    /**
     * @return array{success: bool, data: array{planteur: array<string, mixed>, champ: array<string, mixed>}}
     */
    public function getChampForPlanteur(int $id, int $champId): array
    {
        $payload = $this->getChampsForPlanteur($id);

        foreach ($payload['data']['champs'] as $champ) {
            if ((int) ($champ['id'] ?? 0) === $champId) {
                return [
                    'success' => true,
                    'data' => [
                        'planteur' => $payload['data']['planteur'],
                        'champ' => $champ,
                    ],
                ];
            }
        }

        throw new RuntimeException('Champ introuvable pour ce planteur.');
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{success: bool, data: array{matches: list<array<string, mixed>>, count: int}}
     */
    public function checkDoublon(array $query): array
    {
        $needle = [
            'nom_prenoms' => $query['nom_prenoms'] ?? '',
            'telephone' => $query['telephone'] ?? '',
        ];
        $matches = [];

        foreach ($this->allPlanteurs() as $item) {
            if ($this->isSamePerson($needle, $item)) {
                $matches[] = $item;
            }
        }

        return [
            'success' => true,
            'data' => [
                'matches' => $matches,
                'count' => count($matches),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $json
     * @return array<string, mixed>|null
     */
    private function extractPlanteur(array $json, int $id): ?array
    {
        $data = $json['data'] ?? null;
        if (! is_array($data)) {
            return null;
        }

        if (isset($data['planteurs']) && is_array($data['planteurs'])) {
            foreach ($data['planteurs'] as $item) {
                if (is_array($item) && (int) ($item['id'] ?? 0) === $id) {
                    return $item;
                }
            }
        }

        if (isset($data['id']) && (int) $data['id'] === $id) {
            return $data;
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $planteur
     * @return list<array<string, mixed>>
     */
    private function extractChamps(array $planteur): array
    {
        $champs = [];

        // Numérotation des champs sur l'ensemble des exploitations (ordre de création),
        // pour que les codes des champs existants ne changent pas.
        $cultures = [];
        foreach ($this->normalizeExploitations($planteur) as $exploitation) {
            foreach ($exploitation['cultures'] as $culture) {
                $culture['_exploitation'] = $exploitation;
                $cultures[] = $culture;
            }
        }
        usort(
            $cultures,
            fn (array $a, array $b): int => ((int) ($a['id'] ?? 0)) <=> ((int) ($b['id'] ?? 0))
        );

        $index = 0;
        foreach ($cultures as $culture) {
            $index++;
            $exploitation = $culture['_exploitation'];
            $parcelles = is_array($culture['parcelles'] ?? null) ? $culture['parcelles'] : [];
            $champs[] = [
                'id' => $culture['id'] ?? $index,
                'numero_champ' => $this->champCode($planteur, $index, $culture),
                'type_culture' => $this->cultureLabel($culture),
                'type_culture_code' => (string) ($culture['type_culture'] ?? ''),
                'autre_culture' => (string) ($culture['autre_culture'] ?? ''),
                'editable' => isset($culture['id']),
                'superficie_ha' => $culture['superficie_ha'] ?? '',
                'age_culture' => $culture['age_culture'] ?? $culture['age'] ?? '',
                'mode_culture' => $culture['mode_culture'] ?? '',
                'production_estimee_kg' => $culture['production_estimee_kg'] ?? '',
                'parcelles_count' => count($parcelles),
                'parcelles' => $parcelles,
                'created_at' => $culture['created_at'] ?? null,
                'exploitation_id' => $exploitation['id'] ?? null,
                'exploitation_numero' => $exploitation['numero'],
                'exploitation_label' => $this->exploitationLabel($exploitation),
                'region' => (string) ($exploitation['region'] ?? ''),
                'sous_prefecture' => (string) ($exploitation['sous_prefecture_village'] ?? ''),
                'village' => (string) ($exploitation['village'] ?? ''),
            ];
        }

        if ($champs === [] && is_array($planteur['parcelles'] ?? null)) {
            foreach ($planteur['parcelles'] as $parcelle) {
                if (! is_array($parcelle)) {
                    continue;
                }
                $index++;
                $champs[] = [
                    'id' => $parcelle['id'] ?? $index,
                    'numero_champ' => $this->champCode($planteur, $index, $parcelle),
                    'type_culture' => (string) ($parcelle['type_culture'] ?? $parcelle['nom'] ?? ''),
                    'superficie_ha' => $parcelle['superficie_ha'] ?? $parcelle['superficie_calculee'] ?? $parcelle['superficie'] ?? '',
                    'age_culture' => $parcelle['age_culture'] ?? '',
                    'mode_culture' => $parcelle['mode_culture'] ?? '',
                    'production_estimee_kg' => $parcelle['production_estimee_kg'] ?? '',
                    'parcelles_count' => 1,
                    'parcelles' => [$parcelle],
                    'created_at' => $parcelle['created_at'] ?? null,
                    'region' => (string) ($planteur['exploitation']['region'] ?? ''),
                    'sous_prefecture' => (string) ($planteur['exploitation']['sous_prefecture_village'] ?? ''),
                    'village' => (string) ($planteur['exploitation']['village'] ?? ''),
                ];
            }
        }

        return $champs;
    }

    /** "Autre" affiche le nom saisi (autre_culture) */
    private function cultureLabel(array $culture): string
    {
        $type = trim((string) ($culture['type_culture'] ?? ''));
        $autre = trim((string) ($culture['autre_culture'] ?? ''));
        if (($type === '' || $type === 'Autre') && $autre !== '') {
            return $autre;
        }

        return $type;
    }

    /**
     * Toutes les exploitations d'un planteur, chacune avec "numero", "cultures" et "informations".
     * Si l'API ne renvoie pas encore "exploitations", on reconstruit une exploitation
     * à partir des champs "exploitation", "cultures" et "informations".
     *
     * @param  array<string, mixed>  $planteur
     * @return list<array<string, mixed>>
     */
    public function normalizeExploitations(array $planteur): array
    {
        if (is_array($planteur['exploitations'] ?? null) && $planteur['exploitations'] !== []) {
            $list = array_values(array_filter($planteur['exploitations'], 'is_array'));
        } else {
            $legacy = is_array($planteur['exploitation'] ?? null) ? $planteur['exploitation'] : null;
            $cultures = is_array($planteur['cultures'] ?? null) ? $planteur['cultures'] : [];
            if ($legacy === null && $cultures === []) {
                return [];
            }
            $list = [array_merge($legacy ?? [], [
                'cultures' => $cultures,
                'informations' => $planteur['informations'] ?? $planteur['informations_complementaires'] ?? null,
            ])];
        }

        foreach ($list as $i => $exploitation) {
            $cultures = is_array($exploitation['cultures'] ?? null) ? $exploitation['cultures'] : [];
            $informations = $exploitation['informations'] ?? $exploitation['informations_complementaires'] ?? null;
            if (is_array($informations) && array_is_list($informations)) {
                $informations = $informations[0] ?? null;
            }

            $list[$i]['numero'] = (int) ($exploitation['numero'] ?? $i + 1);
            $list[$i]['cultures'] = array_values(array_filter($cultures, 'is_array'));
            $list[$i]['informations'] = is_array($informations) ? $informations : null;
        }

        return $list;
    }

    /**
     * @param  array<string, mixed>  $exploitation
     */
    private function exploitationLabel(array $exploitation): string
    {
        $lieu = array_filter([
            trim((string) ($exploitation['village'] ?? '')),
            trim((string) ($exploitation['sous_prefecture_village'] ?? '')),
            trim((string) ($exploitation['region'] ?? '')),
        ]);

        $label = 'Exploitation '.$exploitation['numero'];

        return $lieu === [] ? $label : $label.' — '.implode(', ', $lieu);
    }

    /**
     * @param  array<string, mixed>  $planteur
     * @param  array<string, mixed>  $source
     */
    private function champCode(array $planteur, int $index, array $source): string
    {
        foreach (['numero_champ', 'code_champ', 'code'] as $key) {
            $existing = trim((string) ($source[$key] ?? ''));
            if ($existing !== '') {
                return $existing;
            }
        }

        $seq = str_pad((string) $index, 2, '0', STR_PAD_LEFT);
        $fiche = trim((string) ($planteur['numero_fiche'] ?? ''));
        if ($fiche !== '') {
            return $fiche.'-C'.$seq;
        }

        return 'CHAMP-'.((int) ($planteur['id'] ?? 0)).'-C'.$seq;
    }

    private const PLANTATIONS_CACHE_KEY = 'planteurs.plantations_rows.v4';

    private const PLANTATIONS_STALE_KEY = 'planteurs.plantations_rows.stale.v4';

    /** Les pages et l'export réutilisent ce jeu sans rappeler l'API */
    private const PLANTATIONS_CACHE_SECONDS = 900;

    /** Secours si l'API dépasse le délai : dernier chargement réussi */
    private const PLANTATIONS_STALE_SECONDS = 86400;

    /**
     * Liste des plantations : une ligne par champ, avec son exploitation et le planteur associé.
     * Filtres : q (planteur, fiche, téléphone, code champ), region, village ; pagination page / limit.
     * refresh=1 : relit l'API sans passer par le cache.
     *
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public function getPlantations(array $query): array
    {
        $dataset = $this->plantationDataset($query);
        $filtered = $dataset['rows'];
        $total = count($filtered);
        $exportAll = filter_var($query['all'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($exportAll) {
            $limit = max($total, 1);
            $page = 1;
            $totalPages = 1;
        } else {
            $limit = max(1, min(100, (int) ($query['limit'] ?? 15)));
            $totalPages = max(1, (int) ceil($total / $limit));
            $page = min(max(1, (int) ($query['page'] ?? 1)), $totalPages);
        }

        return [
            'success' => true,
            'data' => [
                'plantations' => array_slice($filtered, ($page - 1) * $limit, $limit),
                'total' => $total,
                'page' => $page,
                'limit' => $limit,
                'total_pages' => $totalPages,
                'superficie_totale' => $dataset['superficie_totale'],
                'parcelles_tracees' => $dataset['parcelles_tracees'],
                'nb_planteurs' => $dataset['nb_planteurs'],
                'regions' => $dataset['regions'],
                'loaded_at' => $dataset['loaded_at'],
                'stale' => $dataset['stale'],
                'warning' => $dataset['warning'],
            ],
        ];
    }

    /**
     * Toutes les plantations filtrées, sans pagination (export PDF / CSV / Excel).
     *
     * @param  array<string, mixed>  $query
     * @return array{
     *     rows: list<array<string, mixed>>,
     *     superficie_totale: float,
     *     parcelles_tracees: int,
     *     nb_planteurs: int,
     *     regions: list<string>,
     *     loaded_at: ?string,
     *     stale: bool,
     *     warning: ?string,
     *     filters: array{q: string, region: string, village: string}
     * }
     */
    public function plantationDataset(array $query): array
    {
        $cached = $this->rememberPlantationRows(
            filter_var($query['refresh'] ?? false, FILTER_VALIDATE_BOOLEAN)
        );
        $rows = $cached['rows'] ?? [];
        $filtered = $this->filterPlantationRows($rows, $query);

        $regions = array_values(array_unique(array_filter(array_column($rows, 'region'))));
        sort($regions);

        return [
            'rows' => $filtered,
            'superficie_totale' => round(array_sum(array_map(
                fn (array $r): float => (float) ($r['superficie_ha'] ?: $r['superficie_gps']),
                $filtered
            )), 2),
            'parcelles_tracees' => count(array_filter($filtered, fn (array $r): bool => $r['parcelle_tracee'])),
            'nb_planteurs' => count(array_unique(array_column($filtered, 'planteur_id'))),
            'regions' => $regions,
            'loaded_at' => $cached['loaded_at'] ?? null,
            'stale' => (bool) ($cached['stale'] ?? false),
            'warning' => $cached['warning'] ?? null,
            'filters' => [
                'q' => trim((string) ($query['q'] ?? '')),
                'region' => trim((string) ($query['region'] ?? '')),
                'village' => trim((string) ($query['village'] ?? '')),
            ],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  array<string, mixed>  $query
     * @return list<array<string, mixed>>
     */
    private function filterPlantationRows(array $rows, array $query): array
    {
        $q = $this->normalizeName((string) ($query['q'] ?? ''));
        $region = trim((string) ($query['region'] ?? ''));
        $village = $this->normalizeName((string) ($query['village'] ?? ''));

        return array_values(array_filter($rows, function (array $row) use ($q, $region, $village): bool {
            if ($region !== '' && $row['region'] !== $region) {
                return false;
            }
            if ($village !== '') {
                $lieu = $this->normalizeName($row['village'].' '.$row['sous_prefecture']);
                if (! str_contains($lieu, $village)) {
                    return false;
                }
            }
            if ($q !== '') {
                $haystack = $this->normalizeName(implode(' ', [
                    $row['planteur_nom'], $row['numero_fiche'], $row['telephone'], $row['numero_champ'],
                ]));
                if (! str_contains($haystack, $q)) {
                    return false;
                }
            }

            return true;
        }));
    }

    public function forgetPlantationsCache(): void
    {
        Cache::forget(self::PLANTATIONS_CACHE_KEY);
    }

    /**
     * @return array{rows: list<array<string, mixed>>, loaded_at: string, stale?: bool, warning?: string}
     */
    private function rememberPlantationRows(bool $forceRefresh): array
    {
        if (! $forceRefresh) {
            $fresh = Cache::get(self::PLANTATIONS_CACHE_KEY);
            if (is_array($fresh) && isset($fresh['rows'])) {
                return $fresh;
            }
        } else {
            Cache::forget(self::PLANTATIONS_CACHE_KEY);
        }

        try {
            set_time_limit(240);
            $payload = [
                'rows' => $this->buildPlantationRows(),
                'loaded_at' => now()->toIso8601String(),
            ];
            Cache::put(self::PLANTATIONS_CACHE_KEY, $payload, self::PLANTATIONS_CACHE_SECONDS);
            Cache::put(self::PLANTATIONS_STALE_KEY, $payload, self::PLANTATIONS_STALE_SECONDS);

            return $payload;
        } catch (RuntimeException $exception) {
            $stale = Cache::get(self::PLANTATIONS_STALE_KEY);
            if (! is_array($stale) || ! isset($stale['rows'])) {
                throw $exception;
            }

            $loadedAt = is_string($stale['loaded_at'] ?? null) ? $stale['loaded_at'] : null;
            $when = '';
            if ($loadedAt !== null) {
                $when = ' du '.\Illuminate\Support\Carbon::parse($loadedAt)
                    ->timezone(config('app.timezone'))
                    ->format('d/m/Y à H:i');
            }

            $fallback = $stale + [
                'stale' => true,
                'warning' => 'L\'API planteurs n\'a pas répondu à temps. Affichage des dernières données'.$when.'. Le bouton Actualiser relance le chargement.',
            ];
            Cache::put(self::PLANTATIONS_CACHE_KEY, $fallback, 180);

            return $fallback;
        }
    }

    /**
     * Une ligne par champ (culture), numérotée comme sur la fiche du planteur.
     *
     * @return list<array<string, mixed>>
     */
    private function buildPlantationRows(): array
    {
        $rows = [];

        foreach ($this->fetchPlanteursForPlantations() as $planteur) {
            if (! is_array($planteur)) {
                continue;
            }

            $exploitations = [];
            foreach ($this->normalizeExploitations($planteur) as $exploitation) {
                $exploitations[(int) ($exploitation['id'] ?? 0)] = $exploitation;
            }
            $firstExploitation = $exploitations === [] ? [] : reset($exploitations);

            $cultures = array_values(array_filter(is_array($planteur['cultures'] ?? null) ? $planteur['cultures'] : [], 'is_array'));
            usort($cultures, fn (array $a, array $b): int => ((int) ($a['id'] ?? 0)) <=> ((int) ($b['id'] ?? 0)));

            $collecteur = is_array($planteur['collecteur'] ?? null)
                ? trim(($planteur['collecteur']['nom'] ?? '').' '.($planteur['collecteur']['prenoms'] ?? ''))
                : '';

            foreach ($cultures as $index => $culture) {
                $exploitation = $exploitations[(int) ($culture['exploitation_id'] ?? 0)] ?? $firstExploitation;
                $parcelles = array_values(array_filter(
                    is_array($culture['parcelles'] ?? null) ? $culture['parcelles'] : [],
                    fn ($p): bool => is_array($p) && is_array($p['points'] ?? null) && count($p['points']) >= 3
                ));
                [$plantationLat, $plantationLng] = $this->centroidFromParcelles($parcelles);

                $rows[] = [
                    'champ_id' => $culture['id'] ?? null,
                    'numero_champ' => $this->champCode($planteur, $index + 1, $culture),
                    'type_culture' => $this->cultureLabel($culture),
                    'superficie_ha' => (float) ($culture['superficie_ha'] ?? 0),
                    'superficie_gps' => round(array_sum(array_map(fn (array $p): float => (float) ($p['superficie_calculee'] ?? 0), $parcelles)), 2),
                    'parcelle_tracee' => $parcelles !== [],
                    'region' => trim((string) ($exploitation['region'] ?? '')),
                    'sous_prefecture' => trim((string) ($exploitation['sous_prefecture_village'] ?? '')),
                    'village' => trim((string) ($exploitation['village'] ?? '')),
                    'exploitation_numero' => $exploitation['numero'] ?? null,
                    'planteur_id' => (int) ($planteur['id'] ?? 0),
                    'planteur_nom' => trim((string) ($planteur['nom_prenoms'] ?? '')),
                    'numero_fiche' => (string) ($planteur['numero_fiche'] ?? ''),
                    'telephone' => (string) ($planteur['telephone'] ?? ''),
                    'collecteur' => $collecteur,
                    'planteur_latitude' => $this->formatCoordinate($exploitation['latitude'] ?? null),
                    'planteur_longitude' => $this->formatCoordinate($exploitation['longitude'] ?? null),
                    'plantation_latitude' => $plantationLat,
                    'plantation_longitude' => $plantationLng,
                ];
            }
        }

        return $rows;
    }

    /**
     * Pages plus petites : un seul appel de 10 000 fiches dépasse souvent le délai de l'API.
     *
     * @return list<array<string, mixed>>
     */
    private function fetchPlanteursForPlantations(): array
    {
        $limit = 250;
        $page = 1;
        $collected = [];
        $totalPages = 1;

        do {
            $json = $this->requestJson(
                'get',
                config('planteurs.api_base').'/planteurs.php',
                ['page' => $page, 'limit' => $limit],
                [],
                90,
                false,
            );
            $batch = [];
            foreach ($json['data']['planteurs'] ?? [] as $planteur) {
                if (is_array($planteur)) {
                    $batch[] = $planteur;
                }
            }

            $collected = array_merge($collected, $batch);
            $total = (int) ($json['data']['total'] ?? 0);
            $totalPages = max(1, (int) ($json['data']['total_pages'] ?? 1));

            if ($batch === [] || ($total > 0 && count($collected) >= $total)) {
                break;
            }

            $page++;
        } while ($page <= $totalPages && $page <= 80);

        return $collected;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function allPlanteurs(): array
    {
        $json = $this->getPlanteurs(['page' => 1, 'limit' => 10000]);
        $rows = is_array($json['data']['planteurs'] ?? null) ? $json['data']['planteurs'] : [];
        $collected = [];
        foreach ($rows as $item) {
            if (is_array($item)) {
                $collected[] = $item;
            }
        }

        $total = (int) ($json['data']['total'] ?? 0);
        $totalPages = max(1, (int) ($json['data']['total_pages'] ?? 1));
        if ($totalPages <= 1 || ($total > 0 && count($collected) >= $total)) {
            return $collected;
        }

        for ($page = 2; $page <= $totalPages && $page <= 200; $page++) {
            $next = $this->getPlanteurs(['page' => $page, 'limit' => 100]);
            foreach ($next['data']['planteurs'] ?? [] as $item) {
                if (is_array($item)) {
                    $collected[] = $item;
                }
            }
        }

        return $collected;
    }

    private function normalizeName(string $value): string
    {
        $value = trim(mb_strtolower($value));
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

        $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        if (is_string($ascii) && $ascii !== '') {
            $value = strtolower($ascii);
        }

        $value = preg_replace('/[^a-z0-9 ]+/', '', $value) ?? $value;

        return trim(preg_replace('/\s+/', ' ', $value) ?? $value);
    }

    private function normalizePhone(string $value): string
    {
        $digits = preg_replace('/\D+/', '', $value) ?? '';
        if (str_starts_with($digits, '225') && strlen($digits) > 10) {
            $digits = substr($digits, 3);
        }

        return strlen($digits) >= 8 ? $digits : '';
    }

    /**
     * @param  array<string, mixed>  $a
     * @param  array<string, mixed>  $b
     */
    private function isSamePerson(array $a, array $b): bool
    {
        $nomA = $this->normalizeName((string) ($a['nom_prenoms'] ?? ''));
        $nomB = $this->normalizeName((string) ($b['nom_prenoms'] ?? ''));
        if ($nomA !== '' && $nomA === $nomB) {
            return true;
        }

        $telA = $this->normalizePhone((string) ($a['telephone'] ?? ''));
        $telB = $this->normalizePhone((string) ($b['telephone'] ?? ''));

        return $telA !== '' && $telA === $telB;
    }

    public function getGlobalStats(): array
    {
        return $this->requestJson('get', config('planteurs.stats_url'));
    }

    public function getRegions(): array
    {
        $json = $this->getPlanteurs(['limit' => 10000]);
        $regions = [];

        foreach ($json['data']['planteurs'] ?? [] as $planteur) {
            if (! is_array($planteur)) {
                continue;
            }

            foreach ($this->normalizeExploitations($planteur) as $exploitation) {
                $region = $exploitation['region'] ?? '';
                $sousPref = $exploitation['sous_prefecture_village'] ?? '';

                if ($region === '') {
                    continue;
                }

                if (! isset($regions[$region])) {
                    $regions[$region] = [];
                }

                if ($sousPref !== '' && ! in_array($sousPref, $regions[$region], true)) {
                    $regions[$region][] = $sousPref;
                }
            }
        }

        ksort($regions);
        foreach ($regions as $region => $sousPrefs) {
            sort($regions[$region]);
        }

        return [
            'success' => true,
            'message' => 'Régions récupérées',
            'data' => ['regions' => $regions],
        ];
    }

    public function getDoublons(): array
    {
        $planteurs = [];
        foreach ($this->allPlanteurs() as $planteur) {
            $id = (int) ($planteur['id'] ?? 0);
            if ($id > 0) {
                $planteurs[$id] = $planteur;
            }
        }

        $parent = [];
        foreach (array_keys($planteurs) as $id) {
            $parent[$id] = $id;
        }

        $find = function (int $id) use (&$parent, &$find): int {
            if ($parent[$id] !== $id) {
                $parent[$id] = $find($parent[$id]);
            }

            return $parent[$id];
        };
        $union = function (int $a, int $b) use (&$parent, $find): void {
            $rootA = $find($a);
            $rootB = $find($b);
            if ($rootA !== $rootB) {
                $parent[$rootB] = $rootA;
            }
        };

        $byNom = [];
        $byTel = [];
        foreach ($planteurs as $id => $planteur) {
            $nom = $this->normalizeName((string) ($planteur['nom_prenoms'] ?? ''));
            if ($nom !== '') {
                $byNom[$nom][] = $id;
            }
            $tel = $this->normalizePhone((string) ($planteur['telephone'] ?? ''));
            if ($tel !== '') {
                $byTel[$tel][] = $id;
            }
        }

        foreach ([$byNom, $byTel] as $buckets) {
            foreach ($buckets as $ids) {
                $first = $ids[0];
                for ($i = 1, $count = count($ids); $i < $count; $i++) {
                    $union($first, $ids[$i]);
                }
            }
        }

        $grouped = [];
        foreach ($planteurs as $id => $planteur) {
            $grouped[$find($id)][] = $planteur;
        }

        $groupes = [];
        foreach ($grouped as $rows) {
            if (count($rows) < 2) {
                continue;
            }
            usort(
                $rows,
                fn (array $a, array $b): int => strcmp((string) ($a['created_at'] ?? ''), (string) ($b['created_at'] ?? ''))
            );
            $groupes[] = $rows;
        }

        usort(
            $groupes,
            fn (array $a, array $b): int => strcmp(
                $this->normalizeName((string) ($a[0]['nom_prenoms'] ?? '')),
                $this->normalizeName((string) ($b[0]['nom_prenoms'] ?? ''))
            )
        );

        $totalDoublons = 0;
        foreach ($groupes as $groupe) {
            $totalDoublons += count($groupe);
        }

        return [
            'success' => true,
            'message' => 'Doublons détectés sur le nom et prénoms ou le téléphone',
            'data' => [
                'groupes' => $groupes,
                'total_groupes' => count($groupes),
                'total_doublons' => $totalDoublons,
                'a_supprimer' => max(0, $totalDoublons - count($groupes)),
                'a_integrer' => max(0, $totalDoublons - count($groupes)),
            ],
        ];
    }

    /**
     * Intègre les champs d'une fiche doublon dans la fiche originale, puis retire la fiche doublon.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function integrerDoublon(array $data): array
    {
        $originalId = (int) ($data['original_id'] ?? $data['cible_id'] ?? 0);
        $doublonId = (int) ($data['doublon_id'] ?? $data['id'] ?? 0);

        if ($originalId <= 0 || $doublonId <= 0) {
            throw new RuntimeException('Identifiants de fiches manquants.');
        }
        if ($originalId === $doublonId) {
            throw new RuntimeException('La fiche originale et la fiche doublon doivent être distinctes.');
        }

        $original = $this->extractPlanteur($this->getPlanteurs(['id' => $originalId]), $originalId);
        $doublon = $this->extractPlanteur($this->getPlanteurs(['id' => $doublonId]), $doublonId);

        if ($original === null || $doublon === null) {
            throw new RuntimeException('Fiche originale ou fiche doublon introuvable.');
        }

        $exploitationId = (int) ($original['exploitation']['id'] ?? 0);
        if ($exploitationId <= 0) {
            throw new RuntimeException('La fiche originale n\'a pas d\'exploitation pour recevoir les champs.');
        }

        $copied = $this->copyChampsToExploitation($original, $doublon);
        if ($copied === 0) {
            throw new RuntimeException('Aucun champ n\'a pu être intégré depuis la fiche doublon.');
        }

        $this->requestJson(
            'post',
            config('planteurs.api_base').'/delete_planteur.php',
            ['action' => 'delete_planteur', 'id' => $doublonId],
            ['Content-Type' => 'application/json']
        );

        return [
            'success' => true,
            'message' => $copied.' champ(s) intégré(s) dans la fiche '.($original['numero_fiche'] ?? $originalId).'.',
            'data' => [
                'original_id' => $originalId,
                'doublon_id' => $doublonId,
                'champs_integres' => $copied,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $original
     * @param  array<string, mixed>  $doublon
     */
    private function copyChampsToExploitation(array $original, array $doublon): int
    {
        $exploitationId = (int) ($original['exploitation']['id'] ?? 0);
        $url = config('planteurs.api_base').'/parcelles.php';
        $copied = 0;

        $cultures = is_array($doublon['cultures'] ?? null) ? $doublon['cultures'] : [];
        $cultures = array_values(array_filter($cultures, 'is_array'));

        if ($cultures === [] && is_array($doublon['parcelles'] ?? null)) {
            $cultures = [[
                'type_culture' => '',
                'parcelles' => $doublon['parcelles'],
            ]];
        }

        foreach ($cultures as $culture) {
            $parcelles = is_array($culture['parcelles'] ?? null) ? $culture['parcelles'] : [];
            if ($parcelles === []) {
                $parcelles = [[]];
            }

            foreach ($parcelles as $parcelle) {
                if (! is_array($parcelle)) {
                    continue;
                }

                $points = $this->normalizeParcellePoints($parcelle['points'] ?? []);
                if (count($points) < 3) {
                    $points = $this->fallbackTriangle($doublon['exploitation'] ?? $original['exploitation'] ?? [], $points);
                }
                if (count($points) < 3) {
                    continue;
                }

                $this->requestJson('post', $url, [
                    'exploitation_id' => $exploitationId,
                    'nom' => trim((string) ($parcelle['nom'] ?? $culture['type_culture'] ?? $culture['autre_culture'] ?? 'Champ')),
                    'type_culture' => trim((string) ($culture['type_culture'] ?? $culture['autre_culture'] ?? $parcelle['nom'] ?? '')),
                    'superficie_ha' => $culture['superficie_ha'] ?? $parcelle['superficie_ha'] ?? $parcelle['superficie_calculee'] ?? '',
                    'age_culture' => $culture['age_culture'] ?? $culture['age'] ?? '',
                    'mode_culture' => $culture['mode_culture'] ?? '',
                    'production_estimee_kg' => $culture['production_estimee_kg'] ?? '',
                    'points' => $points,
                ], ['Content-Type' => 'application/json']);

                $copied++;
            }
        }

        return $copied;
    }

    /**
     * Centroïde des points GPS des parcelles tracées (plantation).
     *
     * @param  list<array<string, mixed>>  $parcelles
     * @return array{0: string, 1: string}
     */
    private function centroidFromParcelles(array $parcelles): array
    {
        $sumLat = 0.0;
        $sumLng = 0.0;
        $count = 0;

        foreach ($parcelles as $parcelle) {
            foreach ($this->normalizeParcellePoints($parcelle['points'] ?? []) as $point) {
                $sumLat += $point['latitude'];
                $sumLng += $point['longitude'];
                $count++;
            }
        }

        if ($count === 0) {
            return ['', ''];
        }

        return [
            $this->formatCoordinate($sumLat / $count),
            $this->formatCoordinate($sumLng / $count),
        ];
    }

    private function formatCoordinate(mixed $value): string
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return '';
        }

        $number = (float) $value;
        if ($number === 0.0) {
            return '';
        }

        return rtrim(rtrim(sprintf('%.6F', $number), '0'), '.') ?: '0';
    }

    /**
     * @return list<array{latitude: float, longitude: float}>
     */
    private function normalizeParcellePoints(mixed $raw): array
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }
        if (! is_array($raw)) {
            return [];
        }

        $points = [];
        foreach ($raw as $pt) {
            if (is_array($pt) && array_is_list($pt) && count($pt) >= 2) {
                $lat = (float) $pt[0];
                $lng = (float) $pt[1];
            } elseif (is_array($pt)) {
                $lat = (float) ($pt['latitude'] ?? $pt['lat'] ?? 0);
                $lng = (float) ($pt['longitude'] ?? $pt['lng'] ?? $pt['lon'] ?? 0);
            } else {
                continue;
            }

            if ($lat === 0.0 && $lng === 0.0) {
                continue;
            }
            $points[] = ['latitude' => $lat, 'longitude' => $lng];
        }

        return $points;
    }

    /**
     * @param  array<string, mixed>  $exploitation
     * @param  list<array{latitude: float, longitude: float}>  $points
     * @return list<array{latitude: float, longitude: float}>
     */
    private function fallbackTriangle(array $exploitation, array $points): array
    {
        $lat = (float) ($points[0]['latitude'] ?? $exploitation['latitude'] ?? 0);
        $lng = (float) ($points[0]['longitude'] ?? $exploitation['longitude'] ?? 0);
        if ($lat === 0.0 && $lng === 0.0) {
            return $points;
        }

        $delta = 0.00015;

        return [
            ['latitude' => $lat, 'longitude' => $lng],
            ['latitude' => $lat + $delta, 'longitude' => $lng],
            ['latitude' => $lat, 'longitude' => $lng + $delta],
        ];
    }

    /**
     * Importe des plantations (champs) rattachées à des planteurs déjà enregistrés.
     * Chaque ligne doit identifier le planteur (n° de fiche, id, ou nom + téléphone) et la culture.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function importPlantations(array $data): array
    {
        $rows = $data['rows'] ?? $data['plantations'] ?? [];
        if (! is_array($rows) || $rows === []) {
            throw new RuntimeException('Aucune ligne à importer.');
        }
        if (count($rows) > 500) {
            throw new RuntimeException('Maximum 500 lignes par import.');
        }

        set_time_limit(240);

        $index = $this->planteurImportIndex();
        $loaded = [];
        $seen = [];
        $imported = 0;
        $duplicates = 0;
        $skipped = 0;
        $errors = [];

        foreach ($rows as $offset => $row) {
            $line = $offset + 1;
            if (! is_array($row)) {
                $skipped++;
                $errors[] = 'Ligne '.$line.' : format invalide';
                continue;
            }

            try {
                $normalized = $this->normalizePlantationImportRow($row);
                $planteurId = $this->resolveImportPlanteurId($normalized, $index);
                if ($planteurId <= 0) {
                    throw new RuntimeException('planteur introuvable (indiquez le n° de fiche)');
                }

                if (! isset($loaded[$planteurId])) {
                    $json = $this->getPlanteurs(['id' => $planteurId]);
                    $planteur = $this->extractPlanteur($json, $planteurId);
                    if ($planteur === null) {
                        throw new RuntimeException('planteur introuvable');
                    }
                    $loaded[$planteurId] = $planteur;
                }

                $signature = $this->plantationImportSignature($planteurId, $normalized);
                if (isset($seen[$signature]) || $this->planteurHasPlantation($loaded[$planteurId], $normalized)) {
                    $duplicates++;
                    $skipped++;
                    $errors[] = 'Ligne '.$line.' : plantation déjà présente pour cette fiche';
                    continue;
                }

                $this->createImportedPlantation($loaded[$planteurId], $normalized);
                $seen[$signature] = true;
                $imported++;

                $json = $this->getPlanteurs(['id' => $planteurId]);
                $refreshed = $this->extractPlanteur($json, $planteurId);
                if (is_array($refreshed)) {
                    $loaded[$planteurId] = $refreshed;
                }
            } catch (RuntimeException $exception) {
                $skipped++;
                $errors[] = 'Ligne '.$line.' : '.$exception->getMessage();
            }
        }

        $message = $imported.' plantation(s) importée(s)';
        if ($duplicates > 0) {
            $message .= ', '.$duplicates.' déjà présente(s)';
        }
        if ($skipped > $duplicates) {
            $message .= ', '.($skipped - $duplicates).' ligne(s) ignorée(s)';
        }

        return [
            'success' => $imported > 0 || ($skipped - $duplicates) === 0,
            'message' => $message.'.',
            'data' => [
                'imported' => $imported,
                'duplicates' => $duplicates,
                'skipped' => $skipped,
                'errors' => $errors,
                'total' => count($rows),
            ],
        ];
    }

    /**
     * @return array{by_id: array<int, array<string, mixed>>, by_fiche: array<string, int>, by_person: array<string, int>}
     */
    private function planteurImportIndex(): array
    {
        $byId = [];
        $byFiche = [];
        $byPerson = [];

        foreach ($this->fetchPlanteursForPlantations() as $planteur) {
            $id = (int) ($planteur['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $byId[$id] = $planteur;
            $fiche = mb_strtolower(trim((string) ($planteur['numero_fiche'] ?? '')));
            if ($fiche !== '') {
                $byFiche[$fiche] = $id;
            }
            $person = $this->normalizeName((string) ($planteur['nom_prenoms'] ?? '')).'|'.$this->normalizePhone((string) ($planteur['telephone'] ?? ''));
            if (! str_ends_with($person, '|') && ! isset($byPerson[$person])) {
                $byPerson[$person] = $id;
            }
        }

        return [
            'by_id' => $byId,
            'by_fiche' => $byFiche,
            'by_person' => $byPerson,
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, string>
     */
    private function normalizePlantationImportRow(array $row): array
    {
        $aliases = [
            'numero_fiche' => ['numero_fiche', 'n_fiche', 'no_fiche', 'n_de_fiche', 'fiche'],
            'planteur_id' => ['planteur_id', 'id_planteur', 'id'],
            'nom_prenoms' => ['nom_prenoms', 'nom_et_prenoms', 'planteur'],
            'nom' => ['nom'],
            'prenom' => ['prenom', 'prenoms'],
            'telephone' => ['telephone', 'tel', 'contact'],
            'type_culture' => ['type_culture', 'culture', 'type'],
            'autre_culture' => ['autre_culture', 'precision_culture'],
            'superficie_ha' => ['superficie_ha', 'superficie', 'superficie_ha_'],
            'age_culture' => ['age_culture', 'age', 'age_annees'],
            'mode_culture' => ['mode_culture', 'mode'],
            'production_estimee_kg' => ['production_estimee_kg', 'production', 'production_estimee', 'production_kg'],
            'region' => ['region'],
            'sous_prefecture_village' => ['sous_prefecture_village', 'sous_prefecture', 'sous_pref'],
            'village' => ['village'],
            'latitude' => ['latitude', 'latitude_planteur', 'lat'],
            'longitude' => ['longitude', 'longitude_planteur', 'lng', 'lon'],
        ];

        $flat = [];
        foreach ($row as $key => $value) {
            if (is_array($value)) {
                continue;
            }
            $flat[$this->normalizeImportHeader((string) $key)] = trim((string) $value);
        }

        $normalized = [];
        foreach ($aliases as $canonical => $keys) {
            $normalized[$canonical] = '';
            foreach ($keys as $key) {
                if (($flat[$key] ?? '') !== '') {
                    $normalized[$canonical] = $flat[$key];
                    break;
                }
            }
        }

        if ($normalized['nom_prenoms'] === '') {
            $normalized['nom_prenoms'] = trim($normalized['nom'].' '.$normalized['prenom']);
        }
        if ($normalized['telephone'] !== '') {
            $normalized['telephone'] = trim($normalized['telephone'], " \t\"=");
        }
        if ($normalized['type_culture'] === '') {
            throw new RuntimeException('la culture est obligatoire');
        }
        if ($normalized['numero_fiche'] === '' && $normalized['planteur_id'] === '' && ($normalized['nom_prenoms'] === '' || $normalized['telephone'] === '')) {
            throw new RuntimeException('indiquez le n° de fiche du planteur');
        }

        return $normalized;
    }

    private function normalizeImportHeader(string $header): string
    {
        $header = trim(mb_strtolower($header));
        $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $header);
        if (is_string($ascii) && $ascii !== '') {
            $header = strtolower($ascii);
        }
        $header = preg_replace('/[^a-z0-9]+/', '_', $header) ?? $header;

        return trim($header, '_');
    }

    /**
     * @param  array<string, string>  $row
     * @param  array{by_id: array<int, array<string, mixed>>, by_fiche: array<string, int>, by_person: array<string, int>}  $index
     */
    private function resolveImportPlanteurId(array $row, array $index): int
    {
        $id = (int) $row['planteur_id'];
        if ($id > 0 && isset($index['by_id'][$id])) {
            return $id;
        }

        $fiche = mb_strtolower(trim($row['numero_fiche']));
        if ($fiche !== '' && isset($index['by_fiche'][$fiche])) {
            return $index['by_fiche'][$fiche];
        }

        $person = $this->normalizeName($row['nom_prenoms']).'|'.$this->normalizePhone($row['telephone']);
        if (! str_ends_with($person, '|') && isset($index['by_person'][$person])) {
            return $index['by_person'][$person];
        }

        return 0;
    }

    /**
     * @param  array<string, string>  $row
     */
    private function plantationImportSignature(int $planteurId, array $row): string
    {
        [$type, $autre] = $this->normalizeImportedCulture($row);
        $label = $this->normalizeName($type === 'Autre' && $autre !== '' ? $autre : $type);
        $superficie = $this->importDecimal($row['superficie_ha']);
        $superficieKey = $superficie === null ? '' : number_format($superficie, 2, '.', '');

        return $planteurId.'|'.$label.'|'.$superficieKey.'|'.$this->normalizeName($row['village']);
    }

    /**
     * @param  array<string, mixed>  $planteur
     * @param  array<string, string>  $row
     */
    private function planteurHasPlantation(array $planteur, array $row): bool
    {
        $wanted = $this->plantationImportSignature((int) ($planteur['id'] ?? 0), $row);
        foreach ($this->extractChamps($planteur) as $champ) {
            $existing = [
                'type_culture' => (string) ($champ['type_culture'] ?? ''),
                'autre_culture' => (string) ($champ['autre_culture'] ?? ''),
                'superficie_ha' => (string) ($champ['superficie_ha'] ?? ''),
                'village' => (string) ($champ['village'] ?? ''),
            ];
            if ($this->plantationImportSignature((int) ($planteur['id'] ?? 0), $existing + [
                'numero_fiche' => '',
                'planteur_id' => '',
                'nom_prenoms' => '',
                'nom' => '',
                'prenom' => '',
                'telephone' => '',
                'age_culture' => '',
                'mode_culture' => '',
                'production_estimee_kg' => '',
                'region' => '',
                'sous_prefecture_village' => '',
                'latitude' => '',
                'longitude' => '',
            ]) === $wanted) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, string>  $row
     * @return array{0: string, 1: string}
     */
    private function normalizeImportedCulture(array $row): array
    {
        $culture = trim($row['type_culture']);
        $autre = trim($row['autre_culture']);
        $key = $this->normalizeName($culture);

        if (str_contains($key, 'palmier')) {
            return ['Palmier a huile', ''];
        }
        if (str_contains($key, 'hevea')) {
            return ['Hevea', ''];
        }
        if ($key === 'autre') {
            return ['Autre', $autre !== '' ? $autre : 'Autre'];
        }

        return ['Autre', $autre !== '' ? $autre : $culture];
    }

    private function importDecimal(string $value): ?float
    {
        $raw = str_replace(["\u{00A0}", ' ', ','], ['', '', '.'], trim($value));
        if ($raw === '') {
            return null;
        }
        if (! is_numeric($raw) || (float) $raw < 0) {
            throw new RuntimeException('valeur numérique invalide : '.$value);
        }

        return (float) $raw;
    }

    /**
     * @param  array<string, mixed>  $planteur
     * @param  array<string, string>  $row
     */
    private function createImportedPlantation(array $planteur, array $row): void
    {
        $planteurId = (int) ($planteur['id'] ?? 0);
        [$type, $autre] = $this->normalizeImportedCulture($row);
        $mode = $this->normalizeImportedMode($row['mode_culture']);
        $superficie = $this->importDecimal($row['superficie_ha']);
        $age = $this->importDecimal($row['age_culture']);
        $production = $this->importDecimal($row['production_estimee_kg']);
        $latitude = $this->importCoordinate($row['latitude']);
        $longitude = $this->importCoordinate($row['longitude']);

        $target = $this->matchImportExploitation($planteur, $row);
        $payload = [
            'planteur_id' => $planteurId,
            'type_culture' => $type,
            'autre_culture' => $autre,
            'superficie_ha' => $superficie,
            'age_culture' => $age === null ? null : (int) $age,
            'mode_culture' => $mode,
            'production_estimee_kg' => $production,
            'region' => $row['region'],
            'sous_prefecture_village' => $row['sous_prefecture_village'],
            'village' => $row['village'],
            'latitude' => $latitude,
            'longitude' => $longitude,
        ];
        if ($target !== null) {
            $payload['exploitation_id'] = (int) ($target['id'] ?? 0);
        }

        try {
            $this->requestJson('post', config('planteurs.api_base').'/champ.php', $payload + ['op' => 'create'], [
                'Content-Type' => 'application/json',
            ]);

            return;
        } catch (RuntimeException $exception) {
            if (! str_contains($exception->getMessage(), 'Opération inconnue')) {
                throw $exception;
            }
        }

        $location = $target ?? [];
        $this->requestJson('post', config('planteurs.api_base').'/exploitation.php', [
            'op' => 'create',
            'planteur_id' => $planteurId,
            'exploitation' => [
                'region' => $row['region'] !== '' ? $row['region'] : ($location['region'] ?? null),
                'sous_prefecture_village' => $row['sous_prefecture_village'] !== '' ? $row['sous_prefecture_village'] : ($location['sous_prefecture_village'] ?? null),
                'village' => $row['village'] !== '' ? $row['village'] : ($location['village'] ?? null),
                'latitude' => $latitude ?? ($location['latitude'] ?? null),
                'longitude' => $longitude ?? ($location['longitude'] ?? null),
            ],
            'cultures' => [[
                'type_culture' => $type,
                'autre_culture' => $autre !== '' ? $autre : null,
                'superficie_ha' => $superficie,
                'age_culture' => $age === null ? null : (int) $age,
                'mode_culture' => $mode !== '' ? $mode : null,
                'production_estimee_kg' => $production,
            ]],
        ], [
            'Content-Type' => 'application/json',
        ]);
    }

    private function normalizeImportedMode(string $mode): string
    {
        $key = $this->normalizeName($mode);
        if ($key === '') {
            return '';
        }
        if ($key === 'pur') {
            return 'Pur';
        }
        if (str_starts_with($key, 'associ')) {
            return 'Associe';
        }

        return trim($mode);
    }

    private function importCoordinate(string $value): ?float
    {
        $raw = str_replace(',', '.', trim($value));
        if ($raw === '') {
            return null;
        }
        if (! is_numeric($raw)) {
            throw new RuntimeException('coordonnée invalide : '.$value);
        }

        return (float) $raw;
    }

    /**
     * Exploitation cible : celle dont la localisation correspond aux colonnes fournies.
     * Sans localisation, la première exploitation. Une localisation différente crée une nouvelle exploitation.
     *
     * @param  array<string, mixed>  $planteur
     * @param  array<string, string>  $row
     * @return array<string, mixed>|null
     */
    private function matchImportExploitation(array $planteur, array $row): ?array
    {
        $exploitations = $this->normalizeExploitations($planteur);
        if ($exploitations === []) {
            return null;
        }

        $region = $this->normalizeName($row['region']);
        $sousPrefecture = $this->normalizeName($row['sous_prefecture_village']);
        $village = $this->normalizeName($row['village']);
        if ($region === '' && $sousPrefecture === '' && $village === '') {
            return $exploitations[0];
        }

        foreach ($exploitations as $exploitation) {
            if ($region !== '' && $this->normalizeName((string) ($exploitation['region'] ?? '')) !== $region) {
                continue;
            }
            if ($sousPrefecture !== '' && $this->normalizeName((string) ($exploitation['sous_prefecture_village'] ?? '')) !== $sousPrefecture) {
                continue;
            }
            if ($village !== '' && $this->normalizeName((string) ($exploitation['village'] ?? '')) !== $village) {
                continue;
            }

            return $exploitation;
        }

        return null;
    }

    public function post(array $data): array
    {
        $action = $data['action'] ?? '';

        // Toute écriture (champ, planteur, import…) peut changer la liste des plantations
        $this->forgetPlantationsCache();

        if ($action === 'integrer_doublon') {
            return $this->integrerDoublon($data);
        }

        if ($action === 'update_champ' || $action === 'delete_champ') {
            return $this->saveChamp($action === 'update_champ' ? 'update' : 'delete', $data);
        }

        if ($action === 'import_plantations') {
            return $this->importPlantations($data);
        }

        if ($action === 'delete_planteur') {
            return $this->deletePlanteur($data);
        }

        if ($action === 'update_exploitation') {
            return $this->updateExploitation($data);
        }

        $url = match ($action) {
            'update_planteur' => config('planteurs.api_base').'/update_planteur.php',
            'delete_planteur' => config('planteurs.api_base').'/delete_planteur.php',
            'import_planteurs' => config('planteurs.api_base').'/api_import_planteurs.php',
            'create_planteur' => config('planteurs.api_base').'/api_import_planteurs.php',
            default => throw new RuntimeException('Action non supportée : '.$action),
        };

        if ($action === 'create_planteur') {
            return $this->createPlanteur($data);
        }

        if ($action === 'import_planteurs') {
            $rows = $data['rows'] ?? $data['planteurs'] ?? [];
            if (! is_array($rows) || $rows === []) {
                throw new RuntimeException('Aucune ligne à importer.');
            }

            return $this->requestJson('post', $url, ['rows' => $rows], [
                'Content-Type' => 'application/json',
            ]);
        }

        $json = $this->requestJson('post', $url, $data, [
            'Content-Type' => 'application/json',
        ]);

        return $json;
    }

    /**
     * Localisation (région, sous-préfecture, village) d'une exploitation : commune à tous ses champs.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function updateExploitation(array $data): array
    {
        $exploitationId = (int) ($data['exploitation_id'] ?? 0);
        if ($exploitationId <= 0) {
            throw new RuntimeException('Identifiant de l\'exploitation manquant.');
        }

        $payload = [
            'id' => $exploitationId,
            'planteur_id' => (int) ($data['planteur_id'] ?? 0),
        ];
        foreach (['region', 'sous_prefecture_village', 'village'] as $field) {
            if (array_key_exists($field, $data)) {
                $payload[$field] = trim((string) $data[$field]);
            }
        }

        return $this->requestJson('post', config('planteurs.api_base').'/update_exploitation.php', $payload, [
            'Content-Type' => 'application/json',
        ]);
    }

    /**
     * Modifie ou supprime un champ (culture + parcelles) sur l'API distante.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function saveChamp(string $op, array $data): array
    {
        $champId = (int) ($data['champ_id'] ?? $data['id'] ?? 0);
        if ($champId <= 0) {
            throw new RuntimeException('Identifiant du champ manquant.');
        }

        $payload = [
            'op' => $op,
            'id' => $champId,
            'planteur_id' => (int) ($data['planteur_id'] ?? 0),
        ];

        if ($op === 'update') {
            $typeCulture = trim((string) ($data['type_culture'] ?? ''));
            if ($typeCulture === '') {
                throw new RuntimeException('Le type de culture est obligatoire.');
            }
            foreach (['superficie_ha', 'age_culture', 'production_estimee_kg'] as $field) {
                $value = $data[$field] ?? '';
                if ($value !== '' && $value !== null && (! is_numeric($value) || (float) $value < 0)) {
                    throw new RuntimeException('Valeur invalide pour « '.$field.' ».');
                }
            }
            $payload += [
                'type_culture' => $typeCulture,
                'autre_culture' => trim((string) ($data['autre_culture'] ?? '')),
                'superficie_ha' => $data['superficie_ha'] ?? '',
                'age_culture' => $data['age_culture'] ?? '',
                'mode_culture' => trim((string) ($data['mode_culture'] ?? '')),
                'production_estimee_kg' => $data['production_estimee_kg'] ?? '',
            ];
        }

        return $this->requestJson('post', config('planteurs.api_base').'/champ.php', $payload, [
            'Content-Type' => 'application/json',
        ]);
    }

    /**
     * Supprime tous les champs (cultures + parcelles) du planteur, puis sa fiche.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function deletePlanteur(array $data): array
    {
        $id = (int) ($data['id'] ?? $data['planteur_id'] ?? 0);
        if ($id <= 0) {
            throw new RuntimeException('Identifiant du planteur manquant.');
        }

        $champsSupprimes = $this->deleteAllChamps($id);

        $json = $this->requestJson(
            'post',
            config('planteurs.api_base').'/delete_planteur.php',
            ['action' => 'delete_planteur', 'id' => $id],
            ['Content-Type' => 'application/json']
        );

        $json['message'] = 'Planteur supprimé avec '.$champsSupprimes.' champ(s).';
        $json['champs_supprimes'] = $champsSupprimes;

        return $json;
    }

    private function deleteAllChamps(int $planteurId): int
    {
        try {
            $json = $this->requestJson('post', config('planteurs.api_base').'/champ.php', [
                'op' => 'delete_all',
                'planteur_id' => $planteurId,
            ], ['Content-Type' => 'application/json']);

            return (int) ($json['data']['champs_supprimes'] ?? 0);
        } catch (RuntimeException $e) {
            // champ.php sans "delete_all" (ancienne version) : suppression champ par champ
            if (! str_contains($e->getMessage(), 'Opération inconnue')) {
                throw $e;
            }
        }

        $planteur = $this->extractPlanteur($this->getPlanteurs(['id' => $planteurId]), $planteurId);
        if ($planteur === null) {
            return 0;
        }

        $count = 0;
        foreach ($this->extractChamps($planteur) as $champ) {
            if (! ($champ['editable'] ?? false)) {
                continue;
            }
            $this->saveChamp('delete', ['champ_id' => $champ['id'], 'planteur_id' => $planteurId]);
            $count++;
        }

        return $count;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function createPlanteur(array $data): array
    {
        $exploitation = is_array($data['exploitation'] ?? null) ? $data['exploitation'] : [];
        $nom = trim((string) ($data['nom_prenoms'] ?? ''));

        if ($nom === '') {
            throw new RuntimeException('Le nom et prénoms sont obligatoires.');
        }

        $row = [
            'nom_prenoms' => $nom,
            'telephone' => trim((string) ($data['telephone'] ?? '')),
            'piece_identite' => trim((string) ($data['piece_identite'] ?? '')),
            'date_naissance' => trim((string) ($data['date_naissance'] ?? '')),
            'lieu_naissance' => trim((string) ($data['lieu_naissance'] ?? '')),
            'situation_matrimoniale' => trim((string) ($data['situation_matrimoniale'] ?? '')),
            'nombre_enfants' => $data['nombre_enfants'] ?? '',
            'region' => trim((string) ($exploitation['region'] ?? $data['region'] ?? '')),
            'sous_prefecture_village' => trim((string) ($exploitation['sous_prefecture_village'] ?? $data['sous_prefecture_village'] ?? '')),
            'village' => trim((string) ($exploitation['village'] ?? $data['village'] ?? '')),
            'latitude' => trim((string) ($exploitation['latitude'] ?? $data['latitude'] ?? '')),
            'longitude' => trim((string) ($exploitation['longitude'] ?? $data['longitude'] ?? '')),
            'collecteur' => trim((string) ($data['collecteur'] ?? '')),
        ];

        return $this->requestJson(
            'post',
            config('planteurs.api_base').'/api_import_planteurs.php',
            ['rows' => [$row]],
            ['Content-Type' => 'application/json'],
        );
    }

    /**
     * @param  array<string, mixed>  $queryParams
     * @return array<string, mixed>
     */
    private function proxyRemoteGet(string $url, array $queryParams): array
    {
        $json = $this->requestJson('get', $url, $queryParams);

        if (($json['success'] ?? false) === true) {
            if (isset($json['data']['planteurs']) && is_array($json['data']['planteurs'])) {
                foreach ($json['data']['planteurs'] as $index => $planteur) {
                    if (is_array($planteur)) {
                        $json['data']['planteurs'][$index] = $this->enrichPlanteur($planteur);
                    }
                }
            } elseif (isset($json['data']) && is_array($json['data']) && isset($json['data']['id'])) {
                $json['data'] = $this->enrichPlanteur($json['data']);
            }
        }

        return $json;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $headers
     * @return array<string, mixed>
     */
    private function requestJson(string $method, string $url, array $payload = [], array $headers = [], int $timeout = 60, bool $retry = true): array
    {
        try {
            $pending = Http::timeout($timeout)
                ->connectTimeout(15)
                ->acceptJson();

            if ($retry) {
                $pending = $pending->retry(2, 1500, fn ($exception): bool => $exception instanceof ConnectionException
                    || ($exception instanceof RequestException && $exception->response->serverError()), throw: false);
            }

            if ($headers !== []) {
                $pending = $pending->withHeaders($headers);
            }

            $response = strtolower($method) === 'post'
                ? $pending->post($url, $payload)
                : $pending->get($url, $payload);
        } catch (ConnectionException) {
            throw new RuntimeException(
                'L\'API planteurs ne répond pas (délai dépassé). Réessayez dans quelques instants.'
            );
        }

        $json = $response->json();

        if (! is_array($json)) {
            throw new RuntimeException(match (true) {
                $response->status() === 404 => 'Le fichier '.basename((string) parse_url($url, PHP_URL_PATH)).' est introuvable sur le serveur API (HTTP 404). Il doit y être déployé.',
                $response->serverError() => 'L\'API planteurs a renvoyé une erreur serveur (HTTP '.$response->status().'). Réessayez dans quelques instants.',
                default => 'Réponse invalide de l\'API planteurs.',
            });
        }

        if (! $response->successful()) {
            throw new RuntimeException(
                $json['error'] ?? $json['message'] ?? 'Impossible de joindre l\'API planteurs.'
            );
        }

        return $json;
    }

    private function enrichPlanteur(array $planteur): array
    {
        $bucket = (string) config('planteurs.minio_bucket', 'planteurs');

        $photoKey = '';
        if (! empty($planteur['photo_url'])
            && is_string($planteur['photo_url'])
            && preg_match('/^https?:\/\//i', $planteur['photo_url'])
            && ! $this->urlHasSignature($planteur['photo_url'])) {
            $photoKey = $this->extractObjectKeyFromUrl($planteur['photo_url'], $bucket);
        }

        if ($photoKey === '') {
            $photoKey = $this->extractPhotoKey($planteur);
        }

        if ($photoKey !== '' && (empty($planteur['photo_url']) || ! $this->urlHasSignature((string) ($planteur['photo_url'] ?? '')))) {
            $presigned = $this->minio->getPresignedUrl($photoKey, 3600, $bucket);
            if ($presigned) {
                $planteur['photo_url'] = $presigned;
            }
        }

        if (isset($planteur['exploitation']) && is_array($planteur['exploitation'])) {
            $planteur['exploitation'] = $this->presignExploitationVideo($planteur['exploitation'], $bucket);
        }

        $planteur['exploitations'] = array_map(
            fn (array $exploitation): array => $this->presignExploitationVideo($exploitation, $bucket),
            $this->normalizeExploitations($planteur)
        );
        $planteur['nb_exploitations'] = count($planteur['exploitations']);

        return $planteur;
    }

    /**
     * @param  array<string, mixed>  $exploitation
     * @return array<string, mixed>
     */
    private function presignExploitationVideo(array $exploitation, string $bucket): array
    {
        $videoKey = '';
        $videoUrl = $exploitation['video_url'] ?? '';

        if (is_string($videoUrl) && $videoUrl !== '' && preg_match('/^https?:\/\//i', $videoUrl) && ! $this->urlHasSignature($videoUrl)) {
            $videoKey = $this->extractObjectKeyFromUrl($videoUrl, $bucket);
        }

        if ($videoKey === '' && ! empty($exploitation['video']) && is_string($exploitation['video'])) {
            $videoKey = trim($exploitation['video']);
        }

        if ($videoKey !== '' && (empty($videoUrl) || ! $this->urlHasSignature((string) $videoUrl))) {
            $presignedVideo = $this->minio->getPresignedUrl($videoKey, 3600, $bucket);
            if ($presignedVideo) {
                $exploitation['video_url'] = $presignedVideo;
            }
        }

        return $exploitation;
    }

    private function extractPhotoKey(array $planteur): string
    {
        foreach (['photo', 'photo_planteur', 'image', 'image_planteur', 'avatar', 'profil_photo', 'photo_key', 'image_key'] as $key) {
            if (! empty($planteur[$key]) && is_string($planteur[$key])) {
                return trim($planteur[$key]);
            }
        }

        return '';
    }

    private function extractObjectKeyFromUrl(string $url, string $bucket): string
    {
        $parts = parse_url(trim($url));

        if (! is_array($parts) || empty($parts['path'])) {
            return '';
        }

        $prefix = '/'.trim($bucket, '/').'/';

        if (! str_starts_with($parts['path'], $prefix)) {
            return '';
        }

        return ltrim(substr($parts['path'], strlen($prefix)), '/');
    }

    private function urlHasSignature(string $url): bool
    {
        $parts = parse_url($url);

        if (! is_array($parts) || empty($parts['query'])) {
            return false;
        }

        parse_str($parts['query'], $query);

        return isset($query['X-Amz-Signature']);
    }
}
