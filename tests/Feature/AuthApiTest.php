<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_registra_un_usuario_con_password_cifrado_y_token_utilizable(): void
    {
        $respuesta = $this->postJson('/api/register', [
            'name' => 'Miguel Alexis Alvarez Flores',
            'email' => 'estudiante@example.com',
            'password' => 'clave-de-prueba',
        ])->assertOk()->assertJsonPath('user.name', 'Miguel Alexis Alvarez Flores')
            ->assertJsonMissingPath('user.password')->assertJsonMissingPath('user.remember_token');

        $user = User::firstOrFail();
        $this->assertTrue(Hash::check('clave-de-prueba', $user->password));
        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->withToken($respuesta->json('token'))->getJson('/api/profile')
            ->assertOk()->assertJsonPath('id', $user->id);
    }

    public function test_rechaza_correos_duplicados(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/register', [
            'name' => 'Miguel Alexis Alvarez Flores', 'email' => $user->email, 'password' => 'clave-de-prueba',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_valida_los_campos_del_registro(): void
    {
        $this->postJson('/api/register', [
            'name' => [], 'email' => 'incorrecto', 'password' => ['123456'],
        ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'email', 'password']);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_inicia_sesion_y_entrega_un_token_utilizable(): void
    {
        $user = User::factory()->create(['password' => Hash::make('clave-de-prueba')]);

        $respuesta = $this->postJson('/api/login', [
            'email' => $user->email, 'password' => 'clave-de-prueba',
        ])->assertOk()->assertJsonMissingPath('user.password');

        $this->withToken($respuesta->json('token'))->getJson('/api/user')
            ->assertOk()->assertJsonPath('id', $user->id)->assertJsonMissingPath('password');
    }

    public function test_rechaza_una_clave_incorrecta_sin_crear_tokens(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'incorrecta'])
            ->assertUnauthorized()->assertJsonPath('message', 'Invalid Credentials');
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_rechaza_un_usuario_inexistente(): void
    {
        $this->postJson('/api/login', ['email' => 'ausente@example.com', 'password' => 'incorrecta'])
            ->assertUnauthorized();
    }

    public function test_valida_los_datos_del_login(): void
    {
        $this->postJson('/api/login', ['email' => [], 'password' => []])
            ->assertUnprocessable()->assertJsonValidationErrors(['email', 'password']);
    }

    #[DataProvider('rutasProtegidas')]
    public function test_exige_autenticacion_incluso_sin_accept_json(string $metodo, string $ruta): void
    {
        $this->call($metodo, $ruta)->assertUnauthorized()->assertJsonPath('message', 'Unauthenticated.');
    }

    public static function rutasProtegidas(): array
    {
        return [['GET', '/api/profile'], ['GET', '/api/user'], ['POST', '/api/logout']];
    }

    public function test_rechaza_un_token_invalido(): void
    {
        $this->withToken('token-invalido')->getJson('/api/profile')->assertUnauthorized();
    }

    public function test_logout_revoca_solo_el_token_actual(): void
    {
        $user = User::factory()->create();
        $actual = $user->createToken('actual');
        $otro = $user->createToken('otro');

        $this->withToken($actual->plainTextToken)->postJson('/api/logout')
            ->assertOk()->assertJsonPath('message', 'Logout Successfully');
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $actual->accessToken->id]);
        $this->assertDatabaseHas('personal_access_tokens', ['id' => $otro->accessToken->id]);

        // Cada petición real construye sus guards de nuevo.
        $this->app['auth']->forgetGuards();
        $this->withToken($actual->plainTextToken)->getJson('/api/profile')->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        $this->withToken($otro->plainTextToken)->getJson('/api/profile')->assertOk();
    }
}
