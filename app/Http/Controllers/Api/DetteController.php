<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDetteRequest;
use App\Http\Requests\StorePaiementRequest;
use App\Models\Dette;
use App\Models\Client;
use App\Models\Article;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;

class DetteController extends Controller
{
    #[OA\Post(
        path: "/api/v1/dettes",
        summary: "Enregistrer une nouvelle dette",
        description: "Enregistre une dette pour un client, les articles vendus, diminue les stocks et permet un paiement initial facultatif.",
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["montant", "clientId", "articles"],
                properties: [
                    new OA\Property(
                        property: "montant",
                        type: "number",
                        example: 350000
                    ),
                    new OA\Property(
                        property: "clientId",
                        type: "integer",
                        example: 1
                    ),
                    new OA\Property(
                        property: "articles",
                        type: "array",
                        items: new OA\Items(
                            type: "object",
                            required: ["articleId", "qteVente", "prixVente"],
                            properties: [
                                new OA\Property(property: "articleId", type: "integer", example: 1),
                                new OA\Property(property: "qteVente", type: "integer", example: 1),
                                new OA\Property(property: "prixVente", type: "number", example: 350000)
                            ]
                        )
                    ),
                    new OA\Property(
                        property: "paiement",
                        type: "object",
                        description: "Paiement initial facultatif.",
                        properties: [
                            new OA\Property(property: "montant", type: "number", example: 50000)
                        ]
                    )
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: "Dette enregistrée avec succès."),
            new OA\Response(response: 411, description: "Client introuvable, stock insuffisant ou données invalides."),
            new OA\Response(response: 401, description: "Non authentifié.")
        ]
    )]
    public function store(StoreDetteRequest $request)
    {
        // Récupérer les données validées
        $data = $request->validated();

        // Vérifier que le client existe
        $client = Client::find($data['clientId']);

        if (!$client) {
            return response()->json([
                'status' => 411,
                'data' => null,
                'message' => 'Client introuvable.',
            ], 411);
        }

        try {
            // Enregistrer toutes les opérations dans une transaction
            $dette = DB::transaction(function () use ($data, $client) {

                // Créer la dette
                $dette = Dette::create([
                    'client_id' => $client->id,
                    'montant' => $data['montant'],
                ]);

                // Enregistrer les articles vendus
                foreach ($data['articles'] as $item) {

                    // Verrouiller l'article pendant la transaction
                    $article = Article::whereKey($item['articleId'])
                        ->lockForUpdate()
                        ->first();

                    if (!$article) {
                        throw ValidationException::withMessages([
                            'articles' => ['Un article est introuvable.'],
                        ]);
                    }

                    // Vérifier le stock disponible
                    if ($article->qteStock < $item['qteVente']) {
                        throw ValidationException::withMessages([
                            'articles' => [
                                "Stock insuffisant pour l'article : {$article->libelle}. Stock disponible : {$article->qteStock}.",
                            ],
                        ]);
                    }

                    // Créer le détail de la dette
                    $dette->detailDettes()->create([
                        'article_id' => $article->id,
                        'qte_vente' => $item['qteVente'],
                        'prix_vente' => $item['prixVente'],
                    ]);

                    // Diminuer le stock
                    $article->decrement('qteStock', $item['qteVente']);
                }

                // Enregistrer le paiement initial s'il est fourni
                if (isset($data['paiement'])) {
                    $dette->paiements()->create([
                        'montant' => $data['paiement']['montant'],
                    ]);
                }

                return $dette;
            });

            // Récupérer les informations complètes de la dette
            $dette->load([
                'client',
                'detailDettes.article',
                'paiements',
            ]);

            return response()->json([
                'status' => 201,
                'data' => [
                    'dette' => $dette,
                    'client' => $dette->client,
                    'articles' => $dette->detailDettes,
                    'paiements' => $dette->paiements,
                ],
                'message' => 'Dette enregistrée avec succès.',
            ], 201);

        } catch (ValidationException $e) {
            return response()->json([
                'status' => 411,
                'data' => null,
                'message' => 'Impossible d’enregistrer la dette.',
                'errors' => $e->errors(),
            ], 411);
        }
    }

    #[OA\Get(
        path: "/api/v1/dettes/{id}",
        summary: "Consulter une dette",
        description: "Récupère les informations d'une dette et de son client.",
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "integer"),
                example: 1
            )
        ],
        responses: [
            new OA\Response(response: 200, description: "Dette trouvée."),
            new OA\Response(response: 404, description: "Dette introuvable."),
            new OA\Response(response: 401, description: "Non authentifié.")
        ]
    )]
    public function show($id)
    {
        $dette = Dette::with('client')->find($id);

        if (!$dette) {
            return response()->json([
                'status' => 404,
                'data' => null,
                'message' => 'Dette introuvable.',
            ], 404);
        }

        return response()->json([
            'status' => 200,
            'data' => [
                'dette' => $dette,
                'client' => $dette->client,
            ],
            'message' => 'Dette trouvée.',
        ], 200);
    }

    #[OA\Get(
        path: "/api/v1/dettes/{id}/articles",
        summary: "Afficher les articles d'une dette",
        description: "Récupère les détails des articles associés à une dette.",
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "integer"),
                example: 1
            )
        ],
        responses: [
            new OA\Response(response: 200, description: "Articles trouvés."),
            new OA\Response(response: 404, description: "Dette introuvable."),
            new OA\Response(response: 401, description: "Non authentifié.")
        ]
    )]
    public function articles($id)
    {
        $dette = Dette::with('detailDettes.article')->find($id);

        if (!$dette) {
            return response()->json([
                'status' => 404,
                'data' => null,
                'message' => 'Dette introuvable.',
            ], 404);
        }

        return response()->json([
            'status' => 200,
            'data' => [
                'dette' => $dette,
                'articles' => $dette->detailDettes,
            ],
            'message' => 'Articles trouvés.',
        ], 200);
    }

    #[OA\Get(
        path: "/api/v1/dettes/{id}/paiements",
        summary: "Afficher les paiements d'une dette",
        description: "Récupère tous les paiements déjà effectués pour une dette.",
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "integer"),
                example: 1
            )
        ],
        responses: [
            new OA\Response(response: 200, description: "Paiements trouvés."),
            new OA\Response(response: 404, description: "Dette introuvable."),
            new OA\Response(response: 401, description: "Non authentifié.")
        ]
    )]
    public function paiements($id)
    {
        $dette = Dette::with('paiements')->find($id);

        if (!$dette) {
            return response()->json([
                'status' => 404,
                'data' => null,
                'message' => 'Dette introuvable.',
            ], 404);
        }

        return response()->json([
            'status' => 200,
            'data' => [
                'dette' => $dette,
                'paiements' => $dette->paiements,
            ],
            'message' => 'Paiements trouvés.',
        ], 200);
    }

    #[OA\Post(
        path: "/api/v1/dettes/{id}/paiements",
        summary: "Ajouter un paiement à une dette",
        description: "Enregistre un paiement si son montant ne dépasse pas le montant restant à payer.",
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "integer"),
                example: 1
            )
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["montant"],
                properties: [
                    new OA\Property(
                        property: "montant",
                        type: "number",
                        example: 50000
                    )
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Paiement ajouté. Le montant payé et le montant restant sont retournés."),
            new OA\Response(response: 411, description: "Dette introuvable."),
            new OA\Response(response: 422, description: "Montant du paiement invalide ou supérieur au montant restant."),
            new OA\Response(response: 401, description: "Non authentifié.")
        ]
    )]
    public function ajouterPaiement(StorePaiementRequest $request, $id)
    {
        $dette = Dette::find($id);

        if (!$dette) {
            return response()->json([
                'status' => 411,
                'data' => null,
                'message' => 'Objet non trouve.',
            ], 411);
        }

        try {

            $paiements = DB::transaction(function () use ($request, $dette) {

                // Verrouiller la dette pour éviter les paiements simultanés
                $dette = Dette::whereKey($dette->id)
                    ->lockForUpdate()
                    ->first();

                // Calculer le montant déjà payé
                $dejaPaye = $dette->paiements()->sum('montant');

                // Calculer le montant restant
                $montantRestant = $dette->montant - $dejaPaye;

                // Vérifier le montant demandé
                if ($request->montant > $montantRestant) {
                    throw ValidationException::withMessages([
                        'montant' => ['Le montant dépasse le montant restant.'],
                    ]);
                }

                // Enregistrer le paiement
                $dette->paiements()->create([
                    'montant' => $request->montant,
                ]);

                // Récupérer tous les paiements
                return $dette->paiements()->get();
            });

            // Recharger la dette
            $dette->refresh();

            // Calculer les nouveaux montants
            $montantPaye = $dette->paiements()->sum('montant');
            $montantRestant = $dette->montant - $montantPaye;

            return response()->json([
                'status' => 200,
                'data' => [
                    'dette' => $dette,
                    'paiements' => $paiements,
                    'montant_paye' => $montantPaye,
                    'montant_restant' => $montantRestant,
                ],
                'message' => 'Paiement ajoute.',
            ], 200);

        } catch (ValidationException $e) {

            return response()->json([
                'status' => 422,
                'data' => null,
                'message' => 'Montant du paiement invalide.',
                'errors' => $e->errors(),
            ], 422);
        }
    }
}
