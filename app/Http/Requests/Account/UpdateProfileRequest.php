<?php

declare(strict_types=1);

namespace App\Http\Requests\Account;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()?->id),
            ],
            'current_password' => [
                Rule::requiredIf(fn (): bool => $this->isChangingEmail()),
                'nullable',
                'string',
                'current_password',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.required' => 'Confirm your current password to change your email address.',
        ];
    }

    /** Changing the sign-in email needs the current password, so a hijacked session cannot take over the account. */
    private function isChangingEmail(): bool
    {
        $email = $this->input('email');

        return is_string($email)
            && $this->user() !== null
            && strtolower(trim($email)) !== strtolower((string) $this->user()->email);
    }
}
