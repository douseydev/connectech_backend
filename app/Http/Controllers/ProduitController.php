<?php

namespace App\Http\Controllers;

use App\Models\Produit;
use App\Http\Requests\StoreProduitRequest;
use App\Http\Requests\UpdateProduitRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Cloudinary\Cloudinary;
use Cloudinary\Api\Upload\UploadApi;

class ProduitController extends Controller
{
    /**
     * Récupérer tous les produits
     * Accessible à tous les utilisateurs authentifiés
     */
    public function index()
    {
        try {
            Log::info('Début de la récupération des produits');

            $produits = Produit::with(['categorie'])->get();

            Log::info('Produits récupérés avec succès', [
                'nombre_produits' => $produits->count()
            ]);

            return response()->json([
                'message' => 'Liste des produits récupérée avec succès.',
                'data' => $produits
            ], 200);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des produits', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'error' => 'Une erreur est survenue lors de la récupération des produits.',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Créer un nouveau produit
     * Accessible uniquement aux administrateurs
     */
    public function store(StoreProduitRequest $request)
    {
        try {
            Log::info('Tentative de création d\'un produit', [
                'data' => $request->except('image')
            ]);

            // Vérification du rôle administrateur
            $user = auth()->user();

            Log::info('Utilisateur authentifié', [
                'user_id' => $user?->id,
                'user_role' => $user?->role
            ]);

            if (!$user || $user->role !== 'admin') {
                Log::warning('Tentative de création de produit par un non-admin', [
                    'user_id' => $user?->id,
                    'user_role' => $user?->role
                ]);

                return response()->json([
                    'error' => 'Accès non autorisé. Seuls les administrateurs peuvent créer des produits.'
                ], 403);
            }

            // Les données sont déjà validées par StoreProduitRequest
            $validated = $request->validated();

            // Gestion de l'upload de l'image sur Cloudinary
            $imageUrl = null;
            $imagePublicId = null;

            if ($request->hasFile('image')) {
                Log::info('Upload d\'une image détecté');

                try {
                    // Vérifier la configuration Cloudinary
                    $cloudName = config('cloudinary.cloud_name');
                    $apiKey = config('cloudinary.api_key');
                    $apiSecret = config('cloudinary.api_secret');

                    Log::info('Configuration Cloudinary', [
                        'cloud_name' => $cloudName ? 'Défini' : 'Non défini',
                        'api_key' => $apiKey ? 'Défini' : 'Non défini',
                        'api_secret' => $apiSecret ? 'Défini' : 'Non défini'
                    ]);

                    if (!$cloudName || !$apiKey || !$apiSecret) {
                        return response()->json([
                            'error' => 'Configuration Cloudinary incomplète',
                            'message' => 'Vérifiez les variables CLOUDINARY_CLOUD_NAME, CLOUDINARY_API_KEY et CLOUDINARY_API_SECRET dans votre fichier .env'
                        ], 500);
                    }

                    $image = $request->file('image');
                    
                    Log::info('Informations sur le fichier', [
                        'original_name' => $image->getClientOriginalName(),
                        'mime_type' => $image->getMimeType(),
                        'size' => $image->getSize()
                    ]);

                    // Upload vers Cloudinary avec l'API native
                    $cloudinary = new Cloudinary([
                        'cloud' => [
                            'cloud_name' => $cloudName,
                            'api_key' => $apiKey,
                            'api_secret' => $apiSecret
                        ]
                    ]);

                    $result = $cloudinary->uploadApi()->upload($image->getRealPath(), [
                        'folder' => 'produits',
                        'resource_type' => 'image'
                    ]);

                    $imageUrl = $result['secure_url'];
                    $imagePublicId = $result['public_id'];

                    Log::info('Image uploadée avec succès sur Cloudinary', [
                        'image_url' => $imageUrl,
                        'public_id' => $imagePublicId
                    ]);
                } catch (\Exception $e) {
                    Log::error('Erreur lors de l\'upload sur Cloudinary', [
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString()
                    ]);

                    return response()->json([
                        'error' => 'Erreur lors de l\'upload de l\'image.',
                        'message' => $e->getMessage(),
                        'details' => 'Vérifiez que vos identifiants Cloudinary sont corrects'
                    ], 500);
                }
            }

            Log::info('Données validées', [
                'validated_data' => $validated
            ]);

            // Création du nouveau produit
            $produit = Produit::create([
                'nom' => $validated['nom'],
                'description' => $validated['description'],
                'prix' => $validated['prix'],
                'stock' => $validated['stock'],
                'disponible' => $validated['disponible'],
                'image' => $imageUrl,
                'image_public_id' => $imagePublicId,
                'date_ajout' => now(),
                'categorie_id' => $validated['categorie_id'],
                'user_id' => $user->id,
            ]);

            Log::info('Produit créé avec succès', [
                'produit_id' => $produit->id
            ]);

            // Charger les relations pour la réponse
            $produit->load(['categorie', 'user']);

            return response()->json([
                'message' => 'Produit créé avec succès.',
                'data' => $produit,
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error('Erreur de validation lors de la création du produit', [
                'errors' => $e->errors()
            ]);

            return response()->json([
                'error' => 'Erreur de validation.',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la création du produit', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'error' => 'Une erreur est survenue lors de la création du produit.',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Afficher un produit spécifique
     * Accessible à tous les utilisateurs authentifiés
     */
    public function show($id)
    {
        try {
            Log::info('Tentative de récupération d\'un produit', [
                'produit_id' => $id
            ]);

            // Recherche du produit par ID avec ses relations
            $produit = Produit::with(['categorie', 'user'])->findOrFail($id);

            Log::info('Produit récupéré avec succès', [
                'produit_id' => $produit->id,
                'produit_nom' => $produit->nom
            ]);

            return response()->json([
                'message' => 'Produit récupéré avec succès.',
                'data' => $produit
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            Log::warning('Produit non trouvé', [
                'produit_id' => $id
            ]);

            return response()->json([
                'error' => 'Produit non trouvé.',
                'message' => "Le produit avec l'ID {$id} n'existe pas."
            ], 404);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération du produit', [
                'produit_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'error' => 'Une erreur est survenue lors de la récupération du produit.',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Mettre à jour un produit
     * Accessible uniquement aux administrateurs
     */
    public function update(UpdateProduitRequest $request, $id)
    {
        try {
            Log::info('=== DÉBUT MISE À JOUR PRODUIT ===', [
                'produit_id' => $id,
                'tous_les_champs_reçus' => $request->except('image')
            ]);

            // Vérification du rôle administrateur
            $user = auth()->user();

            if (!$user || $user->role !== 'admin') {
                Log::warning('Accès refusé - Non admin');
                return response()->json([
                    'error' => 'Accès non autorisé. Seuls les administrateurs peuvent modifier des produits.'
                ], 403);
            }

            // Recherche du produit à mettre à jour
            $produit = Produit::findOrFail($id);

            Log::info('Produit AVANT modification', [
                'produit' => $produit->toArray()
            ]);

            // Les données validées
            $validated = $request->validated();

            Log::info('Données validées', [
                'validated' => $validated
            ]);

            // Gestion de l'upload de la nouvelle image sur Cloudinary
            if ($request->hasFile('image')) {
                Log::info('Image détectée pour upload');

                try {
                    // Vérifier la configuration Cloudinary
                    if (!config('cloudinary.cloud_name') || !config('cloudinary.api_key') || !config('cloudinary.api_secret')) {
                        return response()->json([
                            'error' => 'Configuration Cloudinary incomplète',
                            'message' => 'Vérifiez votre fichier .env'
                        ], 500);
                    }

                    // Supprimer l'ancienne image de Cloudinary si elle existe
                    if ($produit->image_public_id) {
                        try {
                            $cloudinary = new Cloudinary([
                                'cloud' => [
                                    'cloud_name' => config('cloudinary.cloud_name'),
                                    'api_key' => config('cloudinary.api_key'),
                                    'api_secret' => config('cloudinary.api_secret')
                                ]
                            ]);
                            
                            $cloudinary->uploadApi()->destroy($produit->image_public_id);
                            
                            Log::info('Ancienne image supprimée de Cloudinary', [
                                'public_id' => $produit->image_public_id
                            ]);
                        } catch (\Exception $e) {
                            Log::warning('Erreur lors de la suppression de l\'ancienne image', [
                                'error' => $e->getMessage()
                            ]);
                        }
                    }

                    // Uploader la nouvelle image
                    $cloudinary = new Cloudinary([
                        'cloud' => [
                            'cloud_name' => config('cloudinary.cloud_name'),
                            'api_key' => config('cloudinary.api_key'),
                            'api_secret' => config('cloudinary.api_secret')
                        ]
                    ]);

                    $image = $request->file('image');
                    $result = $cloudinary->uploadApi()->upload($image->getRealPath(), [
                        'folder' => 'produits',
                        'resource_type' => 'image'
                    ]);

                    $validated['image'] = $result['secure_url'];
                    $validated['image_public_id'] = $result['public_id'];

                    Log::info('Nouvelle image uploadée sur Cloudinary', [
                        'image_url' => $validated['image'],
                        'public_id' => $validated['image_public_id']
                    ]);
                } catch (\Exception $e) {
                    Log::error('Erreur lors de l\'upload sur Cloudinary', [
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString()
                    ]);

                    return response()->json([
                        'error' => 'Erreur lors de l\'upload de l\'image.',
                        'message' => $e->getMessage()
                    ], 500);
                }
            }

            Log::info('Tentative de mise à jour avec', [
                'champs_à_mettre_à_jour' => $validated
            ]);

            // Mise à jour du produit
            foreach ($validated as $key => $value) {
                $produit->$key = $value;
            }

            // Sauvegarder les modifications
            $saved = $produit->save();

            Log::info('Résultat de la sauvegarde', [
                'saved' => $saved,
                'changes' => $produit->getChanges()
            ]);

            // Charger les relations
            $produit->load(['categorie', 'user']);

            Log::info('=== FIN MISE À JOUR PRODUIT (SUCCÈS) ===');

            return response()->json([
                'message' => 'Produit mis à jour avec succès.',
                'data' => $produit,
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            Log::warning('Produit non trouvé', ['produit_id' => $id]);

            return response()->json([
                'error' => 'Produit non trouvé.',
                'message' => "Le produit avec l'ID {$id} n'existe pas."
            ], 404);
        } catch (\Exception $e) {
            Log::error('=== ERREUR MISE À JOUR PRODUIT ===', [
                'produit_id' => $id,
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'error' => 'Une erreur est survenue lors de la mise à jour du produit.',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Supprimer un produit
     * Accessible uniquement aux administrateurs
     */
    public function destroy($id)
    {
        try {
            Log::info('Tentative de suppression d\'un produit', [
                'produit_id' => $id
            ]);

            // Vérification du rôle administrateur
            $user = auth()->user();

            Log::info('Utilisateur authentifié pour suppression', [
                'user_id' => $user?->id,
                'user_role' => $user?->role
            ]);

            if (!$user || $user->role !== 'admin') {
                Log::warning('Tentative de suppression de produit par un non-admin', [
                    'user_id' => $user?->id,
                    'user_role' => $user?->role,
                    'produit_id' => $id
                ]);

                return response()->json([
                    'error' => 'Accès non autorisé. Seuls les administrateurs peuvent supprimer des produits.'
                ], 403);
            }

            // Recherche du produit à supprimer
            $produit = Produit::findOrFail($id);

            $produitNom = $produit->nom;

            Log::info('Produit trouvé, début de la suppression', [
                'produit_id' => $produit->id,
                'produit_nom' => $produitNom
            ]);

            // Supprimer l'image de Cloudinary si elle existe
            if ($produit->image_public_id) {
                try {
                    $cloudinary = new Cloudinary([
                        'cloud' => [
                            'cloud_name' => config('cloudinary.cloud_name'),
                            'api_key' => config('cloudinary.api_key'),
                            'api_secret' => config('cloudinary.api_secret')
                        ]
                    ]);
                    
                    $cloudinary->uploadApi()->destroy($produit->image_public_id);
                    
                    Log::info('Image du produit supprimée de Cloudinary', [
                        'public_id' => $produit->image_public_id
                    ]);
                } catch (\Exception $e) {
                    Log::warning('Erreur lors de la suppression de l\'image sur Cloudinary', [
                        'error' => $e->getMessage()
                    ]);
                    // On continue quand même la suppression du produit
                }
            }

            // Suppression du produit
            $produit->delete();

            Log::info('Produit supprimé avec succès', [
                'produit_id' => $id,
                'produit_nom' => $produitNom
            ]);

            return response()->json([
                'message' => 'Produit supprimé avec succès.',
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            Log::warning('Produit non trouvé pour suppression', [
                'produit_id' => $id
            ]);

            return response()->json([
                'error' => 'Produit non trouvé.',
                'message' => "Le produit avec l'ID {$id} n'existe pas."
            ], 404);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la suppression du produit', [
                'produit_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'error' => 'Une erreur est survenue lors de la suppression du produit.',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Rechercher des produits
     * Accessible à tous les utilisateurs authentifiés
     */
    public function search(Request $request)
    {
        try {
            Log::info('Recherche de produits', [
                'params' => $request->all()
            ]);

            // Validation des paramètres de recherche
            $request->validate([
                'nom' => 'nullable|string|max:255',
                'prix_min' => 'nullable|numeric|min:0',
                'prix_max' => 'nullable|numeric|min:0',
                'prix_exact' => 'nullable|numeric|min:0',
                'disponible' => 'nullable|boolean',
                'categorie_id' => 'nullable|integer|exists:categories,id'
            ]);

            // Construire la requête
            $query = Produit::with(['categorie', 'user']);

            // Recherche par nom (insensible à la casse)
            if ($request->filled('nom')) {
                $query->where('nom', 'LIKE', '%' . $request->nom . '%');
                Log::info('Filtre par nom appliqué', ['nom' => $request->nom]);
            }

            // Recherche par prix exact
            if ($request->filled('prix_exact')) {
                $query->where('prix', $request->prix_exact);
                Log::info('Filtre par prix exact appliqué', ['prix_exact' => $request->prix_exact]);
            }

            // Recherche par plage de prix
            if ($request->filled('prix_min')) {
                $query->where('prix', '>=', $request->prix_min);
                Log::info('Filtre prix minimum appliqué', ['prix_min' => $request->prix_min]);
            }

            if ($request->filled('prix_max')) {
                $query->where('prix', '<=', $request->prix_max);
                Log::info('Filtre prix maximum appliqué', ['prix_max' => $request->prix_max]);
            }

            // Recherche par disponibilité
            if ($request->filled('disponible')) {
                $query->where('disponible', $request->boolean('disponible'));
                Log::info('Filtre par disponibilité appliqué', ['disponible' => $request->disponible]);
            }

            // Recherche par catégorie
            if ($request->filled('categorie_id')) {
                $query->where('categorie_id', $request->categorie_id);
                Log::info('Filtre par catégorie appliqué', ['categorie_id' => $request->categorie_id]);
            }

            // Trier par pertinence (optionnel)
            $sort_by = $request->input('sort_by', 'date_ajout');
            $sort_order = $request->input('sort_order', 'desc');
            
            if (in_array($sort_by, ['nom', 'prix', 'date_ajout', 'stock'])) {
                $query->orderBy($sort_by, $sort_order);
            }

            // Exécuter la requête
            $produits = $query->get();

            Log::info('Recherche de produits terminée', [
                'nombre_resultats' => $produits->count()
            ]);

            return response()->json([
                'message' => 'Recherche effectuée avec succès.',
                'count' => $produits->count(),
                'data' => $produits
            ], 200);

        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error('Erreur de validation lors de la recherche', [
                'errors' => $e->errors()
            ]);

            return response()->json([
                'error' => 'Erreur de validation.',
                'errors' => $e->errors()
            ], 422);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la recherche de produits', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'error' => 'Une erreur est survenue lors de la recherche.',
                'message' => $e->getMessage()
            ], 500);
        }
    }
}