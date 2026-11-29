<?php

namespace App\Http\Controllers;

use OpenApi\Annotations as OA;

/**
 * @OA\Info(
 *     version="1.0.0",
 *     title="Documentación de API de Miguel Alexis Alvarez Flores",
 *     description="API de zonas y autenticación desarrollada por Miguel Alexis Alvarez Flores, carnet AF100121, para la Universidad Francisco Gavidia.",
 *
 *     @OA\Contact(name="Miguel Alexis Alvarez Flores — AF100121")
 * )
 *
 * @OA\Server(url="/", description="Servidor actual")
 *
 * @OA\SecurityScheme(
 *     securityScheme="bearerAuth", type="http", scheme="bearer",
 *     description="Token de Sanctum obtenido al registrarse o iniciar sesión."
 * )
 *
 * @OA\Tag(name="Zona", description="Consulta y creación de zonas de la base catalogos")
 * @OA\Tag(name="Autenticación", description="Registro, inicio y cierre de sesión y perfil")
 *
 * @OA\Schema(
 *     schema="ErrorValidacion", type="object", required={"message", "errors"},
 *
 *     @OA\Property(property="message", type="string", example="The given data was invalid."),
 *     @OA\Property(property="errors", type="object",
 *
 *         @OA\AdditionalProperties(type="array", @OA\Items(type="string")))
 * )
 *
 * @OA\Response(
 *     response="ValidacionFallida", description="Datos de entrada inválidos",
 *
 *     @OA\JsonContent(ref="#/components/schemas/ErrorValidacion")
 * )
 *
 * @OA\Response(
 *     response="NoAutenticado", description="Token ausente, inválido o revocado",
 *
 *     @OA\JsonContent(type="object", @OA\Property(property="message", type="string", example="Unauthenticated."))
 * )
 */
abstract class Controller {}
