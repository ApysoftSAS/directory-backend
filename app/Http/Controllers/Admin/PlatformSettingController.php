<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use App\Services\SettingsService;
use App\Services\Sms\SmsGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Configuracion de plataforma. Solo SuperAdmin.
 *
 * Permite cambiar proveedor de SMS, credenciales y umbrales operativos sin
 * tocar el .env ni redesplegar.
 */
class PlatformSettingController extends Controller
{
    public function __construct(
        private readonly SettingsService $settings,
        private readonly SmsGateway $sms
    ) {}

    /**
     * Ajustes de un grupo, o de todos si no se indica.
     *
     * Los valores marcados como secretos no se devuelven nunca: solo se
     * informa si estan configurados. Un token que se puede leer desde el panel
     * es un token que se filtra por captura de pantalla o por el historial del
     * navegador.
     */
    public function index(Request $request): JsonResponse
    {
        $query = PlatformSetting::query()->orderBy('group')->orderBy('key');

        if ($group = $request->query('group')) {
            $query->where('group', $group);
        }

        $settings = $query->get()
            ->groupBy('group')
            ->map(fn ($items) => $items->map(fn (PlatformSetting $s) => $s->toPanelArray())->values());

        return response()->json($settings);
    }

    /**
     * Actualiza varios ajustes de un grupo a la vez.
     *
     * Un valor vacio en un campo secreto se ignora en lugar de borrarlo: el
     * panel no muestra el valor actual, así que enviarlo vacio significa
     * "no lo cambié", no "bórralo". Para borrarlo de verdad está `clear`.
     */
    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'group'            => ['required', 'string', 'max:60'],
            'settings'         => ['required', 'array', 'min:1'],
            'settings.*.key'   => ['required', 'string', 'max:120'],
            'settings.*.value' => ['nullable'],
        ]);

        $userId  = Auth::guard('api')->id();
        $updated = [];
        $skipped = [];

        foreach ($data['settings'] as $item) {
            $existing = PlatformSetting::where('group', $data['group'])
                ->where('key', $item['key'])
                ->first();

            $value = $item['value'] ?? null;

            if ($existing && $existing->is_secret && ($value === null || $value === '')) {
                $skipped[] = $item['key'];
                continue;
            }

            $this->settings->set($data['group'], $item['key'], $value, $userId);
            $updated[] = $item['key'];
        }

        return response()->json([
            'message'          => 'Configuración actualizada.',
            'updated'          => $updated,
            'skipped_secrets'  => $skipped,
            'settings'         => PlatformSetting::where('group', $data['group'])
                ->orderBy('key')
                ->get()
                ->map(fn (PlatformSetting $s) => $s->toPanelArray()),
        ]);
    }

    public function clear(Request $request): JsonResponse
    {
        $data = $request->validate([
            'group' => ['required', 'string'],
            'key'   => ['required', 'string'],
        ]);

        $this->settings->set($data['group'], $data['key'], null, Auth::guard('api')->id());

        return response()->json(['message' => 'Valor eliminado.']);
    }

    /**
     * Envio de prueba del canal de SMS.
     *
     * Sin esto, la unica forma de saber si las credenciales quedaron bien es
     * esperar a que un usuario real no reciba su codigo.
     */
    public function testSms(Request $request): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
        ]);

        $result = $this->sms->test($data['phone']);

        return response()->json($result, $result['ok'] ? 200 : 422);
    }
}
