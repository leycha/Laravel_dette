<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\Client;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use OpenApi\Attributes as OA;

class RegisterController extends Controller
{
    #[OA\Post(
        path: "/api/v1/register",
        summary: "Créer un compte utilisateur pour un client",
        description: "Permet à un boutiquier de créer un compte utilisateur et de l'associer à un client existant.",
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: "multipart/form-data",
                schema: new OA\Schema(
                    type: "object",
                    required: ["clientId", "prenom", "login", "password"],
                    properties: [
                        new OA\Property(
                            property: "clientId",
                            type: "integer",
                            example: 1
                        ),
                        new OA\Property(
                            property: "prenom",
                            type: "string",
                            example: "Moussa"
                        ),
                        new OA\Property(
                            property: "login",
                            type: "string",
                            example: "moussa123"
                        ),
                        new OA\Property(
                            property: "password",
                            type: "string",
                            format: "password",
                            example: "Moussa@123"
                        ),
                        new OA\Property(
                            property: "photo",
                            type: "string",
                            format: "binary",
                            description: "Photo facultative au format JPG, JPEG, PNG ou WEBP."
                        )
                    ]
                )
            )
        ),
        responses: [
            new OA\Response(response: 201, description: "Compte utilisateur créé avec succès."),
            new OA\Response(response: 409, description: "Ce client possède déjà un compte utilisateur."),
            new OA\Response(response: 422, description: "Données invalides."),
            new OA\Response(response: 401, description: "Non authentifié.")
        ]
    )]
    public function register(RegisterRequest $request)
    {
        // 1. Récupérer les données validées
        $validated = $request->validated();

        // 2. Rechercher le client
        $client = Client::find($validated['clientId']);

        // 3. Vérifier si le client possède déjà un compte
        if ($client->user_id !== null) {
            return response()->json([
                'status' => 409,
                'data' => null,
                'message' => 'Ce client possède déjà un compte utilisateur.',
            ], 409);
        }

        // 4. Enregistrer la photo uniquement si elle est fournie
        $photoPath = null;

        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('photos', 'public');
        }

        // 5. Créer le compte et associer le client
        $resultat = DB::transaction(function () use ($validated, $client, $photoPath) {

            $user = User::create([
                'nom' => $client->surname,
                'prenom' => $validated['prenom'],
                'login' => $validated['login'],
                'password' => $validated['password'],
                'role' => 'Client',
                'active' => true,
                'photo' => $photoPath,
            ]);

            // Associer le compte au client existant
            $client->user()->associate($user);
            $client->save();

            return [
                'client' => $client->fresh(),
                'user' => $user,
            ];
        });

        // 6. Retourner le résultat
        return response()->json([
            'status' => 201,
            'data' => $resultat,
            'message' => 'Compte utilisateur créé avec succès pour ce client.',
        ], 201);
    }
}
