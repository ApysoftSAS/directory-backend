<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\AppUser;
use App\Models\AppUserConsent;
use App\Models\AppUserPreference;
use App\Services\VerificationCodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Registro y acceso del usuario final.
 *
 * Dos metodos de acceso, como define el documento funcional: contrasena o
 * codigo de seis digitos con vigencia de cinco minutos y un solo uso.
 */
class AppAuthController extends Controller
{
    public function __construct(
        private readonly VerificationCodeService $codes
    ) {}

    // -----------------------------------------------------------------
    // Registro
    // -----------------------------------------------------------------

    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'          => ['required', 'string', 'max:120'],
            'email'         => ['required', 'email', 'max:180', Rule::unique('app_users', 'email')],
            'phone'         => ['required', 'string', 'max:30'],
            'password'      => ['nullable', 'string', 'min:8', 'max:100'],
            'country_id'    => ['nullable', 'uuid', 'exists:countries,country_id'],
            'city_id'       => ['nullable', 'uuid', 'exists:cities,city_id'],
            'categories'    => ['array'],
            'categories.*'  => ['uuid', 'exists:categories,category_id'],
            'accepts_terms' => ['accepted'],
            'channels'      => ['array'],
            'channels.*'    => ['string', Rule::in(['app_push', 'web_push', 'email', 'none'])],
        ]);

        $user = DB::transaction(function () use ($data, $request) {
            $user = AppUser::create([
                'name'       => $data['name'],
                'email'      => mb_strtolower($data['email']),
                'phone'      => $data['phone'],
                'password'   => $data['password'] ?? null,
                'country_id' => $data['country_id'] ?? null,
                'city_id'    => $data['city_id'] ?? null,
                'status'     => 'active',
            ]);

            if (! empty($data['categories'])) {
                $user->categories()->sync($data['categories']);
            }

            $channels = $data['channels'] ?? ['app_push', 'email'];
            $optedOut = in_array('none', $channels, true);

            AppUserPreference::create([
                'app_user_preference_id' => (string) Str::uuid(),
                'app_user_id'      => $user->app_user_id,
                'accepts_app_push' => ! $optedOut && in_array('app_push', $channels, true),
                'accepts_web_push' => ! $optedOut && in_array('web_push', $channels, true),
                'accepts_email'    => ! $optedOut && in_array('email', $channels, true),
                'opted_out'        => $optedOut,
            ]);

            $this->recordConsent($user, 'terms', 'granted', $request, 'registro');

            foreach (['app_push', 'web_push', 'email'] as $channel) {
                if (! $optedOut && in_array($channel, $channels, true)) {
                    $this->recordConsent($user, $channel, 'granted', $request, 'registro');
                }
            }

            return $user;
        });

        $token = Auth::guard('app')->login($user);

        return response()->json([
            'message' => 'Cuenta creada correctamente.',
            'token'   => $token,
            'user'    => $this->present($user->fresh()),
        ], 201);
    }

    // -----------------------------------------------------------------
    // Acceso con contrasena
    // -----------------------------------------------------------------

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = AppUser::where('email', mb_strtolower($data['email']))->first();

        // Respuesta identica cuando el usuario no existe y cuando la
        // contrasena es incorrecta, para no revelar que correos estan
        // registrados.
        if (! $user || ! $user->hasPassword()) {
            return response()->json(['error' => 'Credenciales inválidas.'], 401);
        }

        if ($user->isLocked()) {
            return response()->json([
                'error'             => 'Cuenta bloqueada temporalmente.',
                'remaining_seconds' => now()->diffInSeconds($user->locked_until),
            ], 423);
        }

        if ($user->status !== 'active') {
            return response()->json(['error' => 'La cuenta no está activa.'], 403);
        }

        if (! Hash::check($data['password'], $user->password)) {
            $this->registerFailedLogin($user);

            return response()->json(['error' => 'Credenciales inválidas.'], 401);
        }

        return $this->grantSession($user);
    }

    // -----------------------------------------------------------------
    // Acceso con codigo de 6 digitos
    // -----------------------------------------------------------------

    public function requestCode(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = AppUser::where('email', mb_strtolower($data['email']))->first();

        // Respuesta identica exista o no la cuenta: de lo contrario este
        // endpoint se convierte en un verificador de correos registrados.
        $genericResponse = response()->json([
            'message' => 'Si el correo está registrado, enviamos un código de acceso.',
        ]);

        if (! $user || $user->status !== 'active' || $user->isLocked()) {
            return $genericResponse;
        }

        $this->codes->issue(
            $user,
            VerificationCodeService::PURPOSE_LOGIN,
            $user->email,
            $request->ip()
        );

        return $genericResponse;
    }

    public function loginWithCode(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'code'  => ['required', 'string', 'size:6'],
        ]);

        $user = AppUser::where('email', mb_strtolower($data['email']))->first();

        if (! $user || $user->status !== 'active') {
            return response()->json(['error' => 'El código no es válido o ya fue utilizado.'], 401);
        }

        if ($user->isLocked()) {
            return response()->json([
                'error'             => 'Cuenta bloqueada temporalmente.',
                'remaining_seconds' => now()->diffInSeconds($user->locked_until),
            ], 423);
        }

        $error = $this->codes->verify($user, VerificationCodeService::PURPOSE_LOGIN, $data['code']);

        if ($error !== null) {
            return response()->json(['error' => $error], 401);
        }

        // Entrar por codigo confirma que el usuario controla el correo.
        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        return $this->grantSession($user);
    }

    // -----------------------------------------------------------------
    // Sesion
    // -----------------------------------------------------------------

    public function me(): JsonResponse
    {
        $user = Auth::guard('app')->user()->load(['categories', 'preferences', 'city', 'country']);

        return response()->json($this->present($user));
    }

    public function logout(): JsonResponse
    {
        Auth::guard('app')->logout();

        return response()->json(['message' => 'Sesión cerrada.']);
    }

    public function refresh(): JsonResponse
    {
        return response()->json([
            'token' => Auth::guard('app')->refresh(),
        ]);
    }

    // -----------------------------------------------------------------
    // Apoyo
    // -----------------------------------------------------------------

    private function grantSession(AppUser $user): JsonResponse
    {
        $user->forceFill([
            'failed_attempts' => 0,
            'locked_until'    => null,
            'last_login_at'   => now(),
        ])->save();

        return response()->json([
            'token' => Auth::guard('app')->login($user),
            'user'  => $this->present($user->fresh()->load(['categories', 'preferences'])),
        ]);
    }

    private function registerFailedLogin(AppUser $user): void
    {
        $user->increment('failed_attempts');
        $user->refresh();

        if ($user->failed_attempts >= config('security.max_login_attempts', 5)) {
            $user->forceFill([
                'locked_until'    => now()->addMinutes(config('security.lock_minutes', 15)),
                'failed_attempts' => 0,
            ])->save();
        }
    }

    private function recordConsent(
        AppUser $user,
        string $channel,
        string $action,
        Request $request,
        string $source
    ): void {
        AppUserConsent::create([
            'app_user_consent_id' => (string) Str::uuid(),
            'app_user_id'   => $user->app_user_id,
            'channel'       => $channel,
            'action'        => $action,
            'terms_version' => config('security.terms_version'),
            'ip_address'    => $request->ip(),
            'user_agent'    => substr((string) $request->userAgent(), 0, 500),
            'source'        => $source,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(AppUser $user): array
    {
        return [
            'app_user_id'      => $user->app_user_id,
            'name'             => $user->name,
            'nickname'         => $user->nickname,
            'email'            => $user->email,
            'phone'            => $user->phone,
            'phone_verified'   => $user->hasVerifiedPhone(),
            'has_password'     => $user->hasPassword(),
            'country_id'       => $user->country_id,
            'city_id'          => $user->city_id,
            'search_radius_km' => $user->search_radius_km,
            'categories'       => $user->relationLoaded('categories')
                ? $user->categories->pluck('category_id')
                : [],
            'preferences' => $user->relationLoaded('preferences') && $user->preferences
                ? [
                    'accepts_app_push' => $user->preferences->accepts_app_push,
                    'accepts_web_push' => $user->preferences->accepts_web_push,
                    'accepts_email'    => $user->preferences->accepts_email,
                    'opted_out'        => $user->preferences->opted_out,
                ]
                : null,
        ];
    }
}
