<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreScreeningRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'genre_id' => ['required', 'integer', 'exists:genres,id'],
            'title' => ['required', 'string', 'max:255'],
            'synopsis' => ['required', 'string'],
            'ticket_price' => ['required', 'numeric', 'min:0'],
            'max_seats' => ['required', 'integer', 'min:1'],
            'screening_date' => ['required', 'date'],
            'is_open' => ['sometimes', 'boolean'],
            'tags' => ['sometimes', 'array'],
            'tags.*' => ['integer', 'exists:tags,id'],
        ];
    }

    /**
     * Get the custom validation messages in French.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'genre_id.required' => 'Le genre est obligatoire.',
            'genre_id.integer' => 'L\'identifiant du genre doit être un entier.',
            'genre_id.exists' => 'Le genre sélectionné est invalide.',
            'title.required' => 'Le titre du film est obligatoire.',
            'title.string' => 'Le titre du film doit être une chaîne de caractères.',
            'title.max' => 'Le titre du film ne doit pas dépasser 255 caractères.',
            'synopsis.required' => 'Le synopsis est obligatoire.',
            'synopsis.string' => 'Le synopsis doit être une chaîne de caractères.',
            'ticket_price.required' => 'Le prix du billet est obligatoire.',
            'ticket_price.numeric' => 'Le prix du billet doit être un nombre.',
            'ticket_price.min' => 'Le prix du billet doit être supérieur ou égal à 0.',
            'max_seats.required' => 'Le nombre maximal de places est obligatoire.',
            'max_seats.integer' => 'Le nombre de places doit être un entier.',
            'max_seats.min' => 'Le nombre de places doit être au moins 1.',
            'screening_date.required' => 'La date de projection est obligatoire.',
            'screening_date.date' => 'La date de projection doit être une date valide.',
            'is_open.boolean' => 'Le statut d\'ouverture doit être un booléen.',
            'tags.array' => 'Les étiquettes doivent être fournies sous forme de tableau.',
            'tags.*.integer' => 'Chaque étiquette doit être un identifiant entier.',
            'tags.*.exists' => 'Une ou plusieurs étiquettes sélectionnées sont invalides.',
        ];
    }
}
