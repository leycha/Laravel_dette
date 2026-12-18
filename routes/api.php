
<?php

use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\RegisterController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ArticleController;
use App\Http\Controllers\Api\DetteController;


// Routes publiques
Route::prefix('v1')->group(function () {

    Route::post('/login', [AuthController::class, 'login']);

    // Routes accessibles aux utilisateurs connectés
    Route::middleware('auth:api')->group(function () {

        // Gestion des utilisateurs
        Route::post('/users', [UserController::class, 'store']);
        Route::get('/users', [UserController::class, 'index']);

        // Gestion réservée aux Boutiquiers
        Route::middleware('boutiquier')->group(function () {

            Route::post('/clients', [ClientController::class, 'store']);
            Route::get('/clients', [ClientController::class, 'index']);
            Route::post('/clients/telephone', [ClientController::class, 'findByTelephone']);
            Route::get('/clients/{id}', [ClientController::class, 'show']);
            Route::post('/clients/{id}/dettes', [ClientController::class, 'dettes']);
            Route::post('/clients/{id}/user', [ClientController::class, 'user']);

            // Register : créer un compte pour un client existant
            Route::post('/register', [RegisterController::class, 'register']);

            // Gestion des articles
            Route::post('/articles', [ArticleController::class, 'store']);
            Route::get('/articles', [ArticleController::class, 'index']);
            Route::post('/articles/libelle', [ArticleController::class, 'findByLibelle']);
            Route::get('/articles/{id}', [ArticleController::class, 'show']);
            Route::patch('/articles/{id}', [ArticleController::class, 'updateStock']);
            Route::post('/articles/stock', [ArticleController::class, 'updateMultipleStock']);

           
            // Gestion des dettes
            Route::post('/dettes', [DetteController::class, 'store']);
            Route::get('/dettes/{id}', [DetteController::class, 'show']);
            Route::get('/dettes/{id}/articles', [DetteController::class, 'articles']);
            Route::get('/dettes/{id}/paiements', [DetteController::class, 'paiements']);
            Route::post('/dettes/{id}/paiements', [DetteController::class, 'ajouterPaiement']);
        });
    });
});
