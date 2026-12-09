<?php

namespace App\Http\Requests;

use App\Enums\LogType;
use App\Models\DailyRecord;
use App\Models\SkincareLog;
use App\Rules\OwnedSkincareItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveSkincareLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        $record = $this->route('dailyRecord');
        $log = $this->route('skincareLog');

        if ($record instanceof DailyRecord && $record->user_id !== $this->user()?->id) {
            abort(404);
        }

        if ($log instanceof SkincareLog && (! $record instanceof DailyRecord || $log->daily_record_id !== $record->id)) {
            abort(404);
        }

        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('skin_condition') === '') {
            $this->merge(['skin_condition' => null]);
        }

        if ($this->input('memo') === '') {
            $this->merge(['memo' => null]);
        }
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $record = $this->route('dailyRecord');
        $log = $this->route('skincareLog');
        $logId = $log instanceof SkincareLog ? $log->id : null;
        $recordId = $record instanceof DailyRecord ? $record->id : null;

        return [
            'log_type' => [
                'required',
                Rule::enum(LogType::class),
                Rule::unique('skincare_logs', 'log_type')
                    ->where(fn ($query) => $query->where('daily_record_id', $recordId))
                    ->ignore($logId),
            ],
            'skin_condition' => ['nullable', 'integer', 'between:1,5'],
            'memo' => ['nullable', 'string'],
            'item_ids' => ['nullable', 'array'],
            'item_ids.*' => ['integer', new OwnedSkincareItem($this->alreadySelectedIds())],
        ];
    }

    public function attributes(): array
    {
        return [
            'log_type' => '時間帯',
            'skin_condition' => '肌状態',
            'memo' => 'メモ',
            'item_ids' => '使用した用品',
            'item_ids.*' => '使用した用品',
        ];
    }

    public function messages(): array
    {
        return [
            'log_type.unique' => 'この時間帯のスキンケアはすでに記録されています。',
            'log_type.enum' => '時間帯は朝または夜を選択してください。',
            'skin_condition.between' => '肌状態は1から5で選択してください。',
        ];
    }

    /**
     * @return array<int, int>
     */
    private function alreadySelectedIds(): array
    {
        $log = $this->route('skincareLog');
        if (! $log instanceof SkincareLog) {
            return [];
        }

        return $log->items()->pluck('skincare_items.id')->map(fn ($id) => (int) $id)->all();
    }
}
