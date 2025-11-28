<?php

declare(strict_types=1);

namespace App;

use OpenApi\Annotations as OA;

/**
 * @OA\Info(
 *   title="Pokemon Management API",
 *   version="1.0.0",
 *   description="API do zarządzania zakazanymi pokemonami i pobierania informacji z PokeAPI."
 * )
 *
 * @OA\Server(
 *   url="http://127.0.0.1:8000",
 *   description="Środowisko lokalne"
 * )
 *
 * @OA\Tag(
 *   name="Banned",
 *   description="Operacje na rejestrze zakazanych pokemonów"
 * )
 *
 * @OA\Tag(
 *   name="Info",
 *   description="Pobieranie informacji o pokemonach"
 * )
 */
final class OpenApiInfo
{
    // Pusta klasa – służy tylko jako kontener na adnotacje.
}
