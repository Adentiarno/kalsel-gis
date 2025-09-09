<?php

namespace App\Http\Requests\Spot;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreSpotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required','string','max:255', 'unique:spots,name'],
            'slug' => ['nullable','string','max:255', 'unique:spots,slug'],
            'image_path' => ['nullable','image','mimes:png,jpg,jpeg,webp','max:5120'],
            'lat' => ['required','numeric','between:-90,90'],
            'lng' => ['required','numeric','between:-180,180'],
            'category_id' => ['required','exists:categories,id'],
            'description' => ['required','string'],
        ];
    }

    protected function prepareForValidation()
    {
        $this->merge([
            'slug' => $this->slug ?: Str::slug((string) $this->name),
        ]);
    }
}
