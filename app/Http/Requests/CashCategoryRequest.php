<?php

namespace App\Http\Requests;

use App\Models\CashCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CashCategoryRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'group' => ['required', Rule::in(array_keys(CashCategory::manualGroups()))],
            'name' => ['required', 'string', 'max:100',
                Rule::unique('cash_categories', 'name')->where('group', $this->input('group'))->ignore($this->route('cash_category'))],
        ];
    }
}
