<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TourCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Normalise the slug (blank = generate from the name) and default the sort order. */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug'       => filled($this->input('slug')) ? Str::slug($this->input('slug')) : null,
            'sort_order' => filled($this->input('sort_order')) ? $this->input('sort_order') : 0,
        ]);
    }

    public function rules(): array
    {
        $category = $this->route('category'); // null on create

        return [
            'name'              => 'required|string|max:255',
            'slug'              => ['nullable', 'string', 'max:255', Rule::unique('tour_categories', 'slug')->ignore($category?->id)],
            'short_description' => 'nullable|string|max:500',
            'sort_order'        => 'required|integer|min:0|max:1000000',
            'status'            => 'nullable|boolean',
            'image'             => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:4096',
            'remove_image'      => 'nullable|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'slug.unique' => 'This slug is already used by another category.',
            'image.image' => 'The image must be a JPG, PNG, WEBP or GIF file.',
            'image.max'   => 'The image may not be larger than 4 MB.',
        ];
    }
}
