<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ZonaApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // El respaldo de catalogos no está incluido: este esquema solo existe en memoria.
        Schema::create('zona', function (Blueprint $table) {
            $table->increments('id_zona');
            $table->unsignedInteger('id_pais');
            $table->string('nombre_zona', 50);
        });
    }

    public function test_lista_las_zonas_registradas(): void
    {
        $this->crearZonas();

        $this->getJson('/api/zonas')->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('status', 200)
            ->assertJsonPath('total', 3)
            ->assertJsonCount(3, 'data');
    }

    public function test_busca_una_zona_por_su_clave_real(): void
    {
        $this->crearZonas();

        $this->getJson('/api/zona/7')->assertOk()
            ->assertJsonPath('data.0.id_zona', 7)
            ->assertJsonPath('data.0.nombre_zona', 'Zona Occidental')
            ->assertJsonPath('total', 1);
    }

    public function test_filtra_solo_las_zonas_del_pais_solicitado(): void
    {
        $this->crearZonas();

        $this->getJson('/api/zonaspais/1')->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('data.0.id_pais', 1)
            ->assertJsonPath('data.1.id_pais', 1)
            ->assertJsonMissing(['nombre_zona' => 'Zona de otro país']);
    }

    #[DataProvider('consultasSinResultados')]
    public function test_las_consultas_vacias_devuelven_404(string $ruta): void
    {
        $this->getJson($ruta)->assertNotFound()->assertJson([
            'success' => false, 'status' => 404, 'data' => [],
            'errors' => ['code' => 404], 'total' => 0,
        ]);
    }

    public static function consultasSinResultados(): array
    {
        return [['/api/zonas'], ['/api/zona/999'], ['/api/zonaspais/999']];
    }

    #[DataProvider('identificadoresInvalidos')]
    public function test_rechaza_identificadores_invalidos(string $ruta): void
    {
        $this->getJson($ruta)->assertBadRequest()
            ->assertJsonPath('status', 400)
            ->assertJsonPath('success', false)
            ->assertJsonPath('errors.code', 400);
    }

    public static function identificadoresInvalidos(): array
    {
        $casos = [];
        foreach (['zona', 'zonaspais'] as $recurso) {
            foreach (['0', '-1', 'abc', '1.5', '999999999999999999999999'] as $valor) {
                $casos["{$recurso}:{$valor}"] = ["/api/{$recurso}/{$valor}"];
            }
        }

        return $casos;
    }

    public function test_crea_una_zona_y_devuelve_el_registro_persistido(): void
    {
        $this->crearZonas();

        $respuesta = $this->postJson('/api/nuevazona', [
            'idpais' => 2, 'nombrezona' => 'Zona nueva',
        ])->assertOk()->assertJsonPath('success', true)
            ->assertJsonPath('status', 200)
            ->assertJsonPath('data.id_pais', 2)
            ->assertJsonPath('data.nombre_zona', 'Zona nueva')
            ->assertJsonPath('total', 1);

        $id = $respuesta->json('data.id_zona');
        $this->assertIsInt($id);
        $this->assertGreaterThan(12, $id);
        $this->assertDatabaseHas('zona', [
            'id_zona' => $id, 'id_pais' => 2, 'nombre_zona' => 'Zona nueva',
        ]);
        $this->getJson("/api/zona/{$id}")->assertOk()->assertJsonPath('data.0.id_zona', $id);
    }

    #[DataProvider('zonasInvalidas')]
    public function test_valida_los_datos_antes_de_insertar(array $datos, array $campos): void
    {
        $this->postJson('/api/nuevazona', $datos)->assertUnprocessable()
            ->assertJsonValidationErrors($campos);
        $this->assertDatabaseCount('zona', 0);
    }

    public static function zonasInvalidas(): array
    {
        return [
            'sin datos' => [[], ['idpais', 'nombrezona']],
            'país cero' => [['idpais' => 0, 'nombrezona' => 'Prueba'], ['idpais']],
            'país texto' => [['idpais' => 'abc', 'nombrezona' => 'Prueba'], ['idpais']],
            'país fraccionario' => [['idpais' => 1.5, 'nombrezona' => 'Prueba'], ['idpais']],
            'nombre arreglo' => [['idpais' => 1, 'nombrezona' => ['Prueba']], ['nombrezona']],
            'nombre numérico' => [['idpais' => 1, 'nombrezona' => 123], ['nombrezona']],
            'nombre largo' => [['idpais' => 1, 'nombrezona' => str_repeat('a', 51)], ['nombrezona']],
            'nombre vacío' => [['idpais' => 1, 'nombrezona' => '   '], ['nombrezona']],
        ];
    }

    public function test_la_validacion_devuelve_json_sin_cabecera_accept(): void
    {
        $this->post('/api/nuevazona', [])->assertUnprocessable()
            ->assertJsonValidationErrors(['idpais', 'nombrezona']);
    }

    private function crearZonas(): void
    {
        DB::table('zona')->insert([
            ['id_zona' => 7, 'id_pais' => 1, 'nombre_zona' => 'Zona Occidental'],
            ['id_zona' => 9, 'id_pais' => 1, 'nombre_zona' => 'Zona Central'],
            ['id_zona' => 12, 'id_pais' => 2, 'nombre_zona' => 'Zona de otro país'],
        ]);
    }
}
