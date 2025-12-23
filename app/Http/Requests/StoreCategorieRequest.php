<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCategorieRequest extends FormRequest
{
    /**
     * Détermine si l'utilisateur est autorisé à faire cette demande.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;  // Assurez-vous que l'utilisateur est authentifié si nécessaire
    }

    /**
     * Règles de validation pour la requête.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'nom' => 'required|string|max:255|unique:categories,nom', 
            'description' => 'nullable|string|max:1000',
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
            'nom.required' => 'Le nom de la catégorie est obligatoire.',
            'nom.unique' => 'Cette catégorie existe déjà.',
            'description.max' => 'La description ne doit pas dépasser 1000 caractères.',
        ];
    }
}

