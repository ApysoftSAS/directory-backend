<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class NotificationTemplate extends Model
{
    use HasUuids;

    protected $table = 'notification_templates';
    protected $primaryKey = 'notification_template_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'notification_template_id', 'name', 'slug', 'purpose', 'subject',
        'body_push', 'body_email', 'variables', 'active', 'created_by',
    ];

    protected $casts = ['variables' => 'array', 'active' => 'boolean'];

    public function render(array $vars, string $field = 'body_push'): string
    {
        $body = $this->{$field} ?? $this->body_push;

        foreach ($vars as $key => $value) {
            $body = str_replace("{{{$key}}}", (string) $value, $body);
        }

        return $body;
    }
}
