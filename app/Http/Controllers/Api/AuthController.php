<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use OpenApi\Annotations as OA;

/**
 * @OA\Schema(
 *     schema="Usuario", type="object", required={"id", "name", "email"},
 *
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="name", type="string", example="Miguel Alexis Alvarez Flores"),
 *     @OA\Property(property="email", type="string", format="email", example="estudiante@example.com"),
 *     @OA\Property(property="email_verified_at", type="string", format="date-time", nullable=true),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="updated_at", type="string", format="date-time")
 * )
 *
 * @OA\Schema(
 *     schema="RespuestaAutenticacion", type="object", required={"message", "token", "user"},
 *
 *     @OA\Property(property="message", type="string"),
 *     @OA\Property(property="token", type="string", description="Token Bearer de Sanctum"),
 *     @OA\Property(property="user", ref="#/components/schemas/Usuario")
 * )
 */
class AuthController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/register", operationId="register", tags={"Autenticación"},
     *     summary="Registrar un usuario y obtener un token",
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"name", "email", "password"},
     *
     *         @OA\Property(property="name", type="string", maxLength=255, example="Miguel Alexis Alvarez Flores"),
     *         @OA\Property(property="email", type="string", format="email", maxLength=255, example="estudiante@example.com"),
     *         @OA\Property(property="password", type="string", format="password", minLength=6)
     *     )),
     *
     *     @OA\Response(response=200, description="Usuario registrado", @OA\JsonContent(ref="#/components/schemas/RespuestaAutenticacion")),
     *     @OA\Response(response=422, ref="#/components/responses/ValidacionFallida")
     * )
     */
    public function register(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'password' => 'required|string|min:6',
        ]);

        $user = User::create([
            'name' => $datos['name'],
            'email' => $datos['email'],
            'password' => Hash::make($datos['password']),
        ]);

        return response()->json([
            'message' => 'User Registered Successfully',
            'token' => $user->createToken('auth_token')->plainTextToken,
            'user' => $user,
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/login", operationId="login", tags={"Autenticación"},
     *     summary="Iniciar sesión y obtener un token",
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"email", "password"},
     *
     *         @OA\Property(property="email", type="string", format="email", maxLength=255, example="estudiante@example.com"),
     *         @OA\Property(property="password", type="string", format="password")
     *     )),
     *
     *     @OA\Response(response=200, description="Sesión iniciada", @OA\JsonContent(ref="#/components/schemas/RespuestaAutenticacion")),
     *     @OA\Response(response=401, description="Credenciales incorrectas", @OA\JsonContent(
     *         type="object", @OA\Property(property="message", type="string", example="Invalid Credentials")
     *     )),
     *     @OA\Response(response=422, ref="#/components/responses/ValidacionFallida")
     * )
     */
    public function login(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'email' => 'required|string|email|max:255',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $datos['email'])->first();

        if (! $user || ! Hash::check($datos['password'], $user->password)) {
            return response()->json(['message' => 'Invalid Credentials'], 401);
        }

        return response()->json([
            'message' => 'Login Successfully',
            'token' => $user->createToken('auth_token')->plainTextToken,
            'user' => $user,
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/profile", operationId="profile", tags={"Autenticación"},
     *     summary="Obtener el perfil del usuario autenticado", security={{"bearerAuth":{}}},
     *
     *     @OA\Response(response=200, description="Perfil del usuario", @OA\JsonContent(ref="#/components/schemas/Usuario")),
     *     @OA\Response(response=401, ref="#/components/responses/NoAutenticado")
     * )
     *
     * @OA\Get(
     *     path="/api/user", operationId="user", tags={"Autenticación"},
     *     summary="Obtener el usuario autenticado", security={{"bearerAuth":{}}},
     *
     *     @OA\Response(response=200, description="Usuario autenticado", @OA\JsonContent(ref="#/components/schemas/Usuario")),
     *     @OA\Response(response=401, ref="#/components/responses/NoAutenticado")
     * )
     */
    public function profile(Request $request): JsonResponse
    {
        return response()->json($request->user());
    }

    /**
     * @OA\Post(
     *     path="/api/logout", operationId="logout", tags={"Autenticación"},
     *     summary="Cerrar sesión revocando el token actual", security={{"bearerAuth":{}}},
     *
     *     @OA\Response(response=200, description="Token revocado", @OA\JsonContent(
     *         type="object", @OA\Property(property="message", type="string", example="Logout Successfully")
     *     )),
     *     @OA\Response(response=401, ref="#/components/responses/NoAutenticado")
     * )
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logout Successfully']);
    }
}
