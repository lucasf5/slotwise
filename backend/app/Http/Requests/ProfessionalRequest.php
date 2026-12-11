<?php

namespace App\Http\Requests;

use App\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class ProfessionalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-catalog') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'is_active' => ['sometimes', 'boolean'],
            'service_ids' => ['present', 'array'],
            'service_ids.*' => [
                'integer', 'distinct',
                Rule::exists('services', 'id')->where('tenant_id', app(TenantContext::class)->id()),
            ],
            'availability' => ['present', 'array', 'max:50'],
            'availability.*.weekday' => ['required', 'integer', 'between:0,6'],
            'availability.*.starts_at' => ['required', 'date_format:H:i'],
            'availability.*.ends_at' => ['required', 'date_format:H:i', 'after:availability.*.starts_at'],
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $windows = collect($this->input('availability', []))->groupBy('weekday');

                foreach ($windows as $weekday => $dayWindows) {
                    $sorted = $dayWindows->sortBy('starts_at')->values();

                    for ($i = 1; $i < $sorted->count(); $i++) {
                        if ($sorted[$i]['starts_at'] < $sorted[$i - 1]['ends_at']) {
                            $validator->errors()->add('availability', "Availability windows overlap on weekday {$weekday}.");

                            return;
                        }
                    }
                }
            },
        ];
    }
}
