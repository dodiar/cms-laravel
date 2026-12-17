<?php

namespace App\Http\Requests\User;

use App\Enums\UserRole;
use App\Http\Requests\User\Concerns\HasUserPasswordRules;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    use HasUserPasswordRules;

    private ?User $resolvedUser = null;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        if (! ($this->user()?->can('viewAny', User::class) ?? false)) {
            return false;
        }

        $this->resolvedUser = User::findOrFail($this->route('id'));

        return $this->user()?->can('update', $this->resolvedUser) ?? false;
    }

    /**
     * Normalize email before validation when provided as a string.
     */
    protected function prepareForValidation(): void
    {
        $email = $this->input('email');

        if (is_string($email)) {
            $this->merge([
                'email' => Str::lower(trim($email)),
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $userId = $this->resolvedUser?->id ?? (int) $this->route('id');

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => [
                'sometimes',
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'password' => $this->passwordRules(
                required: false,
                confirmed: ! $this->is('api/*')
            ),
            'role' => ['sometimes', 'required', Rule::enum(UserRole::class)],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
