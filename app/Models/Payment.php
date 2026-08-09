<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Support\Str;

class Payment extends Model
{
    use HasFactory, HasUuids;
 
    protected $table = 'payments';
    protected $primaryKey = 'payment_id';
    public $incrementing = false;
    protected $keyType = 'string';
    // Constantes para la tarifa de Wompi (2.65% + $700)
    const WOMPI_PERCENTAGE = 0.0265;
    const WOMPI_FIXED_FEE_CENTS = 70000; // $700 COP en centavos

    protected $fillable = [
        'reference',
        'wompi_transaction_id',
        'status',

        // Montos
        'subtotal_in_cents',
        'discount_in_cents',
        'tax_in_cents',
        'total_in_cents',

        // Descuento
        'discount_value',

        // Fees
        'payment_gateway_fee_in_cents',
        'net_received_in_cents',

        // Contexto
        'currency',
        'plan_id',
        'plan_snapshot',
        'number_of_months',
        'customer_email',

        // Auditoría
        'raw_response',
        'finalized_at',
    ];

    protected $casts = [
        'subtotal_in_cents' => 'integer',
        'discount_in_cents' => 'integer',
        'tax_in_cents' => 'integer',
        'total_in_cents' => 'integer',
        'payment_gateway_fee_in_cents' => 'integer',
        'net_received_in_cents' => 'integer',
        'discount_value' => 'integer',
        'number_of_months' => 'integer',

        'plan_snapshot' => 'array',
        'raw_response' => 'array',
        'finalized_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | Helpers de estado
    |--------------------------------------------------------------------------
    */

    public function isFinal(): bool
    {
        return in_array($this->status, [
            'APPROVED',
            'DECLINED',
            'VOIDED',
            'ERROR',
            'EXPIRED',
        ]);
    }

    public function isApproved(): bool
    {
        return $this->status === 'APPROVED';
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers financieros (clave para auditoría)
    |--------------------------------------------------------------------------
    */

    public function calculateTotal(): int
    {
        return $this->subtotal_in_cents
            - $this->discount_in_cents
            + $this->tax_in_cents;
    }

    public function calculateNetReceived(): ?int
    {
        if (is_null($this->payment_gateway_fee_in_cents)) {
            return null;
        }

        return $this->total_in_cents - $this->payment_gateway_fee_in_cents;
    }

    public function getFormattedTotalAttribute(): string
    {
        return number_format($this->total_in_cents / 100, 2);
    }

    public function calculateWompiFee(int $totalAmountCents): int
    {
        // (Monto * 2.65%) + 700 pesos
        $variableFee = $totalAmountCents * self::WOMPI_PERCENTAGE;
        return (int) ($variableFee + self::WOMPI_FIXED_FEE_CENTS);
    }
    /*
    |--------------------------------------------------------------------------
    | Boot
    |--------------------------------------------------------------------------
    */

    protected static function booted()
    {
        static::creating(function ($payment) {
            if (empty($payment->payment_id)) {
                $payment->payment_id = (string) Str::uuid();
            }

            // Seguridad contable:
            // recalcula total antes de guardar si no viene seteado
            if (empty($payment->total_in_cents)) {
                $payment->total_in_cents = $payment->calculateTotal();
            }

            if (!empty($payment->payment_gateway_fee_in_cents)) {
                $payment->net_received_in_cents = $payment->calculateNetReceived();
            }
        });
        static::updating(function ($payment) {
        if ($payment->isDirty('payment_gateway_fee_in_cents')) {
            $payment->net_received_in_cents = $payment->calculateNetReceived();
        }
    });
    }

   
}
