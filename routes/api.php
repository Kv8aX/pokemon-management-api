<?php

use App\Http\Controllers\BannedPokemonController;
use App\Http\Controllers\PokemonInfoController;
use Illuminate\Support\Facades\Route;

/**
 * @OA\Info(
 *   title="Pokemon Management API",
 *   version="1.0.0",
 *   description="API stworzone jako zadanie rekrutacyjne do aarmy.gg służące do zarządzania zakazanymi pokemonami i pobierania informacji z PokeAPI."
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

Route::middleware('secret.key')->group(function () {
    Route::get('/banned', [BannedPokemonController::class, 'index']);
    Route::post('/banned', [BannedPokemonController::class, 'store']);
    Route::delete('/banned/{name}', [BannedPokemonController::class, 'destroy']);

    Route::post('/info', [PokemonInfoController::class, 'showMany']);
});
