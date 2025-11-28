<?php

namespace App\Http\Controllers;

use App\Models\BannedPokemon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use OpenApi\Annotations as OA;

/**
 * Controller BannedPokemonController do zarządzania listą pokemonów zakazanych
 *
 * Endpointy:
 * - GET    /api/banned
 * - POST   /api/banned
 * - DELETE /api/banned/{name}
 */
class BannedPokemonController extends Controller
{
    /**
     * Lista wszystkich zakazanych pokemonów
     *
     * @return JsonResponse
     *
     * @OA\Get(
     *   path="/api/banned",
     *   summary="Lista zakazanych pokemonów",
     *   tags={"Banned"},
     *   @OA\Response(
     *     response=200,
     *     description="Zwraca listę zakazanych pokemonów",
     *     @OA\JsonContent(type="array", @OA\Items(ref="#/components/schemas/BannedPokemon"))
     *   ),
     *   @OA\Response(response=401, description="Brak nagłówka X-SUPER-SECRET-KEY"),
     *   @OA\Response(response=403, description="Niepoprawny sekret")
     * )
     */
    public function index(): JsonResponse
    {
        $items = BannedPokemon::query()
            ->orderBy('name')
            ->get();

        return response()->json($items);
    }

    /**
     * Dodaje pokemona do listy zakazanych
     *
     * Przykładowe body:
     * {
     *   "name": "charizard"
     * }
     *
     * @param Request $request
     * @return JsonResponse
     *
     * @OA\Post(
     *   path="/api/banned",
     *   summary="Dodanie pokemona do listy zakazanych",
     *   tags={"Banned"},
     *   @OA\RequestBody(
     *     required=true,
     *     @OA\JsonContent(
     *       required={"name"},
     *       @OA\Property(property="name", type="string", example="charizard")
     *     )
     *   ),
     *   @OA\Response(
     *     response=201,
     *     description="Pokemon dodany lub już istniał",
     *     @OA\JsonContent(ref="#/components/schemas/BannedPokemon")
     *   ),
     *   @OA\Response(response=422, description="Błędne dane wejściowe"),
     *   @OA\Response(response=401, description="Brak nagłówka X-SUPER-SECRET-KEY"),
     *   @OA\Response(response=403, description="Niepoprawny sekret")
     * )
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        //unikamy dublowania się w bazie danych
        $name = mb_strtolower($data['name']);

        $banned = BannedPokemon::firstOrCreate(['name' => $name]);

        return response()->json($banned, Response::HTTP_CREATED);
    }

    /**
     * Usuwa pokemona z listy zakazanych na podstawie nazwy
     *
     * @param string $name Nazwa pokemona z URL
     * @return JsonResponse
     *
     * @OA\Delete(
     *   path="/api/banned/{name}",
     *   summary="Usunięcie pokemona z listy zakazanych",
     *   tags={"Banned"},
     *   @OA\Parameter(
     *     name="name",
     *     in="path",
     *     required=true,
     *     description="Nazwa pokemona",
     *     @OA\Schema(type="string", example="charizard")
     *   ),
     *   @OA\Response(response=204, description="Usunięto lub nic nie było"),
     *   @OA\Response(response=404, description="Pokemon nie był na liście zakazanych"),
     *   @OA\Response(response=401, description="Brak nagłówka X-SUPER-SECRET-KEY"),
     *   @OA\Response(response=403, description="Niepoprawny sekret")
     * )
     */
    public function destroy(string $name): JsonResponse
    {
        $name = mb_strtolower($name);

        $deleted = BannedPokemon::where('name', $name)->delete();

        if (!$deleted) {
            return response()->json([
                'error'   => 'not_found',
                'message' => 'Pokemon nie znaleziony na liście zakazanych',
            ], Response::HTTP_NOT_FOUND);
        }

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }
}
