<?php

namespace App\Http\Requests;

use App\Enums\MealType;
use App\Models\DailyRecord;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMealRequest extends FormRequest
{
    public function authorize(): bool
    {
        $record = $this->route('dailyRecord');

        if ($record instanceof DailyRecord && $record->user_id !== $this->user()?->id) {
            abort(404);
        }

        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('content') === '') {
            $this->merge(['content' => null]);
        }
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'meal_type' => ['required', Rule::enum(MealType::class)],
            'content' => ['nullable', 'string'],
        ];
    }

    public function attributes(): array
    {
        return [
            'meal_type' => '食事の種類',
            'content' => '食事内容',
        ];
    }

    public function messages(): array
    {
        return [
            'meal_type.enum' => '食事の種類は朝食、昼食、夕食、間食、その他から選択してください。',
        ];
    }
}
