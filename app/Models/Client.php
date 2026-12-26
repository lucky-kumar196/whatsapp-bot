<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_name',
        'owner_phone',
        'shopify_domain',
        'shopify_access_token',
        'wa_phone_number_id',
        'wa_permanent_token',
        'wa_verify_token',
        'is_approved',
        'plan_name',
        'plan_expires_at',
        'expiry_alert_sent',
        'razorpay_order_id',
        'razorpay_payment_id',
        'payment_status',
    ];

    protected $hidden = [
        'shopify_access_token',
        'wa_permanent_token',
    ];

    protected function casts(): array
    {
        return [
            'is_approved' => 'boolean',
            'plan_expires_at' => 'datetime',
            'expiry_alert_sent' => 'boolean',
        ];
    }

    public function isPlanActive(): bool
    {
        return $this->is_approved
            && $this->plan_expires_at !== null
            && $this->plan_expires_at->isFuture();
    }

    public function isPlanExpired(): bool
    {
        return $this->plan_expires_at !== null && !$this->plan_expires_at->isFuture();
    }
}
