<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CatalogFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer', 'exists:category,id_category'],
            'location' => ['nullable', 'integer', 'exists:location,id_location'],
            'from' => ['nullable', 'date', 'after_or_equal:today', 'required_with:until'],
            'until' => ['nullable', 'date', 'after_or_equal:from', 'required_with:from'],
            'sort' => ['nullable', 'string', 'in:price_asc,price_desc,name'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function attributes(): array
    {
        return [
            'q' => 'pesquisa',
            'category' => 'categoria',
            'location' => 'armazém',
            'from' => 'data de início',
            'until' => 'data de fim',
            'sort' => 'ordenação',
        ];
    }

    public function messages(): array
    {
        return [
            'from.after_or_equal' => 'A data de início deve ser igual ou posterior a hoje.',
            'from.required_with' => 'Indique também a data de início para filtrar por período.',
            'until.after_or_equal' => 'A data de fim deve ser igual ou posterior à data de início.',
            'until.required_with' => 'Indique também a data de fim para filtrar por período.',
            'category.exists' => 'A categoria selecionada não existe.',
            'location.exists' => 'O armazém selecionado não existe.',
            'sort.in' => 'A opção de ordenação selecionada não é válida.',
        ];
    }
}
