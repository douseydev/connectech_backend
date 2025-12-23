<?php

namespace App\Http\Controllers;

use App\Models\Categorie;
use App\Http\Requests\StoreCategorieRequest;
use App\Http\Requests\UpdateCategorieRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CategorieController extends Controller
{

    public function index()
    {
        // Vérification du rôle administrateur
        $user = auth()->user();
        if (!$user || $user->role !== 'admin') {
            return response()->json([
                'error' => 'Accès non autorisé. Seuls les administrateurs peuvent accéder à cette ressource.'
            ], 403);
        }

        // Récupération de toutes les catégories
        $categories = Categorie::all();

        return response()->json([
            'message' => 'Liste des catégories récupérée avec succès.',
            'data' => $categories
        ], 200);
    }

    /**
     * Créer une nouvelle catégorie
     * Accessible uniquement aux administrateurs
     */
    public function store(StoreCategorieRequest $request)
    {
        // Vérification du rôle administrateur
        $user = auth()->user();
        if (!$user || $user->role !== 'admin') {
            return response()->json([
                'error' => 'Accès non autorisé. Seuls les administrateurs peuvent créer des catégories.'
            ], 403);
        }

        // Les données sont déjà validées par StoreCategorieRequest
        $validated = $request->validated();

        // Création de la nouvelle catégorie avec date_creation
        $categorie = Categorie::create([
            'nom' => $validated['nom'],
            'description' => $validated['description'],
            'date_creation' => now(),
        ]);

        return response()->json([
            'message' => 'Catégorie créée avec succès.',
            'data' => $categorie,
        ], 201);
    }

    /**
     * Mettre à jour une catégorie existante
     * Accessible uniquement aux administrateurs
     */
    public function update(UpdateCategorieRequest $request, $id)
    {
        try {
            Log::info('=== DÉBUT MISE À JOUR CATÉGORIE ===', [
                'categorie_id' => $id,
                'champs_reçus' => $request->all()
            ]);

            // Vérification du rôle administrateur
            $user = auth()->user();

            if (!$user || $user->role !== 'admin') {
                Log::warning('Accès refusé - Non admin');
                return response()->json([
                    'error' => 'Accès non autorisé. Seuls les administrateurs peuvent modifier des catégories.'
                ], 403);
            }

            // Recherche de la catégorie à mettre à jour
            $categorie = Categorie::findOrFail($id);

            Log::info('Catégorie AVANT modification', [
                'categorie' => $categorie->toArray()
            ]);

            // Récupérer uniquement les champs validés qui ont été envoyés
            $validated = $request->validated();

            Log::info('Données validées reçues', [
                'validated' => $validated
            ]);

            // Mettre à jour UNIQUEMENT les champs envoyés
            foreach ($validated as $key => $value) {
                $categorie->$key = $value;
                Log::info("Champ '{$key}' modifié", [
                    'ancienne_valeur' => $categorie->getOriginal($key),
                    'nouvelle_valeur' => $value
                ]);
            }

            // Sauvegarder les modifications
            $saved = $categorie->save();

            Log::info('Résultat de la sauvegarde', [
                'saved' => $saved,
                'changes' => $categorie->getChanges()
            ]);

            Log::info('=== FIN MISE À JOUR CATÉGORIE (SUCCÈS) ===');

            return response()->json([
                'message' => 'Catégorie mise à jour avec succès.',
                'data' => $categorie,
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            Log::warning('Catégorie non trouvée', ['categorie_id' => $id]);

            return response()->json([
                'error' => 'Catégorie non trouvée.',
                'message' => "La catégorie avec l'ID {$id} n'existe pas."
            ], 404);
        } catch (\Exception $e) {
            Log::error('=== ERREUR MISE À JOUR CATÉGORIE ===', [
                'categorie_id' => $id,
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'error' => 'Une erreur est survenue lors de la mise à jour de la catégorie.',
                'message' => $e->getMessage()
            ], 500);
        }
    }


    /**
     * Afficher une catégorie spécifique
     * Accessible uniquement aux administrateurs
     */
    public function show($id)
    {
        // Vérification du rôle administrateur
        $user = auth()->user();
        if (!$user || $user->role !== 'admin') {
            return response()->json([
                'error' => 'Accès non autorisé. Seuls les administrateurs peuvent consulter cette ressource.'
            ], 403);
        }

        // Recherche de la catégorie par ID
        $categorie = Categorie::findOrFail($id);

        return response()->json([
            'message' => 'Catégorie récupérée avec succès.',
            'data' => $categorie
        ], 200);
    }

    /**
     * Mettre à jour une catégorie existante
     * Accessible uniquement aux administrateurs
     */


    /**
     * Supprimer une catégorie
     * Accessible uniquement aux administrateurs
     */
    public function destroy($id)
    {
        // Vérification du rôle administrateur
        $user = auth()->user();
        if (!$user || $user->role !== 'admin') {
            return response()->json([
                'error' => 'Accès non autorisé. Seuls les administrateurs peuvent supprimer des catégories.'
            ], 403);
        }

        // Recherche de la catégorie à supprimer
        $categorie = Categorie::findOrFail($id);

        // Suppression de la catégorie
        $categorie->delete();

        return response()->json([
            'message' => 'Catégorie supprimée avec succès.',
        ], 200);
    }
    /**
     * Récupérer toutes les catégories avec le nombre de produits
     * Accessible à tous les utilisateurs authentifiés (ou public selon votre choix)
     */
    public function categoriesAvecNombreProduits()
    {
        try {
            Log::info('Récupération des catégories avec comptage des produits');

            // Récupérer toutes les catégories avec le nombre de produits
            $categories = Categorie::withCount('produits')
                ->get()
                ->map(function ($categorie) {
                    return [
                        'id' => $categorie->id,
                        'nom' => $categorie->nom,
                        'description' => $categorie->description,
                        'nombre_produits' => $categorie->produits_count,
                        'date_creation' => $categorie->date_creation,
                    ];
                });

            Log::info('Catégories récupérées avec succès', [
                'nombre_categories' => $categories->count()
            ]);

            return response()->json([
                'message' => 'Liste des catégories avec nombre de produits récupérée avec succès.',
                'data' => $categories
            ], 200);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des catégories avec comptage', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'error' => 'Une erreur est survenue lors de la récupération des catégories.',
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
