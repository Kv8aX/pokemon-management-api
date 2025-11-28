<?php

declare(strict_types=1);

namespace App\OpenApi\Schemas;

use OpenApi\Annotations as OA;

/**
 * Schematy odpowiedzi dla endpointów związanych z informacjami o pokemonach
 */
final class PokemonInfoSchemas
{
    /**
     * @OA\Schema(
     *   schema="PokemonInfoItem",
     *   type="object",
     *   required={"name"},
     *   @OA\Property(property="name", type="string", example="pikachu"),
     *   @OA\Property(property="height", type="integer", nullable=true, example=4),
     *   @OA\Property(property="weight", type="integer", nullable=true, example=60),
     *   @OA\Property(
     *     property="types",
     *     type="array",
     *     @OA\Items(type="string", example="electric")
     *   ),
     *   @OA\Property(
     *     property="abilities",
     *     type="array",
     *     @OA\Items(type="string", example="static")
     *   ),
     *   @OA\Property(property="source", type="string", example="official")
     * )
     */
    public const POKEMON_INFO_ITEM = 'pokemon_info_item';
}
