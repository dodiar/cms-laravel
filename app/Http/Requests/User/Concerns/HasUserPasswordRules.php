<?php

namespace App\Http\Requests\User\Concerns;

use Closure;
use Illuminate\Validation\Rules\Password;

trait HasUserPasswordRules
{
    /**
     * Validate password minimum length and bcrypt 72-byte limit.
     *
     * @return array<int, mixed>
     */
    protected function passwordRules(bool $required, bool $confirmed = false): array
    {
        $rules = [
            $required ? 'required' : 'nullable',
            'string',
            Password::min(8),
            function (string $attribute, mixed $value, Closure $fail): void {
                if (is_string($value) && strlen($value) > 72) {
                    $fail('Password tidak boleh lebih dari 72 byte.');
                }
            },
        ];

        if ($confirmed) {
            $rules[] = 'confirmed';
        }

        return $rules;
    }
}
