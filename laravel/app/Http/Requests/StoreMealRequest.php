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
        $record = $this->route('dailyRecord');
        $recordId = $record instanceof DailyRecord ? $record->id : null;
        $mealType = MealType::tryFrom((string) $this->input('meal_type'));

        $mealTypeRules = ['required', Rule::enum(MealType::class)];

        if ($mealType?->isLimitedToOnePerDay()) {
            $mealTypeRules[] = Rule::unique('meals', 'meal_type')
                ->where(fn ($query) => $query->where('daily_record_id', $recordId));
        }

        return [
            'meal_type' => $mealTypeRules,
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
            'meal_type.unique' => MealType::duplicateMessage(),
        ];
    }
}
