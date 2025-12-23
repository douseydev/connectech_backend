<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCategorieRequest extends FormRequest
{
    /**
     * Détermine si l'utilisateur est autorisé à faire cette demande.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Règles de validation pour la requête de mise à jour.
     *
     * @return array
     */
    public function rules()
    {
        $categorieId = $this->route('id'); // Récupère l'ID depuis l'URL

        return [
            'nom' => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique('categories', 'nom')->ignore($categorieId)
            ],
            'description' => 'sometimes|nullable|string|max:1000',
        ];
    }

    /**
     * Messages personnalisés pour les règles de validation.
     *
     * @return array
     */
    public function messages()
    {
        return [
            'nom.string' => 'Le nom doit être une chaîne de caractères.',
            'nom.max' => 'Le nom ne peut pas dépasser 255 caractères.',
            'nom.unique' => 'Cette catégorie existe déjà.',
            'description.string' => 'La description doit être une chaîne de caractères.',
            'description.max' => 'La description ne doit pas dépasser 1000 caractères.',
        ];
    }
}