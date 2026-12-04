<?php

namespace Tests\Feature;

use App\Models\AppUser;
use App\Models\AppUserPreference;
use App\Models\Favorite;
use App\Services\AccountDeletionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AccountDeletionTest extends TestCase
{
    use RefreshDatabase;

    private function makeAppUser(): AppUser
    {
        $u = AppUser::create(['name' => 'Ana', 'email' => 'ana@t.co', 'phone' => '300', 'status' => 'active']);
        AppUserPreference::create(['app_user_preference_id' => (string) Str::uuid(), 'app_user_id' => $u->app_user_id, 'accepts_app_push' => true, 'opted_out' => false]);
        return $u;
    }

    public function test_solicitar_eliminacion_programa_en_7_dias(): void
    {
        $user = $this->makeAppUser();
        $headers = ['Authorization' => 'Bearer '.auth('app')->login($user)];

        $this->postJson('/api/app/account/delete', ['reason' => 'Ya no uso la app'], $headers)
            ->assertSuccessful()
            ->assertJsonStructure(['scheduled_for']);
    }

    public function test_cancelar_antes_del_plazo(): void
    {
        $user = $this->makeAppUser();
        $headers = ['Authorization' => 'Bearer '.auth('app')->login($user)];

        $this->postJson('/api/app/account/delete', [], $headers);
        $this->postJson('/api/app/account/delete/cancel', [], $headers)->assertSuccessful();
    }

    public function test_la_eliminacion_anonimiza_los_datos(): void
    {
        $user = $this->makeAppUser();

        app(AccountDeletionService::class)->request($user);
        $this->travel(8)->days();
        app(AccountDeletionService::class)->processScheduled();

        $u = AppUser::withTrashed()->find($user->app_user_id);
        $this->assertSame('Usuario eliminado', $u->name);
        $this->assertNull($u->phone);
        $this->assertSame('inactive', $u->status);
        $this->assertNotNull($u->deleted_at);
    }

    public function test_la_eliminacion_borra_datos_satelite(): void
    {
        $user = $this->makeAppUser();

        app(AccountDeletionService::class)->request($user);
        $this->travel(8)->days();
        app(AccountDeletionService::class)->processScheduled();

        $this->assertSame(0, AppUserPreference::where('app_user_id', $user->app_user_id)->count());
    }

    public function test_la_eliminacion_registra_la_revocacion_del_consentimiento(): void
    {
        $user = $this->makeAppUser();

        app(AccountDeletionService::class)->request($user);
        $this->travel(8)->days();
        app(AccountDeletionService::class)->processScheduled();

        $this->assertDatabaseHas('app_user_consents', [
            'app_user_id' => $user->app_user_id,
            'channel' => 'terms', 'action' => 'revoked', 'source' => 'account_deletion',
        ]);
    }
}
