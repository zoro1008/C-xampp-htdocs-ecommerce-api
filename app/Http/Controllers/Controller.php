<?php

namespace App\Http\Controllers;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    title: 'API E-commerce Segura con Swagger Completo',
    description: 'API REST para la gestión de clientes, catálogo de productos y compras con pago mediante Stripe.'
)]
#[OA\Server(url: '/api', description: 'API server')]
#[OA\SecurityScheme(
    securityScheme: 'sanctum',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'Token',
    description: 'Token de acceso personal de Laravel Sanctum. Enviar como: Authorization: Bearer {token}'
)]
#[OA\Tag(name: 'Auth', description: 'Registro, inicio de sesión y sesión del usuario autenticado')]
#[OA\Tag(name: 'Products', description: 'Catálogo público y administración de productos')]
#[OA\Tag(name: 'Orders', description: 'Creación de órdenes de compra y pago con Stripe')]
abstract class Controller
{
    //
}
