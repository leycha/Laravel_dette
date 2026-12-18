<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use OpenApi\Attributes as OA;

class AuthController extends Controller
{
    #[OA\Post(
        path: "/api/v1/login",
        summary: "Connexion d'un utilisateur",
        description: "Authentifie un utilisateur et retourne un token Passport.",
        tags: ["Authentification"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["login", "password"],
                properties: [
                    new OA\Property(
                        property: "login",
                        type: "string",
                        example: "boutiquier"
                    ),
                    new OA\Property(
                        property: "password",
                        type: "string",
                        example: "MotDePasse123!"
                    )
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Connexion réussie"
            ),
            new OA\Response(
                response: 401,
                description: "Login ou mot de passe incorrect"
            ),
            new OA\Response(
                response: 403,
                description: "Compte désactivé"
            ),
            new OA\Response(
                response: 422,
                description: "Erreur de validation"
            )
        ]
    )]
    public function login(Request $request)
    {
        $request->validate([
            'login' => 'required|string',
            'password' => 'required|string',
        ]);

        $user = User::where('login', $request->login)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'status' => 401,
                'data' => null,
                'message' => 'Login ou mot de passe incorrect',
            ], 401);
        }

        if (!$user->active) {
            return response()->json([
                'status' => 403,
                'data' => null,
                'message' => 'Ce compte est désactivé',
            ], 403);
        }

        $token = $user->createToken('api-token')->accessToken;

        return response()->json([
            'status' => 200,
            'data' => [
                'user' => $user,
                'token' => $token,
                'token_type' => 'Bearer',
            ],
            'message' => 'Connexion réussie',
        ], 200);
    }
}
