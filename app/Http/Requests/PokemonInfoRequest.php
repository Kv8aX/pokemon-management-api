<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Walidacja requestu do /info
 *
 * Oczekuje:
 * {
 *   "names": ["pikachu", "charizard", "..."]
 * }
 */
class PokemonInfoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'names'   => ['required', 'array', 'min:1'],
            'names.*' => ['required', 'string', 'max:255'],
        ];
    }
}
