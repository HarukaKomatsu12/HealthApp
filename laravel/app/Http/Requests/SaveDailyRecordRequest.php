<?php

namespace App\Http\Requests;

use App\Models\DailyRecord;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveDailyRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        $record = $this->dailyRecord();

        if ($record instanceof DailyRecord && $record->user_id !== $this->user()?->id) {
            abort(404);
        }

        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('sleep_hours') === '') {
            $this->merge(['sleep_hours' => null]);
        }

        if ($this->input('memo') === '') {
            $this->merge(['memo' => null]);
        }

        foreach (['active_calories_kcal', 'mood'] as $field) {
            if ($this->input($field) === '' || $this->input($field) === null) {
                $this->merge([$field => null]);
            }
        }
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $record = $this->dailyRecord();
        $recordId = $record instanceof DailyRecord ? $record->id : null;

        return [
            'record_date' => [
                'required',
                'date',
                Rule::unique('daily_records', 'record_date')
                    ->where(fn ($query) => $query->where('user_id', $this->user()->id))
                    ->ignore($recordId),
            ],
            'sleep_hours' => ['nullable', 'numeric', 'between:0,24', 'decimal:0,1'],
            'active_calories_kcal' => ['nullable', 'integer', 'min:0'],
            'mood' => ['nullable', 'integer', 'between:1,5'],
            'memo' => ['nullable', 'string'],
        ];
    }

    public function attributes(): array
    {
        return [
            'record_date' => '記録日',
            'sleep_hours' => '睡眠時間',
            'active_calories_kcal' => '活動カロリー',
            'mood' => '気分',
            'memo' => 'メモ',
        ];
    }

    public function messages(): array
    {
        return [
            'record_date.unique' => 'この日付の記録はすでにあります。',
            'sleep_hours.between' => '睡眠時間は0から24の間で入力してください。',
            'sleep_hours.decimal' => '睡眠時間は小数第1位までで入力してください。',
            'mood.between' => '気分は1から5で選択してください。',
            'active_calories_kcal.integer' => '活動カロリーは整数で入力してください。',
            'active_calories_kcal.min' => '活動カロリーは0以上で入力してください。',
        ];
    }

    private function dailyRecord(): mixed
    {
        return $this->route('dailyRecord') ?? $this->route('daily_record');
    }
}
