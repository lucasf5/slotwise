<?php

namespace App\Http\Requests;

use App\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SlotsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $tenantId = app(TenantContext::class)->id();
        $windowDays = config('slotwise.scheduling.booking_window_days');

        return [
            'service_id' => ['required', 'integer', Rule::exists('services', 'id')->where('tenant_id', $tenantId)->where('is_active', true)],
            'professional_id' => ['required', 'integer', Rule::exists('professionals', 'id')->where('tenant_id', $tenantId)->where('is_active', true)],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:yesterday', "before:+{$windowDays} days"],
        ];
    }
}
