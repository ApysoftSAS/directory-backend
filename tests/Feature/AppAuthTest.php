<?php

namespace Tests\Feature;

use App\Models\AppUser;
use App\Models\AppUserVerificationCode;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use App\Services\VerificationCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class AppAuthTest extends TestCase
{
    use RefreshDatabase;

    private function makeAppUser(array $attrs = []): AppUser
    {
        return AppUser::create(array_merge([
            'name'     => 'Consumidor',
            'email'    => Str::random(10).'@usuario.test',
            'phone'    => '3001234567',
            'password' => 'password123',
            'status'   => 'active',
        ], $attrs));
    }

    private function tokenFor(AppUser $user): string
    {
        return auth('app')->login($user);
    }

    // -----------------------------------------------------------------
    // Registro
    // -----------------------------------------------------------------

    public function test_un_usuario_puede_registrarse(): void
    {
        $response = $this->postJson('/api/app/register', [
            'name'          => 'Ana',
            'email'         => 'ana@usuario.test',
            'phone'         => '3001112233',
            'password'      => 'password123',
            'accepts_terms' => true,
            'channels'      => ['app_push', 'email'],
        ]);

        $response->assertCreated()
            ->assertJsonStructure(['token', 'user' => ['app_user_id', 'email']]);

        $this->assertDatabaseHas('app_users', ['email' => 'ana@usuario.test']);
        $this->assertDatabaseHas('app_user_preferences', ['accepts_email' => true]);

        // El consentimiento debe quedar registrado con su versión de términos.
        $this->assertDatabaseHas('app_user_consents', [
            'channel' => 'terms',
            'action'  => 'granted',
        ]);
    }

    public function test_el_registro_exige_aceptar_los_terminos(): void
    {
        $this->postJson('/api/app/register', [
            'name'  => 'Ana',
            'email' => 'ana2@usuario.test',
            'phone' => '3001112233',
        ])->assertStatus(422)->assertJsonValidationErrors('accepts_terms');
    }

    public function test_no_se_puede_registrar_dos_veces_el_mismo_correo(): void
    {
        $this->makeAppUser(['email' => 'repetido@usuario.test']);

        $this->postJson('/api/app/register', [
            'name'          => 'Otro',
            'email'         => 'repetido@usuario.test',
            'phone'         => '3009998877',
            'accepts_terms' => true,
        ])->assertStatus(422)->assertJsonValidationErrors('email');
    }

    public function test_elegir_ninguno_como_canal_marca_la_baja_total(): void
    {
        $this->postJson('/api/app/register', [
            'name'          => 'Silencioso',
            'email'         => 'silencio@usuario.test',
            'phone'         => '3001110000',
            'accepts_terms' => true,
            'channels'      => ['none'],
        ])->assertCreated();

        $this->assertDatabaseHas('app_user_preferences', [
            'opted_out'        => true,
            'accepts_app_push' => false,
            'accepts_email'    => false,
        ]);
    }

    // -----------------------------------------------------------------
    // Acceso con contrasena
    // -----------------------------------------------------------------

    public function test_login_con_contrasena_correcta(): void
    {
        $user = $this->makeAppUser(['email' => 'login@usuario.test']);

        $this->postJson('/api/app/login', [
            'email'    => 'login@usuario.test',
            'password' => 'password123',
        ])->assertSuccessful()->assertJsonStructure(['token', 'user']);
    }

    public function test_login_con_contrasena_incorrecta_es_rechazado(): void
    {
        $this->makeAppUser(['email' => 'malpass@usuario.test']);

        $this->postJson('/api/app/login', [
            'email'    => 'malpass@usuario.test',
            'password' => 'incorrecta',
        ])->assertStatus(401);
    }

    public function test_un_correo_inexistente_responde_igual_que_una_clave_erronea(): void
    {
        // No debe poderse distinguir un correo registrado de uno que no lo está.
        $this->makeAppUser(['email' => 'existe@usuario.test']);

        $existente = $this->postJson('/api/app/login', [
            'email'    => 'existe@usuario.test',
            'password' => 'incorrecta',
        ]);

        $inexistente = $this->postJson('/api/app/login', [
            'email'    => 'noexiste@usuario.test',
            'password' => 'incorrecta',
        ]);

        $this->assertSame($existente->status(), $inexistente->status());
        $this->assertSame($existente->json('error'), $inexistente->json('error'));
    }

    public function test_la_cuenta_se_bloquea_tras_los_intentos_configurados(): void
    {
        $user = $this->makeAppUser(['email' => 'bloqueo@usuario.test']);

        for ($i = 0; $i < config('security.max_login_attempts', 5); $i++) {
            $this->postJson('/api/app/login', [
                'email'    => 'bloqueo@usuario.test',
                'password' => 'incorrecta',
            ]);
        }

        $this->postJson('/api/app/login', [
            'email'    => 'bloqueo@usuario.test',
            'password' => 'password123',
        ])->assertStatus(423);
    }

    // -----------------------------------------------------------------
    // Acceso con codigo de 6 digitos
    // -----------------------------------------------------------------

    public function test_el_codigo_de_acceso_permite_iniciar_sesion(): void
    {
        Mail::fake();

        $user = $this->makeAppUser(['email' => 'codigo@usuario.test']);

        $code = app(VerificationCodeService::class)
            ->issue($user, VerificationCodeService::PURPOSE_LOGIN);

        $this->postJson('/api/app/login/code', [
            'email' => 'codigo@usuario.test',
            'code'  => $code,
        ])->assertSuccessful()->assertJsonStructure(['token']);
    }

    public function test_el_codigo_solo_sirve_una_vez(): void
    {
        Mail::fake();

        $user = $this->makeAppUser(['email' => 'unavez@usuario.test']);

        $code = app(VerificationCodeService::class)
            ->issue($user, VerificationCodeService::PURPOSE_LOGIN);

        $this->postJson('/api/app/login/code', [
            'email' => 'unavez@usuario.test',
            'code'  => $code,
        ])->assertSuccessful();

        $this->postJson('/api/app/login/code', [
            'email' => 'unavez@usuario.test',
            'code'  => $code,
        ])->assertStatus(401);
    }

    public function test_el_codigo_expira_a_los_cinco_minutos(): void
    {
        Mail::fake();

        $user = $this->makeAppUser(['email' => 'expira@usuario.test']);

        $code = app(VerificationCodeService::class)
            ->issue($user, VerificationCodeService::PURPOSE_LOGIN);

        $this->travel(6)->minutes();

        $this->postJson('/api/app/login/code', [
            'email' => 'expira@usuario.test',
            'code'  => $code,
        ])->assertStatus(401);
    }

    public function test_pedir_un_codigo_nuevo_invalida_el_anterior(): void
    {
        Mail::fake();

        $user = $this->makeAppUser(['email' => 'rotacion@usuario.test']);
        $service = app(VerificationCodeService::class);

        $primero = $service->issue($user, VerificationCodeService::PURPOSE_LOGIN);
        $segundo = $service->issue($user, VerificationCodeService::PURPOSE_LOGIN);

        $this->postJson('/api/app/login/code', [
            'email' => 'rotacion@usuario.test',
            'code'  => $primero,
        ])->assertStatus(401);

        $this->postJson('/api/app/login/code', [
            'email' => 'rotacion@usuario.test',
            'code'  => $segundo,
        ])->assertSuccessful();
    }

    public function test_el_codigo_se_invalida_tras_demasiados_intentos(): void
    {
        Mail::fake();

        $user = $this->makeAppUser(['email' => 'fuerzabruta@usuario.test']);

        $code = app(VerificationCodeService::class)
            ->issue($user, VerificationCodeService::PURPOSE_LOGIN);

        for ($i = 0; $i < AppUserVerificationCode::MAX_ATTEMPTS; $i++) {
            $this->postJson('/api/app/login/code', [
                'email' => 'fuerzabruta@usuario.test',
                'code'  => '000000',
            ]);
        }

        // Ni siquiera el código correcto debe funcionar ya.
        $this->postJson('/api/app/login/code', [
            'email' => 'fuerzabruta@usuario.test',
            'code'  => $code,
        ])->assertStatus(401);
    }

    public function test_pedir_codigo_no_revela_si_el_correo_existe(): void
    {
        Mail::fake();

        $this->makeAppUser(['email' => 'conocido@usuario.test']);

        $conocido = $this->postJson('/api/app/login/request-code', ['email' => 'conocido@usuario.test']);
        $desconocido = $this->postJson('/api/app/login/request-code', ['email' => 'nadie@usuario.test']);

        $this->assertSame($conocido->status(), $desconocido->status());
        $this->assertSame($conocido->json('message'), $desconocido->json('message'));
    }

    public function test_el_codigo_no_se_guarda_en_claro(): void
    {
        Mail::fake();

        $user = $this->makeAppUser();

        $code = app(VerificationCodeService::class)
            ->issue($user, VerificationCodeService::PURPOSE_LOGIN);

        $registro = AppUserVerificationCode::where('app_user_id', $user->app_user_id)->first();

        $this->assertNotSame($code, $registro->code_hash);
        $this->assertTrue(Hash::check($code, $registro->code_hash));
    }

    // -----------------------------------------------------------------
    // Separacion de guards
    // -----------------------------------------------------------------

    public function test_un_token_de_consumidor_no_sirve_en_el_panel_administrativo(): void
    {
        $user = $this->makeAppUser();
        $token = $this->tokenFor($user);

        $this->getJson('/api/users', ['Authorization' => 'Bearer '.$token])
            ->assertStatus(403);
    }

    public function test_un_token_administrativo_no_sirve_en_la_api_del_consumidor(): void
    {
        $admin = User::create([
            'name'     => 'Admin',
            'email'    => 'admin@ubiky.test',
            'password' => 'password123',
            'status'   => 'active',
        ]);

        $role = Role::firstOrCreate(['name' => 'Admin'], ['description' => 'Admin', 'active' => true]);
        UserRole::create([
            'user_role_id' => (string) Str::uuid(),
            'user_id'      => $admin->user_id,
            'role_id'      => $role->role_id,
        ]);

        $token = JWTAuth::fromUser($admin);

        $this->getJson('/api/app/me', ['Authorization' => 'Bearer '.$token])
            ->assertStatus(403);
    }

    public function test_sin_token_no_se_accede_al_perfil(): void
    {
        $this->getJson('/api/app/me')->assertStatus(401);
    }

    // -----------------------------------------------------------------
    // Perfil
    // -----------------------------------------------------------------

    public function test_el_correo_no_se_puede_cambiar(): void
    {
        $user = $this->makeAppUser(['email' => 'fijo@usuario.test']);

        $this->putJson('/api/app/profile', [
            'name'  => 'Nombre nuevo',
            'email' => 'otro@usuario.test',
        ], ['Authorization' => 'Bearer '.$this->tokenFor($user)])->assertSuccessful();

        $this->assertSame('fijo@usuario.test', $user->fresh()->email);
    }

    public function test_cambiar_el_celular_invalida_su_verificacion(): void
    {
        $user = $this->makeAppUser();
        $user->forceFill(['phone_verified_at' => now()])->save();

        $this->putJson('/api/app/profile', [
            'phone' => '3110000000',
        ], ['Authorization' => 'Bearer '.$this->tokenFor($user)])->assertSuccessful();

        $this->assertNull($user->fresh()->phone_verified_at);
    }
}
