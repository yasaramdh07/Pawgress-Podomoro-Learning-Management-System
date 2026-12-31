<?php

namespace App\Http\Requests\Notifications;

use App\Models\PushSubscription;
use App\Services\Notifications\PushEndpointValidator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePushSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('content_encoding') && $this->has('contentEncoding')) {
            $this->merge([
                'content_encoding' => $this->input('contentEncoding'),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'endpoint' => ['required', 'string', 'max:2048'],
            'keys' => ['required', 'array'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'content_encoding' => ['nullable', 'string', Rule::in(PushSubscription::ALLOWED_ENCODINGS)],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $allowedSuffixes = (array) config('pawgress.push.allowed_host_suffixes', []);
                $endpointError = PushEndpointValidator::validateEndpoint(
                    (string) $this->input('endpoint', ''),
                    $allowedSuffixes
                );

                if ($endpointError !== null) {
                    $validator->errors()->add('endpoint', $endpointError);
                }

                $keyErrors = PushEndpointValidator::validateKeys(
                    (string) $this->input('keys.p256dh', ''),
                    (string) $this->input('keys.auth', '')
                );

                foreach ($keyErrors as $field => $message) {
                    $validator->errors()->add($field, $message);
                }
            },
        ];
    }
}
