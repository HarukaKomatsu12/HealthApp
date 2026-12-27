<?php

namespace App\Http\Requests;

use App\Enums\CareType;
use App\Enums\LogType;
use App\Enums\MealType;
use App\Rules\OwnedSkincareItem;
use Illuminate\Validation\Rule;

class StoreDailyRecordRequest extends SaveDailyRecordRequest
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $skincare = $this->input('skincare', []);
        if (! is_array($skincare)) {
            return;
        }

        foreach ($skincare as $logType => $input) {
            if (! is_array($input)) {
                continue;
            }
            foreach (['skin_condition', 'memo', 'new_item_name'] as $field) {
                if (($input[$field] ?? null) === '') {
                    $skincare[$logType][$field] = null;
                }
            }
        }

        $this->merge(['skincare' => $skincare]);
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'meals' => ['nullable', 'array'],
            'meals.*.meal_type' => ['nullable', Rule::enum(MealType::class)],
            'meals.*.content' => ['nullable', 'string'],
            'skincare' => ['nullable', 'array'],
            'skincare.*.skin_condition' => ['nullable', 'integer', 'between:1,5'],
            'skincare.*.memo' => ['nullable', 'string'],
            'skincare.*.item_ids' => ['nullable', 'array'],
            'skincare.*.item_ids.*' => ['integer', new OwnedSkincareItem],
            'skincare.*.new_item_name' => ['nullable', 'string', 'max:255'],
            'skincare.*.new_item_care_type' => ['nullable', Rule::enum(CareType::class)],
        ]);
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $meals = $this->input('meals', []);
            if (is_array($meals)) {
                $seenLimitedTypes = [];

                foreach ($meals as $index => $meal) {
                    if (! is_array($meal)) {
                        continue;
                    }
                    $content = trim((string) ($meal['content'] ?? ''));
                    $mealTypeValue = (string) ($meal['meal_type'] ?? '');
                    if ($content !== '' && $mealTypeValue === '') {
                        $validator->errors()->add("meals.$index.meal_type", '食事の種類を選択してください。');
                    }

                    $mealType = MealType::tryFrom($mealTypeValue);
                    if ($content === '' || ! $mealType?->isLimitedToOnePerDay()) {
                        continue;
                    }

                    if (isset($seenLimitedTypes[$mealType->value])) {
                        $validator->errors()->add("meals.$index.meal_type", MealType::duplicateMessage());
                    } else {
                        $seenLimitedTypes[$mealType->value] = true;
                    }
                }
            }

            $skincare = $this->input('skincare', []);
            if (! is_array($skincare)) {
                $validator->errors()->add('skincare', 'スキンケアの時間帯が正しくありません。');

                return;
            }

            $allowed = array_map(fn (LogType $type) => $type->value, LogType::cases());
            foreach (array_keys($skincare) as $logType) {
                if (! in_array($logType, $allowed, true)) {
                    $validator->errors()->add('skincare', 'スキンケアの時間帯が正しくありません。');
                }
            }
        });
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'meals.*.meal_type.enum' => '食事の種類は朝食、昼食、夕食、間食、その他から選択してください。',
            'skincare.*.skin_condition.between' => '肌状態は1から5で選択してください。',
            'skincare.*.new_item_care_type.enum' => 'ケア区分は通常ケアまたはスペシャルケアを選択してください。',
        ]);
    }
}
