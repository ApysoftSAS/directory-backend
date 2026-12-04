<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class PlatformSetting extends Model
{
    use HasUuids;

    protected $table = 'platform_settings';

    protected $primaryKey = 'platform_setting_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'platform_setting_id',
        'group',
        'key',
        'value',
        'type',
        'is_encrypted',
        'is_secret',
        'label',
        'description',
        'updated_by',
    ];

    protected $casts = [
        'is_encrypted' => 'boolean',
        'is_secret'    => 'boolean',
    ];

    /**
     * Valor ya descifrado y convertido al tipo declarado.
     */
    public function typedValue(): mixed
    {
        $raw = $this->value;

        if ($raw === null) {
            return null;
        }

        if ($this->is_encrypted) {
            try {
                $raw = Crypt::decryptString($raw);
            } catch (\Throwable $e) {
                // Ocurre si cambio la APP_KEY despues de guardar el valor.
                // Devolver null es preferible a exponer texto cifrado como si
                // fuera la credencial.
                return null;
            }
        }

        return match ($this->type) {
            'integer' => (int) $raw,
            'boolean' => filter_var($raw, FILTER_VALIDATE_BOOLEAN),
            'json'    => json_decode($raw, true),
            default   => $raw,
        };
    }

    public function setTypedValue(mixed $value): void
    {
        if ($value === null) {
            $this->value = null;

            return;
        }

        $raw = match ($this->type) {
            'boolean' => $value ? '1' : '0',
            'json'    => is_string($value) ? $value : json_encode($value),
            default   => (string) $value,
        };

        $this->value = $this->is_encrypted ? Crypt::encryptString($raw) : $raw;
    }

    /**
     * Representacion segura para el panel: los valores secretos no se
     * devuelven nunca, solo se informa si estan configurados.
     *
     * @return array<string, mixed>
     */
    public function toPanelArray(): array
    {
        return [
            'platform_setting_id' => $this->platform_setting_id,
            'group'       => $this->group,
            'key'         => $this->key,
            'type'        => $this->type,
            'label'       => $this->label,
            'description' => $this->description,
            'is_secret'   => $this->is_secret,
            'is_set'      => $this->value !== null && $this->value !== '',
            'value'       => $this->is_secret ? null : $this->typedValue(),
            'updated_at'  => $this->updated_at,
        ];
    }
}
