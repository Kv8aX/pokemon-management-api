<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/**
 * Prosty klient do PokeAPI.
 */
class PokeApiClient
{
    private string $baseUri = 'https://pokeapi.co/api/v2';

    /**
     * Zwraca dane wskazanego pokemona
     *
     * @param string $name
     * @return array<string,mixed>|null
     */
    public function getPokemon(string $name): ?array
    {
        $url = $this->baseUri . '/pokemon/' . strtolower(trim($name));

        $response = Http::withoutVerifying()
            ->timeout(10)
            ->get($url);

        if ($response->status() === 404) {
            return null;
        }

        $response->throw();

        return $response->json();
    }
}
