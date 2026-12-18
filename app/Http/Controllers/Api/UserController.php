<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\IndexUsersRequest;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use OpenApi\Attributes as OA;

class UserController extends Controller
{
    #[OA\Post(
        path: "/api/v1/users",
        summary: "Créer un utilisateur",
        description: "Enregistre un nouvel utilisateur.",
        tags: ["Utilisateurs"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["nom", "prenom", "login", "password", "role", "active"],
                properties: [
                    new OA\Property(property: "nom", type: "string", example: "Diallo"),
                    new OA\Property(property: "prenom", type: "string", example: "Moussa"),
                    new OA\Property(property: "login", type: "string", example: "moussa.diallo"),
                    new OA\Property(property: "password", type: "string", example: "Secret123"),
                    new OA\Property(property: "role", type: "string", enum: ["Admin", "Boutiquier", "Client"], example: "Boutiquier"),
                    new OA\Property(property: "active", type: "boolean", example: true)
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: "Utilisateur créé avec succès"),
            new OA\Response(response: 401, description: "Non authentifié"),
            new OA\Response(response: 403, description: "Accès interdit"),
            new OA\Response(response: 422, description: "Erreur de validation")
        ]
    )]
    public function store(StoreUserRequest $request)
    {
        $validated = $request->validated();

        $user = User::create([
            'nom' => $validated['nom'],
            'prenom' => $validated['prenom'],
            'login' => $validated['login'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'active' => $validated['active'],
        ]);

        return response()->json([
            'status' => 201,
            'data' => $user,
            'message' => 'Utilisateur créé avec succès'
        ], 201);
    }

    #[OA\Get(
        path: "/api/v1/users",
        summary: "Lister les utilisateurs",
        description: "Retourne les utilisateurs avec filtres facultatifs et pagination de 15 éléments.",
        tags: ["Utilisateurs"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "role",
                in: "query",
                required: false,
                schema: new OA\Schema(
                    type: "string",
                    enum: ["Admin", "Boutiquier", "Client"]
                ),
                description: "Filtrer selon le rôle"
            ),
            new OA\Parameter(
                name: "active",
                in: "query",
                required: false,
                schema: new OA\Schema(
                    type: "string",
                    enum: ["oui", "non"]
                ),
                description: "Filtrer selon le statut du compte"
            ),
            new OA\Parameter(
                name: "page",
                in: "query",
                required: false,
                schema: new OA\Schema(type: "integer", example: 1),
                description: "Numéro de page"
            )
        ],
        responses: [
            new OA\Response(response: 200, description: "Liste des utilisateurs récupérée avec succès"),
            new OA\Response(response: 401, description: "Non authentifié"),
            new OA\Response(response: 403, description: "Accès interdit"),
            new OA\Response(response: 422, description: "Erreur de validation")
        ]
    )]
    public function index(IndexUsersRequest $request)
    {
        $filters = $request->validated();

        $query = User::query();

        // FILTRE PAR ROLE
        if (isset($filters['role'])) {
            $query->where('role', $filters['role']);
        }

        // FILTRE PAR STATUT
        if (isset($filters['active'])) {
            $active = $filters['active'] === 'oui';
            $query->where('active', $active);
        }

        $users = $query->latest()->paginate(15);

        return response()->json([
            'status' => 200,
            'data' => $users,
            'message' => 'Liste des utilisateurs récupérée avec succès'
        ], 200);
    }
}
