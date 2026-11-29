<?php

declare(strict_types=1);

namespace App\Modules\CallEvent\Http\Requests;

use App\Modules\CallEvent\Enums\CallEventTypeEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CallEventQueryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'call_id' => ['nullable', 'string', 'max:255'],
            'caller_number' => ['nullable', 'string', 'regex:/^\+?[0-9]{10,15}$/'],
            'callee_number' => ['nullable', 'string', 'regex:/^\+?[0-9]{10,15}$/'],
            'event_type' => ['nullable', 'string', Rule::in(CallEventTypeEnum::values())],
            'date_from' => ['nullable', 'integer', 'min:0'],
            'date_to' => ['nullable', 'integer', 'min:0', 'gte:date_from'],
            'min_duration' => ['nullable', 'integer', 'min:0'],
            'max_duration' => ['nullable', 'integer', 'min:0', 'gte:min_duration'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
            'sort_by' => ['nullable', 'string', Rule::in(['created_at', 'call_id', 'event_type'])],
            'sort_order' => ['nullable', 'string', Rule::in(['asc', 'desc'])],
        ];
    }

    public function messages(): array
    {
        return [
            'call_id.string' => 'Call ID must be a string.',
            'call_id.max' => 'Call ID must not exceed 255 characters.',
            'caller_number.regex' => 'Caller number must be a valid phone number.',
            'callee_number.regex' => 'Callee number must be a valid phone number.',
            'event_type.in' => 'Invalid event type. Allowed values: '.implode(', ', CallEventTypeEnum::values()),
            'date_from.integer' => 'Date from must be a Unix timestamp.',
            'date_to.integer' => 'Date to must be a Unix timestamp.',
            'date_to.gte' => 'Date to must be greater than or equal to date from.',
            'min_duration.integer' => 'Min duration must be an integer.',
            'max_duration.integer' => 'Max duration must be an integer.',
            'max_duration.gte' => 'Max duration must be greater than or equal to min duration.',
            'per_page.integer' => 'Per page must be an integer.',
            'per_page.min' => 'Per page must be at least 1.',
            'per_page.max' => 'Per page must not exceed 100.',
            'page.integer' => 'Page must be an integer.',
            'page.min' => 'Page must be at least 1.',
            'sort_by.in' => 'Sort by must be one of: created_at, call_id, event_type.',
            'sort_order.in' => 'Sort order must be asc or desc.',
        ];
    }
}
