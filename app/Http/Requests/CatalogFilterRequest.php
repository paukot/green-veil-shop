<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Services\ProductCatalogService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CatalogFilterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * Facets take a comma-separated slug list under one URL name each.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'brands' => ['nullable', 'string', 'max:255'],
            'skin_types' => ['nullable', 'string', 'max:255'],
            'hair_types' => ['nullable', 'string', 'max:255'],
            'effects' => ['nullable', 'string', 'max:255'],
            'ingredients' => ['nullable', 'string', 'max:255'],
            'claims' => ['nullable', 'string', 'max:255'],
            'classifications' => ['nullable', 'string', 'max:255'],
            'formula_types' => ['nullable', 'string', 'max:255'],
            'genders' => ['nullable', 'string', 'max:100'],
            'spf' => ['nullable', 'string', 'max:50'],
            'manufactured_in' => ['nullable', 'string', 'max:255'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'in_stock' => ['nullable'],
            'min_rating' => ['nullable', 'integer', 'between:1,5'],
            'sort' => ['nullable', 'string', Rule::in(ProductCatalogService::SORTS)],
        ];
    }

    /**
     * Return filters for ProductCatalogService query building.
     *
     * @return array<string, mixed>
     */
    public function toQueryFilters(): array
    {
        return $this->validated();
    }

    /**
     * Return normalized filter state payload for Inertia view.
     *
     * @return array<string, mixed>
     */
    public function toInertiaFilters(bool $includeCategory = false): array
    {
        $filters = [
            'q' => (string) $this->query('q', ''),
            'brands' => (string) $this->query('brands', ''),
            'skin_types' => (string) $this->query('skin_types', ''),
            'hair_types' => (string) $this->query('hair_types', ''),
            'effects' => (string) $this->query('effects', ''),
            'ingredients' => (string) $this->query('ingredients', ''),
            'claims' => (string) $this->query('claims', ''),
            'classifications' => (string) $this->query('classifications', ''),
            'formula_types' => (string) $this->query('formula_types', ''),
            'genders' => (string) $this->query('genders', ''),
            'spf' => (string) $this->query('spf', ''),
            'manufactured_in' => (string) $this->query('manufactured_in', ''),
            'min_price' => $this->query('min_price'),
            'max_price' => $this->query('max_price'),
            'in_stock' => $this->boolean('in_stock'),
            'min_rating' => $this->filled('min_rating') ? $this->integer('min_rating') : null,
            'sort' => (string) $this->query('sort', 'featured'),
        ];

        if ($includeCategory) {
            $filters['category'] = (string) $this->query('category', '');
        }

        return $filters;
    }
}
