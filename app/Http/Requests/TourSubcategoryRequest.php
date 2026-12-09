<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TourSubcategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug'       => filled($this->input('slug')) ? Str::slug($this->input('slug')) : null,
            'sort_order' => filled($this->input('sort_order')) ? $this->input('sort_order') : 0,
        ]);
    }

    public function rules(): array
    {
        $subcategory = $this->route('subcategory'); // null on create

        return [
            'tour_category_id' => 'required|exists:tour_categories,id',
            'name'             => 'required|string|max:255',
            'slug'             => ['nullable', 'string', 'max:255', Rule::unique('tour_subcategories', 'slug')->ignore($subcategory?->id)],
            'sort_order'       => 'required|integer|min:0|max:1000000',
            'status'           => 'nullable|boolean',
            'image'            => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:4096', // optional
            'remove_image'     => 'nullable|boolean',
        ];
    }

    public function attributes(): array
    {
        return ['tour_category_id' => 'category'];
    }

    public function messages(): array
    {
        return [
            'slug.unique' => 'This slug is already used by another subcategory.',
            'image.image' => 'The image must be a JPG, PNG, WEBP or GIF file.',
            'image.max'   => 'The image may not be larger than 4 MB.',
        ];
    }
}
