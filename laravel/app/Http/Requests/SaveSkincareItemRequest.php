<?php

namespace App\Http\Requests;

use App\Enums\CareType;
use App\Models\SkincareItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveSkincareItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $item = $this->route('skincareItem');

        if ($item instanceof SkincareItem && $item->user_id !== $this->user()?->id) {
            abort(404);
        }

        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        foreach (['brand', 'category'] as $field) {
            if ($this->input($field) === '') {
                $this->merge([$field => null]);
            }
        }
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'item_name' => ['required', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'care_type' => ['required', Rule::enum(CareType::class)],
        ];
    }

    public function attributes(): array
    {
        return [
            'item_name' => '商品名',
            'brand' => 'ブランド名',
            'category' => 'カテゴリ',
            'care_type' => 'ケア区分',
        ];
    }

    public function messages(): array
    {
        return [
            'item_name.required' => '商品名を入力してください。',
            'care_type.enum' => 'ケア区分は通常ケアまたはスペシャルケアを選択してください。',
        ];
    }
}
