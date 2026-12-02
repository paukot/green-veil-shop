<?php

declare(strict_types=1);

namespace App\Http\Requests\Review;

use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Whether the customer may review the product at all is checked by the action, which knows
 * their orders; this only validates what they wrote.
 */
class StoreReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof User;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'title' => is_string($this->title) ? trim($this->title) : $this->title,
            'body' => is_string($this->body) ? trim($this->body) : $this->body,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:'.Review::MIN_RATING.','.Review::MAX_RATING],
            'title' => ['nullable', 'string', 'max:120'],
            'body' => ['required', 'string', 'min:20', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rating.required' => 'Choose a star rating.',
            'body.min' => 'Tell us a little more: at least 20 characters.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'headline',
            'body' => 'review',
        ];
    }

    /**
     * @return array{rating: int, title: string|null, body: string}
     */
    public function reviewData(): array
    {
        return [
            'rating' => $this->integer('rating'),
            'title' => $this->string('title')->toString() ?: null,
            'body' => $this->string('body')->toString(),
        ];
    }
}
