<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DocumentationTest extends TestCase
{
    public function test_swagger_muestra_la_identidad_correcta(): void
    {
        $this->get('/api/documentation')->assertOk()
            ->assertSee('Miguel Alexis Alvarez Flores')
            ->assertSee('AF100121');
    }

    public function test_el_documento_openapi_cubre_las_rutas_de_la_api(): void
    {
        $documento = json_decode(file_get_contents(storage_path('api-docs/api-docs.json')), true, 512, JSON_THROW_ON_ERROR);

        $this->assertStringContainsString('Miguel Alexis Alvarez Flores', $documento['info']['title']);
        $this->assertStringContainsString('AF100121', $documento['info']['description']);

        foreach (Route::getRoutes() as $ruta) {
            if (! str_starts_with($ruta->uri(), 'api/') || ! str_starts_with($ruta->getActionName(), 'App\\Http\\Controllers\\')) {
                continue;
            }

            foreach (array_diff($ruta->methods(), ['HEAD']) as $metodo) {
                $operacion = $documento['paths']['/'.$ruta->uri()][strtolower($metodo)] ?? null;
                $this->assertNotNull($operacion, "Falta documentar {$metodo} {$ruta->uri()}");
                if (in_array('auth:sanctum', $ruta->gatherMiddleware(), true)) {
                    $this->assertSame([['bearerAuth' => []]], $operacion['security']);
                }
            }
        }
    }

    public function test_swagger_sirve_el_json_y_sus_recursos(): void
    {
        $this->get('/docs?api-docs.json')->assertOk()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('info.title', 'Documentación de API de Miguel Alexis Alvarez Flores');

        foreach (['swagger-ui.css', 'swagger-ui-bundle.js', 'swagger-ui-standalone-preset.js'] as $recurso) {
            $this->get('/docs/asset/'.$recurso)->assertOk();
        }
    }
}
