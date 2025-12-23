<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategorieController;
use App\Http\Controllers\ProduitController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware('auth:sanctum')->prefix('categorie')->group(function () {
    Route::get('/', [CategorieController::class, 'index']);
    Route::post('/', [CategorieController::class, 'store']);
    Route::get('/{id}', [CategorieController::class, 'show']);
    Route::put('/{id}', [CategorieController::class, 'update']);
    Route::delete('/{id}', [CategorieController::class, 'destroy']);
});
Route::get('/produits', [ProduitController::class, 'index']);
Route::get('/produits/search', [ProduitController::class, 'search']);
Route::get('/categories/stats', [CategorieController::class, 'categoriesAvecNombreProduits']);
Route::get('produit/{id}', [ProduitController::class, 'show']);

Route::middleware('auth:sanctum')->prefix('produit')->group(function () {
    Route::post('/', [ProduitController::class, 'store']);
  
    Route::post('/{id}', [ProduitController::class, 'update']);
    Route::delete('/{id}', [ProduitController::class, 'destroy']);
});

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
