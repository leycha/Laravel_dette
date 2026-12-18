<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreArticleRequest;
use App\Models\Article;
use OpenApi\Attributes as OA;

class ArticleController extends Controller
{
    #[OA\Post(
        path: "/api/v1/articles",
        summary: "Créer un article",
        description: "Enregistre un nouvel article.",
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["libelle", "prix", "qteStock"],
                properties: [
                    new OA\Property(property: "libelle", type: "string", example: "Ordinateur HP"),
                    new OA\Property(property: "prix", type: "number", example: 350000),
                    new OA\Property(property: "qteStock", type: "integer", example: 10)
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: "Article créé avec succès."),
            new OA\Response(response: 422, description: "Données invalides."),
            new OA\Response(response: 401, description: "Non authentifié.")
        ]
    )]
    public function store(StoreArticleRequest $request)
    {
        $article = Article::create($request->validated());

        return response()->json([
            'status' => 201,
            'data' => $article,
            'message' => 'Article enregistré avec succès.',
        ], 201);
    }

    #[OA\Get(
        path: "/api/v1/articles",
        summary: "Lister les articles",
        description: "Récupère tous les articles avec un filtre facultatif sur la disponibilité.",
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "disponible",
                in: "query",
                required: false,
                description: "Filtrer les articles disponibles ou indisponibles.",
                schema: new OA\Schema(type: "string", enum: ["oui", "non"]),
                example: "oui"
            )
        ],
        responses: [
            new OA\Response(response: 200, description: "Liste des articles récupérée."),
            new OA\Response(response: 411, description: "Valeur du filtre incorrecte."),
            new OA\Response(response: 401, description: "Non authentifié.")
        ]
    )]
    public function index()
    {
        $query = Article::query();

        if (request()->has('disponible')) {
            $disponible = request()->query('disponible');

            if ($disponible === 'oui') {
                $query->where('qteStock', '>', 0);
            } elseif ($disponible === 'non') {
                $query->where('qteStock', '=', 0);
            } else {
                return response()->json([
                    'status' => 411,
                    'data' => null,
                    'message' => 'La valeur du filtre disponible doit être oui ou non.',
                ], 411);
            }
        }

        $articles = $query->get();

        return response()->json([
            'status' => 200,
            'data' => $articles,
            'message' => 'Liste des articles récupérée avec succès.',
        ], 200);
    }

    #[OA\Get(
        path: "/api/v1/articles/{id}",
        summary: "Afficher un article",
        description: "Récupère un article à partir de son identifiant.",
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
            new OA\Response(response: 200, description: "Article récupéré."),
            new OA\Response(response: 411, description: "Article introuvable."),
            new OA\Response(response: 401, description: "Non authentifié.")
        ]
    )]
    public function show($id)
    {
        $article = Article::find($id);

        if (!$article) {
            return response()->json([
                'status' => 411,
                'data' => null,
                'message' => 'Article introuvable.',
            ], 411);
        }

        return response()->json([
            'status' => 200,
            'data' => $article,
            'message' => 'Article récupéré avec succès.',
        ], 200);
    }

    #[OA\Post(
        path: "/api/v1/articles/libelle",
        summary: "Rechercher un article par libellé",
        description: "Recherche un article en utilisant son libellé exact.",
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["libelle"],
                properties: [
                    new OA\Property(property: "libelle", type: "string", example: "Ordinateur HP")
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Article trouvé."),
            new OA\Response(response: 411, description: "Libellé absent ou article introuvable."),
            new OA\Response(response: 401, description: "Non authentifié.")
        ]
    )]
    public function findByLibelle()
    {
        $libelle = request()->input('libelle');

        if (!$libelle) {
            return response()->json([
                'status' => 411,
                'data' => null,
                'message' => 'Le libellé est obligatoire.',
            ], 411);
        }

        $article = Article::where('libelle', $libelle)->first();

        if (!$article) {
            return response()->json([
                'status' => 411,
                'data' => null,
                'message' => 'Aucun article trouvé avec ce libellé.',
            ], 411);
        }

        return response()->json([
            'status' => 200,
            'data' => $article,
            'message' => 'Article trouvé avec succès.',
        ], 200);
    }

    #[OA\Patch(
        path: "/api/v1/articles/{id}",
        summary: "Modifier le stock d'un article",
        description: "Met à jour la quantité en stock d'un article.",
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
                required: ["qteStock"],
                properties: [
                    new OA\Property(property: "qteStock", type: "number", example: 25)
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Stock mis à jour."),
            new OA\Response(response: 411, description: "Article introuvable ou quantité invalide."),
            new OA\Response(response: 401, description: "Non authentifié.")
        ]
    )]
    public function updateStock($id)
    {
        $article = Article::find($id);

        if (!$article) {
            return response()->json([
                'status' => 411,
                'data' => null,
                'message' => 'Objet non trouve',
            ], 411);
        }

        $qteStock = request()->input('qteStock');

        if (!is_numeric($qteStock) || $qteStock <= 0) {
            return response()->json([
                'status' => 411,
                'data' => null,
                'message' => 'La qteStock doit être numérique et positive.',
            ], 411);
        }

        $article->update([
            'qteStock' => $qteStock,
        ]);

        return response()->json([
            'status' => 200,
            'data' => $article,
            'message' => 'qte stock mis a jour',
        ], 200);
    }

    #[OA\Post(
        path: "/api/v1/articles/stock",
        summary: "Modifier plusieurs stocks",
        description: "Met à jour les quantités en stock de plusieurs articles en une seule requête.",
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                type: "array",
                items: new OA\Items(
                    type: "object",
                    required: ["id", "qteStock"],
                    properties: [
                        new OA\Property(property: "id", type: "integer", example: 1),
                        new OA\Property(property: "qteStock", type: "number", example: 25)
                    ]
                )
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Stocks traités. Les identifiants introuvables sont retournés dans error."),
            new OA\Response(response: 422, description: "Données invalides."),
            new OA\Response(response: 401, description: "Non authentifié.")
        ]
    )]
    public function updateMultipleStock(\App\Http\Requests\UpdateStockRequest $request)
    {
        $articles = $request->validated();

        $success = [];
        $error = [];

        foreach ($articles as $item) {
            $article = Article::find($item['id']);

            if (!$article) {
                $error[] = $item['id'];
                continue;
            }

            $article->update([
                'qteStock' => $item['qteStock'],
            ]);

            $success[] = $article;
        }

        return response()->json([
            'status' => 200,
            'data' => [
                'success' => $success,
                'error' => $error,
            ],
            'message' => 'Stocks des articles mis à jour.',
        ], 200);
    }
}
