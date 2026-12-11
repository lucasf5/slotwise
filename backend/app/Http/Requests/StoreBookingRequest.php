<?php

namespace App\Http\Requests;

use App\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreBookingRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $tenantId = app(TenantContext::class)->id();
        $windowDays = config('slotwise.scheduling.booking_window_days');

        return [
            'service_id' => ['required', 'integer', Rule::exists('services', 'id')->where('tenant_id', $tenantId)->where('is_active', true)],
            'professional_id' => ['required', 'integer', Rule::exists('professionals', 'id')->where('tenant_id', $tenantId)->where('is_active', true)],
            'starts_at' => ['required', 'date', 'after:now', "before:+{$windowDays} days"],
            'customer.name' => ['required', 'string', 'max:120'],
            'customer.email' => ['required', 'email:rfc', 'max:255'],
            'customer.phone' => ['required', 'string', 'regex:/^\+?[1-9]\d{9,14}$/'],
        ];
    }
}
