<?php

namespace App\Http\Controllers;

use App\Models\Zona;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use OpenApi\Annotations as OA;

/**
 * @OA\Schema(
 *     schema="Zona", type="object", required={"id_zona", "id_pais", "nombre_zona"},
 *
 *     @OA\Property(property="id_zona", type="integer", example=1),
 *     @OA\Property(property="id_pais", type="integer", example=1),
 *     @OA\Property(property="nombre_zona", type="string", example="Zona Occidental")
 * )
 *
 * @OA\Schema(
 *     schema="EstadoZona", type="object", required={"code", "msg"},
 *
 *     @OA\Property(property="code", type="integer", example=200),
 *     @OA\Property(property="msg", type="string", example="")
 * )
 *
 * @OA\Schema(
 *     schema="RespuestaZonas", type="object", required={"success", "status", "msg", "data", "errors", "total"},
 *
 *     @OA\Property(property="success", type="boolean", example=true),
 *     @OA\Property(property="status", type="integer", example=200),
 *     @OA\Property(property="msg", type="string", example="Valores encontrados"),
 *     @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Zona")),
 *     @OA\Property(property="errors", ref="#/components/schemas/EstadoZona"),
 *     @OA\Property(property="total", type="integer", example=1)
 * )
 *
 * @OA\Schema(
 *     schema="RespuestaZonaCreada", type="object", required={"success", "status", "msg", "data", "errors", "total"},
 *
 *     @OA\Property(property="success", type="boolean", example=true),
 *     @OA\Property(property="status", type="integer", example=200),
 *     @OA\Property(property="msg", type="string", example="Valores guardados correctamente"),
 *     @OA\Property(property="data", ref="#/components/schemas/Zona"),
 *     @OA\Property(property="errors", ref="#/components/schemas/EstadoZona"),
 *     @OA\Property(property="total", type="integer", example=1)
 * )
 *
 * @OA\Schema(
 *     schema="ErrorZona", type="object", required={"success", "status", "msg", "data", "errors", "total"},
 *
 *     @OA\Property(property="success", type="boolean", example=false),
 *     @OA\Property(property="status", type="integer", example=404),
 *     @OA\Property(property="msg", type="string", example="No se han encontrado valores"),
 *     @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Zona")),
 *     @OA\Property(property="errors", ref="#/components/schemas/EstadoZona"),
 *     @OA\Property(property="total", type="integer", example=0)
 * )
 *
 * @OA\Response(
 *     response="ZonasNoEncontradas", description="No se encontraron zonas",
 *
 *     @OA\JsonContent(ref="#/components/schemas/ErrorZona", example={
 *         "success": false, "status": 404, "msg": "No se han encontrado valores",
 *         "data": {}, "errors": {"code": 404, "msg": "Datos no encontrados"}, "total": 0
 *     })
 * )
 *
 * @OA\Response(
 *     response="IdentificadorInvalido", description="El identificador debe ser un entero mayor que cero. El campo status y errors.code valen 400.",
 *
 *     @OA\JsonContent(ref="#/components/schemas/ErrorZona", example={
 *         "success": false, "status": 400, "msg": "El identificador debe ser un entero mayor que cero",
 *         "data": {}, "errors": {"code": 400, "msg": "El identificador de zona es inválido"}, "total": 0
 *     })
 * )
 */
class ZonaController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/zonas", operationId="obtenerZonas", tags={"Zona"},
     *     summary="Obtener todas las zonas registradas",
     *
     *     @OA\Response(response=200, description="Zonas encontradas", @OA\JsonContent(ref="#/components/schemas/RespuestaZonas")),
     *     @OA\Response(response=404, ref="#/components/responses/ZonasNoEncontradas")
     * )
     */
    public function obtenerZonas(): JsonResponse
    {
        return $this->respuestaZonas(Zona::all());
    }

    /**
     * @OA\Get(
     *     path="/api/zona/{idzona}", operationId="obtenerZona", tags={"Zona"},
     *     summary="Obtener una zona por su identificador",
     *
     *     @OA\Parameter(name="idzona", in="path", required=true, @OA\Schema(type="integer", minimum=1), example=1),
     *
     *     @OA\Response(response=200, description="Zona encontrada", @OA\JsonContent(ref="#/components/schemas/RespuestaZonas")),
     *     @OA\Response(response=400, ref="#/components/responses/IdentificadorInvalido"),
     *     @OA\Response(response=404, ref="#/components/responses/ZonasNoEncontradas")
     * )
     */
    public function obtenerZona(string $idzona): JsonResponse
    {
        if (! $this->identificadorValido($idzona)) {
            return $this->identificadorInvalido('zona');
        }

        return $this->respuestaZonas(Zona::where('id_zona', $idzona)->get());
    }

    /**
     * @OA\Get(
     *     path="/api/zonaspais/{idpais}", operationId="obtenerZonaPais", tags={"Zona"},
     *     summary="Obtener todas las zonas de un país",
     *
     *     @OA\Parameter(name="idpais", in="path", required=true, @OA\Schema(type="integer", minimum=1), example=1),
     *
     *     @OA\Response(response=200, description="Zonas encontradas", @OA\JsonContent(ref="#/components/schemas/RespuestaZonas")),
     *     @OA\Response(response=400, ref="#/components/responses/IdentificadorInvalido"),
     *     @OA\Response(response=404, ref="#/components/responses/ZonasNoEncontradas")
     * )
     */
    public function obtenerZonaPais(string $idpais): JsonResponse
    {
        if (! $this->identificadorValido($idpais)) {
            return $this->identificadorInvalido('país');
        }

        return $this->respuestaZonas(Zona::where('id_pais', $idpais)->get());
    }

    /**
     * @OA\Post(
     *     path="/api/nuevazona", operationId="crearZona", tags={"Zona"},
     *     summary="Crear una zona para un país",
     *
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"idpais", "nombrezona"},
     *
     *         @OA\Property(property="idpais", type="integer", minimum=1, example=1),
     *         @OA\Property(property="nombrezona", type="string", maxLength=50, example="Zona de prueba")
     *     )),
     *
     *     @OA\Response(response=200, description="Zona creada", @OA\JsonContent(ref="#/components/schemas/RespuestaZonaCreada")),
     *     @OA\Response(response=422, ref="#/components/responses/ValidacionFallida")
     * )
     */
    public function crearZona(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'idpais' => 'required|integer|gt:0',
            'nombrezona' => 'required|string|max:50',
        ]);

        $zona = new Zona;
        $zona->id_pais = $datos['idpais'];
        $zona->nombre_zona = $datos['nombrezona'];
        $zona->saveOrFail();

        return response()->json([
            'success' => true,
            'status' => 200,
            'msg' => 'Valores guardados correctamente',
            'data' => $zona,
            'errors' => ['code' => 200, 'msg' => ''],
            'total' => 1,
        ], 200);
    }

    private function respuestaZonas(Collection $zonas): JsonResponse
    {
        $encontradas = $zonas->isNotEmpty();
        $estado = $encontradas ? 200 : 404;

        return response()->json([
            'success' => $encontradas,
            'status' => $estado,
            'msg' => $encontradas ? 'Valores encontrados' : 'No se han encontrado valores',
            'data' => $zonas,
            'errors' => ['code' => $estado, 'msg' => $encontradas ? '' : 'Datos no encontrados'],
            'total' => $zonas->count(),
        ], $estado);
    }

    private function identificadorValido(string $valor): bool
    {
        return filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false;
    }

    private function identificadorInvalido(string $campo): JsonResponse
    {
        return response()->json([
            'success' => false,
            'status' => 400,
            'msg' => 'El identificador debe ser un entero mayor que cero',
            'data' => [],
            'errors' => ['code' => 400, 'msg' => "El identificador de {$campo} es inválido"],
            'total' => 0,
        ], 400);
    }
}
