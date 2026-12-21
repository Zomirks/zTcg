<?php

namespace App\Http\Requests;

use App\Models\Set;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSetRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Set::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tcg_id' => ['required', 'exists:tcgs,id'],
            'name' => ['required', 'string'],
            'code' => ['required', 'string',
                Rule::unique('sets', 'code')->where('tcg_id', $this->input('tcg_id'))],
            'print_code' => ['nullable', 'string'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'description' => ['nullable', 'string'],
            'series' => ['nullable', 'string'],
            'total_cards' => ['nullable', 'numeric', 'min:1'],
            'release_date' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'tcg_id.required' => 'Veuillez sélectionner une licence.',
            'tcg_id.exists' => 'Cette licence de TCG n\'existe pas.',
            'code.unique' => 'Ce code existe déjà pour cette licence.',
        ];
    }
}
