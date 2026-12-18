<?php

namespace App\Swagger;

use OpenApi\Attributes as OA;

#[OA\Info(
    title: "Dette Laravel API",
    version: "1.0.0",
    description: "Documentation de l'API de gestion des clients, articles, dettes et paiements."
)]

#[OA\Server(
    url: "http://localhost:3000",
    description: "Serveur local"
)]

#[OA\SecurityScheme(
    securityScheme: "bearerAuth",
    type: "http",
    scheme: "bearer",
    bearerFormat: "Access Token"
)]

class OpenApiSpec
{
    // Configuration générale de la documentation.
}
