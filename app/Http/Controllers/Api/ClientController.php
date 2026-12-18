<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\StoreClientRequest;
use App\Http\Requests\StoreClientWithUserRequest;
use OpenApi\Attributes as OA;

class ClientController extends Controller
{
    #[OA\Post(
        path: "/api/v1/clients",
        summary: "Créer un client",
        description: "Crée un client seul ou avec un compte utilisateur. Si user est fourni, prenom devient obligatoire.",
        tags: ["Clients"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["surname", "telephone"],
                properties: [
                    new OA\Property(property: "surname", type: "string", example: "Diallo"),
                    new OA\Property(property: "prenom", type: "string", example: "Moussa"),
                    new OA\Property(property: "adresse", type: "string", nullable: true, example: "Dakar"),
                    new OA\Property(property: "telephone", type: "string", example: "771234567"),
                    new OA\Property(
                        property: "user",
                        type: "object",
                        nullable: true,
                        properties: [
                            new OA\Property(property: "login", type: "string", example: "moussa.diallo"),
                            new OA\Property(property: "password", type: "string", example: "Secret123!")
                        ],
                        required: ["login", "password"]
                    )
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: "Client créé avec succès"),
            new OA\Response(response: 401, description: "Non authentifié"),
            new OA\Response(response: 403, description: "Accès interdit"),
            new OA\Response(response: 411, description: "Erreur de validation")
        ]
    )]
    public function store(Request $request)
    {
        // Vérifier si les informations du compte utilisateur sont présentes
        if ($request->has('user')) {
            $formRequest = app(StoreClientWithUserRequest::class);
        } else {
            $formRequest = app(StoreClientRequest::class);
        }

        // Valider les données
        $validator = \Illuminate\Support\Facades\Validator::make(
            $request->all(),
            $formRequest->rules(),
            $formRequest->messages()
        );

        if ($validator->fails()) {
            return response()->json([
                'status' => 411,
                'data' => $validator->errors(),
                'message' => 'Erreur de validation',
            ], 411);
        }

        $validated = $validator->validated();

        // Enregistrer le client et éventuellement son compte
        $resultat = DB::transaction(function () use ($validated) {

            $user = null;

            if (isset($validated['user'])) {
                $user = User::create([
                    'nom' => $validated['surname'],
                    'prenom' => $validated['prenom'],
                    'login' => $validated['user']['login'],
                    'password' => $validated['user']['password'],
                    'role' => 'Client',
                    'active' => true,
                ]);
            }

            $client = Client::create([
                'surname' => $validated['surname'],
                'adresse' => $validated['adresse'] ?? null,
                'telephone' => $validated['telephone'],
                'user_id' => $user?->id,
            ]);

            return [
                'client' => $client,
                'user' => $user,
            ];
        });

        return response()->json([
            'status' => 201,
            'data' => $resultat,
            'message' => 'Client enregistre avec succes',
        ], 201);
    }

    #[OA\Get(
        path: "/api/v1/clients",
        summary: "Lister les clients",
        description: "Retourne les clients avec leurs comptes utilisateurs et des filtres facultatifs.",
        tags: ["Clients"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "comptes",
                in: "query",
                required: false,
                schema: new OA\Schema(type: "string", enum: ["oui", "non"]),
                description: "Filtrer selon la présence d'un compte"
            ),
            new OA\Parameter(
                name: "active",
                in: "query",
                required: false,
                schema: new OA\Schema(type: "string", enum: ["oui", "non"]),
                description: "Filtrer selon l'état du compte"
            )
        ],
        responses: [
            new OA\Response(response: 200, description: "Liste des clients récupérée"),
            new OA\Response(response: 401, description: "Non authentifié"),
            new OA\Response(response: 403, description: "Accès interdit")
        ]
    )]
    public function index(Request $request)
    {
        $query = Client::with('user');

        // Filtrer selon la présence d'un compte
        if ($request->comptes === 'oui') {
            $query->whereHas('user');
        }

        if ($request->comptes === 'non') {
            $query->whereDoesntHave('user');
        }

        // Filtrer selon l'état du compte
        if ($request->active === 'oui') {
            $query->whereHas('user', function ($q) {
                $q->where('active', true);
            });
        }

        if ($request->active === 'non') {
            $query->whereHas('user', function ($q) {
                $q->where('active', false);
            });
        }

        $clients = $query->get();

        if ($clients->isEmpty()) {
            return response()->json([
                'status' => 200,
                'data' => null,
                'message' => 'Pas clients',
            ], 200);
        }

        return response()->json([
            'status' => 200,
            'data' => $clients,
            'message' => 'Liste des clients',
        ], 200);
    }

    #[OA\Post(
        path: "/api/v1/clients/telephone",
        summary: "Rechercher un client par téléphone",
        tags: ["Clients"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["telephone"],
                properties: [
                    new OA\Property(property: "telephone", type: "string", example: "771234567")
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Client trouvé"),
            new OA\Response(response: 404, description: "Client introuvable"),
            new OA\Response(response: 422, description: "Numéro de téléphone invalide"),
            new OA\Response(response: 401, description: "Non authentifié")
        ]
    )]
    public function findByTelephone(Request $request)
    {
        $request->validate([
            'telephone' => [
                'required',
                'string',
                'regex:/^(70|75|76|77|78|79)[0-9]{7}$/',
            ],
        ]);

        $client = Client::with('user')
            ->where('telephone', $request->telephone)
            ->first();

        if (!$client) {
            return response()->json([
                'status' => 404,
                'data' => null,
                'message' => 'Client introuvable',
            ], 404);
        }

        return response()->json([
            'status' => 200,
            'data' => $client,
            'message' => 'Client trouve avec succes',
        ], 200);
    }

    #[OA\Get(
        path: "/api/v1/clients/{id}",
        summary: "Consulter un client",
        tags: ["Clients"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "integer")
            )
        ],
        responses: [
            new OA\Response(response: 200, description: "Client trouvé"),
            new OA\Response(response: 404, description: "Client introuvable"),
            new OA\Response(response: 401, description: "Non authentifié")
        ]
    )]
    public function show($id)
    {
        $client = Client::find($id);

        if (!$client) {
            return response()->json([
                'status' => 404,
                'data' => null,
                'message' => 'Client introuvable',
            ], 404);
        }

        return response()->json([
            'status' => 200,
            'data' => $client,
            'message' => 'client trouve',
        ], 200);
    }

    #[OA\Post(
        path: "/api/v1/clients/{id}/dettes",
        summary: "Consulter les dettes d'un client",
        tags: ["Clients"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "integer")
            )
        ],
        responses: [
            new OA\Response(response: 200, description: "Dettes du client récupérées"),
            new OA\Response(response: 404, description: "Client introuvable"),
            new OA\Response(response: 401, description: "Non authentifié")
        ]
    )]
    public function dettes($id)
    {
        $client = Client::with('dettes')->find($id);

        if (!$client) {
            return response()->json([
                'status' => 404,
                'data' => null,
                'message' => 'Client introuvable',
            ], 404);
        }

        return response()->json([
            'status' => 200,
            'data' => [
                'client' => [
                    'id' => $client->id,
                    'surname' => $client->surname,
                    'adresse' => $client->adresse,
                    'telephone' => $client->telephone,
                ],
                'dettes' => $client->dettes->isEmpty()
                    ? null
                    : $client->dettes,
            ],
            'message' => 'client trouve',
        ], 200);
    }

    #[OA\Post(
        path: "/api/v1/clients/{id}/user",
        summary: "Consulter le compte utilisateur d'un client",
        tags: ["Clients"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "integer")
            )
        ],
        responses: [
            new OA\Response(response: 200, description: "Client et compte utilisateur récupérés"),
            new OA\Response(response: 411, description: "Client introuvable"),
            new OA\Response(response: 401, description: "Non authentifié")
        ]
    )]
    public function user($id)
    {
        $client = Client::with('user')->find($id);

        if (!$client) {
            return response()->json([
                'status' => 411,
                'data' => null,
                'message' => 'Client introuvable',
            ], 411);
        }

        if (!$client->user) {
            return response()->json([
                'status' => 200,
                'data' => [
                    'client' => $client,
                    'user' => null,
                ],
                'message' => 'Ce client ne possède pas de compte utilisateur',
            ], 200);
        }

        return response()->json([
            'status' => 200,
            'data' => [
                'client' => $client,
                'user' => $client->user,
            ],
            'message' => 'Client et utilisateur trouvés',
        ], 200);
    }
}
