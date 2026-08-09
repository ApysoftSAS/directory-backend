<?php

namespace Tests\Feature;

use App\Http\Requests\StoreUserRequest;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class UserRoutesTest extends TestCase
{
    public function test_users_store_route_is_registered(): void
    {
        $route = Route::getRoutes()->getByName('users.store');

        $this->assertNotNull($route);
    }

    public function test_store_user_request_accepts_password_without_confirmation_for_postman_payloads(): void
    {
        Schema::dropIfExists('users');
        Schema::create('users', function ($table) {
            $table->uuid('user_id')->primary();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->timestamps();
        });

        $validator = Validator::make([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => '12345678',
        ], (new StoreUserRequest())->rules());

        $this->assertFalse($validator->fails(), 'La validación debe aceptar un password sin confirmation para peticiones desde Postman.');
    }
}
