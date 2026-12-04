<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\AppUserConsent;
use App\Models\AppUserDevice;
use App\Models\AppUserPreference;
use App\Services\VerificationCodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AppProfileController extends Controller
{
    public function __construct(
        private readonly VerificationCodeService $codes
    ) {}

    /**
     * Actualiza el perfil.
     *
     * El correo no se incluye a proposito: es la llave del usuario y no se
     * puede cambiar, segun el documento funcional. Permitirlo implicaria
     * mover favoritos, bonos e historial a una identidad distinta.
     */
    public function update(Request $request): JsonResponse
    {
        $user = Auth::guard('app')->user();

        $data = $request->validate([
            'name'             => ['sometimes', 'string', 'max:120'],
            'nickname'         => ['sometimes', 'nullable', 'string', 'max:60'],
            'phone'            => ['sometimes', 'string', 'max:30'],
            'country_id'       => ['sometimes', 'nullable', 'uuid', 'exists:countries,country_id'],
            'city_id'          => ['sometimes', 'nullable', 'uuid', 'exists:cities,city_id'],
            'lat'              => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'lng'              => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
            'search_radius_km' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);

        // Cambiar el celular invalida su verificacion: el numero nuevo aun no
        // se ha comprobado, y el celular verificado es lo que sostiene el
        // control antifraude del cupon de bienvenida.
        if (isset($data['phone']) && $data['phone'] !== $user->phone) {
            $user->phone_verified_at = null;
        }

        $user->fill($data)->save();

        return response()->json([
            'message' => 'Perfil actualizado.',
            'user'    => $user->fresh(),
        ]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $user = Auth::guard('app')->user();

        $data = $request->validate([
            'current_password' => ['nullable', 'string'],
            'password'         => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
        ]);

        // Si ya tiene contrasena, hay que probar que la conoce. Si no la
        // tiene (cuenta creada solo con acceso por codigo), la esta
        // definiendo por primera vez y la sesion activa es prueba suficiente.
        if ($user->hasPassword()) {
            if (empty($data['current_password']) || ! Hash::check($data['current_password'], $user->password)) {
                return response()->json(['error' => 'La contraseña actual no es correcta.'], 422);
            }
        }

        $user->forceFill(['password' => $data['password']])->save();

        return response()->json(['message' => 'Contraseña actualizada.']);
    }

    // -----------------------------------------------------------------
    // Categorias de interes
    // -----------------------------------------------------------------

    public function updateCategories(Request $request): JsonResponse
    {
        $user = Auth::guard('app')->user();

        $data = $request->validate([
            'categories'   => ['present', 'array'],
            'categories.*' => ['uuid', 'exists:categories,category_id'],
        ]);

        $user->categories()->sync($data['categories']);

        return response()->json([
            'message'    => 'Categorías de interés actualizadas.',
            'categories' => $user->categories()->pluck('categories.category_id'),
        ]);
    }

    // -----------------------------------------------------------------
    // Preferencias de notificacion
    // -----------------------------------------------------------------

    public function updatePreferences(Request $request): JsonResponse
    {
        $user = Auth::guard('app')->user();

        $data = $request->validate([
            'accepts_app_push' => ['sometimes', 'boolean'],
            'accepts_web_push' => ['sometimes', 'boolean'],
            'accepts_email'    => ['sometimes', 'boolean'],
            'opted_out'        => ['sometimes', 'boolean'],
        ]);

        $prefs = AppUserPreference::firstOrCreate(
            ['app_user_id' => $user->app_user_id],
            ['app_user_preference_id' => (string) Str::uuid()]
        );

        $before = $prefs->only(['accepts_app_push', 'accepts_web_push', 'accepts_email', 'opted_out']);

        $prefs->fill($data)->save();

        // Cada cambio de canal deja rastro en el registro de consentimiento.
        foreach (['app_push' => 'accepts_app_push', 'web_push' => 'accepts_web_push', 'email' => 'accepts_email'] as $channel => $column) {
            if (array_key_exists($column, $data) && $before[$column] !== $prefs->{$column}) {
                $this->recordConsent($user->app_user_id, $channel, $prefs->{$column} ? 'granted' : 'revoked', $request);
            }
        }

        if (array_key_exists('opted_out', $data) && $before['opted_out'] !== $prefs->opted_out) {
            foreach (['app_push', 'web_push', 'email'] as $channel) {
                $this->recordConsent($user->app_user_id, $channel, $prefs->opted_out ? 'revoked' : 'granted', $request);
            }
        }

        return response()->json([
            'message'     => 'Preferencias actualizadas.',
            'preferences' => $prefs->fresh(),
        ]);
    }

    // -----------------------------------------------------------------
    // Dispositivos push
    // -----------------------------------------------------------------

    public function registerDevice(Request $request): JsonResponse
    {
        $user = Auth::guard('app')->user();

        $data = $request->validate([
            'platform'    => ['required', Rule::in(['app', 'web'])],
            'push_token'  => ['required', 'string', 'max:1000'],
            'device_name' => ['nullable', 'string', 'max:120'],
        ]);

        $device = AppUserDevice::updateOrCreate(
            [
                'app_user_id'     => $user->app_user_id,
                'push_token_hash' => AppUserDevice::hashToken($data['push_token']),
            ],
            [
                'app_user_device_id' => (string) Str::uuid(),
                'platform'     => $data['platform'],
                'push_token'   => $data['push_token'],
                'device_name'  => $data['device_name'] ?? null,
                'last_seen_at' => now(),
                'active'       => true,
            ]
        );

        return response()->json([
            'message' => 'Dispositivo registrado.',
            'device'  => $device,
        ], 201);
    }

    public function removeDevice(Request $request): JsonResponse
    {
        $user = Auth::guard('app')->user();

        $data = $request->validate([
            'push_token' => ['required', 'string'],
        ]);

        AppUserDevice::where('app_user_id', $user->app_user_id)
            ->where('push_token_hash', AppUserDevice::hashToken($data['push_token']))
            ->update(['active' => false]);

        return response()->json(['message' => 'Dispositivo desactivado.']);
    }

    // -----------------------------------------------------------------
    // Verificacion de celular
    // -----------------------------------------------------------------

    public function requestPhoneCode(Request $request): JsonResponse
    {
        $user = Auth::guard('app')->user();

        if (empty($user->phone)) {
            return response()->json(['error' => 'No hay un celular registrado en el perfil.'], 422);
        }

        $this->codes->issue(
            $user,
            VerificationCodeService::PURPOSE_PHONE,
            $user->phone,
            $request->ip()
        );

        return response()->json(['message' => 'Código enviado.']);
    }

    public function confirmPhone(Request $request): JsonResponse
    {
        $user = Auth::guard('app')->user();

        $data = $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        $error = $this->codes->verify($user, VerificationCodeService::PURPOSE_PHONE, $data['code']);

        if ($error !== null) {
            return response()->json(['error' => $error], 422);
        }

        $user->forceFill(['phone_verified_at' => now()])->save();

        return response()->json(['message' => 'Celular verificado.']);
    }

    private function recordConsent(string $appUserId, string $channel, string $action, Request $request): void
    {
        AppUserConsent::create([
            'app_user_consent_id' => (string) Str::uuid(),
            'app_user_id'   => $appUserId,
            'channel'       => $channel,
            'action'        => $action,
            'terms_version' => config('security.terms_version'),
            'ip_address'    => $request->ip(),
            'user_agent'    => substr((string) $request->userAgent(), 0, 500),
            'source'        => 'perfil',
        ]);
    }
}
