<?php

namespace App\Http\Controllers;

use App\Http\Requests\PokemonInfoRequest;
use App\Models\BannedPokemon;
use App\Services\PokeApiClient;
use Illuminate\Http\JsonResponse;
use OpenApi\Annotations as OA;

/**
 * Controller PokemonInfoController pobierania informacji o pokemonach
 * Endpoint /info – pobieranie informacji o pokemonach
 */
class PokemonInfoController extends Controller
{
    private PokeApiClient $pokeApi;

    public function __construct(PokeApiClient $pokeApi)
    {
        $this->pokeApi = $pokeApi;
    }

    /**
     * Zwraca informacje o wybranych pokemonach z PokeApi, ze sprawdzeniem czy istnieją na liście zakazanych
     *
     * Request (lista pokemonów):
     * {
     *   "names": ["pikachu", "charizard", "test123"]
     * }
     *
     * Response:
     * {
     *   "data": [
     *     {
     *       "name": "pikachu",
     *       "height": 4,
     *       "weight": 60,
     *       "types": ["electric"],
     *       "abilities": ["static", "lightning-rod"],
     *       "source": "official"
     *     }
     *   ],
     *   "meta": {
     *     "requested": ["pikachu","charizard","test123"],
     *     "banned": ["charizard"],
     *     "not_found": ["test123"]
     *   }
     * }
     *
     * @param PokemonInfoRequest $request
     * @return JsonResponse
     *
     * @OA\Post(
     *   path="/api/info",
     *   summary="Pobieranie informacji o pokemonach",
     *   tags={"Info"},
     *   @OA\RequestBody(
     *     required=true,
     *     @OA\JsonContent(
     *       required={"names"},
     *       @OA\Property(
     *         property="names",
     *         type="array",
     *         @OA\Items(type="string", example="pikachu")
     *       )
     *     )
     *   ),
     *   @OA\Response(
     *     response=200,
     *     description="Zwrócono informacje o pokemonach, z pominięciem zakazanych",
     *     @OA\JsonContent(
     *       @OA\Property(
     *         property="data",
     *         type="array",
     *         @OA\Items(ref="#/components/schemas/PokemonInfoItem")
     *       ),
     *       @OA\Property(
     *         property="meta",
     *         type="object",
     *         @OA\Property(property="requested", type="array", @OA\Items(type="string")),
     *         @OA\Property(property="banned", type="array", @OA\Items(type="string")),
     *         @OA\Property(property="not_found", type="array", @OA\Items(type="string"))
     *       )
     *     )
     *   ),
     *   @OA\Response(response=422, description="Błędne dane wejściowe"),
     *   @OA\Response(response=401, description="Brak nagłówka X-SUPER-SECRET-KEY"),
     *   @OA\Response(response=403, description="Niepoprawny sekret")
     * )
     */
    public function showMany(PokemonInfoRequest $request): JsonResponse
    {
        $requested = $request->validated()['names'];

        $normalized = [];
        foreach ($requested as $name) {
            $n = mb_strtolower(trim($name));
            if ($n !== '') {
                $normalized[$n] = true;
            }
        }
        $names = array_keys($normalized);

        if ($names === []) {
            return response()->json([
                'data' => [],
                'meta' => [
                    'requested' => $requested,
                    'banned'    => [],
                    'not_found' => [],
                ],
            ]);
        }

        // Pobranie listy zakazanych
        $banned = BannedPokemon::query()
            ->whereIn('name', $names)
            ->pluck('name')
            ->all();

        //Wylistowanie tylko dozwolonych
        $allowed = array_values(array_diff($names, $banned));

        $data     = [];
        $notFound = [];

        foreach ($allowed as $name) {
            try {
                $payload = $this->pokeApi->getPokemon($name);
            } catch (\Throwable $e) {
                $payload = null;
            }

            if ($payload === null) {
                $notFound[] = $name;
                continue;
            }

            $data[] = [
                'name'      => $payload['name'] ?? $name,
                'height'    => $payload['height'] ?? null,
                'weight'    => $payload['weight'] ?? null,
                'types'     => isset($payload['types'])
                    ? array_values(array_filter(array_map(
                        static fn (array $t) => $t['type']['name'] ?? null,
                        $payload['types']
                    )))
                    : [],
                'abilities' => isset($payload['abilities'])
                    ? array_values(array_filter(array_map(
                        static fn (array $a) => $a['ability']['name'] ?? null,
                        $payload['abilities']
                    )))
                    : [],
                'source'    => 'official',
            ];
        }

        return response()->json([
            'data' => $data,
            'meta' => [
                'requested' => $requested,
                'banned'    => $banned,
                'not_found' => $notFound,
            ],
        ]);
    }
}
