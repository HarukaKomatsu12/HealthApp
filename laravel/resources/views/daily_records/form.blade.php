@extends('layouts.dashboard')

@php
    $isEdit = $record !== null;
    $pageTitle = $isEdit ? '記録の編集' : '記録の登録';
@endphp

@section('title', $pageTitle)
@section('header-title', $pageTitle)

@section('content')
<div class="py-8">
    <div class="max-w-3xl mx-auto px-4">
        <div class="mb-6">
            <a href="{{ $isEdit ? route('daily-records.show', $record) : route('daily-records.index') }}" class="text-blue-600 hover:text-blue-800 font-medium">
                戻る
            </a>
        </div>

        @if($errors->any())
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="bg-white rounded-2xl shadow p-8">
            <h2 class="text-2xl font-semibold text-gray-800 mb-6">{{ $pageTitle }}</h2>

            <form method="POST"
                  action="{{ $isEdit ? route('daily-records.update', $record) : route('daily-records.store') }}"
                  class="space-y-5">
                @csrf
                @if($isEdit)
                    @method('PUT')
                @endif

                <div>
                    <label for="record_date" class="block text-sm font-semibold text-gray-700 mb-2">記録日</label>
                    <input id="record_date" name="record_date" type="date" required
                           value="{{ old('record_date', $record?->record_date?->format('Y-m-d')) }}"
                           class="w-full border border-gray-300 rounded-lg px-4 py-3">
                </div>

                <div>
                    <label for="sleep_hours" class="block text-sm font-semibold text-gray-700 mb-2">睡眠時間（時間）</label>
                    <input id="sleep_hours" name="sleep_hours" type="number" min="0" max="24" step="0.1"
                           value="{{ old('sleep_hours', $record?->sleep_hours) }}"
                           class="w-full border border-gray-300 rounded-lg px-4 py-3"
                           placeholder="例: 7.5">
                </div>

                <div>
                    <label for="active_calories_kcal" class="block text-sm font-semibold text-gray-700 mb-2">活動カロリー（kcal）</label>
                    <input id="active_calories_kcal" name="active_calories_kcal" type="number" min="0" step="1"
                           value="{{ old('active_calories_kcal', $record?->active_calories_kcal) }}"
                           class="w-full border border-gray-300 rounded-lg px-4 py-3"
                           placeholder="未入力で保存できます">
                </div>

                <div>
                    <label for="mood" class="block text-sm font-semibold text-gray-700 mb-2">気分</label>
                    <select id="mood" name="mood" class="w-full border border-gray-300 rounded-lg px-4 py-3">
                        <option value="">未入力</option>
                        @foreach(\App\Models\DailyRecord::MOODS as $value => $label)
                            <option value="{{ $value }}" @selected((string) old('mood', $record?->mood) === (string) $value)>{{ $value }} {{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="memo" class="block text-sm font-semibold text-gray-700 mb-2">メモ</label>
                    <textarea id="memo" name="memo" rows="4"
                              class="w-full border border-gray-300 rounded-lg px-4 py-3">{{ old('memo', $record?->memo) }}</textarea>
                </div>

                @unless($isEdit)
                    @php
                        $mealRows = old('meals', [
                            ['meal_type' => 'breakfast', 'content' => ''],
                            ['meal_type' => 'lunch', 'content' => ''],
                            ['meal_type' => 'dinner', 'content' => ''],
                        ]);
                        $skincareItems = $items ?? collect();
                    @endphp

                    <div class="border-t pt-5">
                        <h3 class="text-lg font-semibold text-gray-800 mb-1">食事</h3>
                        <p class="text-sm text-gray-500 mb-3">食べたものを書いた行だけ保存します。空欄の行は記録されません。朝食・昼食・夕食・間食は1日に1件までです。その他は複数登録できます。</p>
                        <div id="meal-rows" class="space-y-3">
                            @foreach($mealRows as $index => $meal)
                                <div class="meal-row grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <select name="meals[{{ $index }}][meal_type]" class="border border-gray-300 rounded-lg px-3 py-2">
                                        @foreach(\App\Enums\MealType::cases() as $type)
                                            <option value="{{ $type->value }}" @selected(($meal['meal_type'] ?? '') === $type->value)>{{ $type->label() }}</option>
                                        @endforeach
                                    </select>
                                    <input name="meals[{{ $index }}][content]" value="{{ $meal['content'] ?? '' }}" placeholder="食べたもの" class="sm:col-span-2 border border-gray-300 rounded-lg px-3 py-2">
                                </div>
                            @endforeach
                        </div>
                        <button type="button" id="add-meal-row" class="mt-3 text-blue-600 hover:underline text-sm font-medium">食事の欄を追加</button>
                    </div>

                    <div class="border-t pt-5 space-y-6">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800 mb-1">スキンケア</h3>
                            <p class="text-sm text-gray-500">実施した朝・夜だけ入力してください。未入力の時間帯は記録されません。</p>
                        </div>
                        @foreach(\App\Enums\LogType::cases() as $logType)
                            @php
                                $oldSkin = old('skincare.'.$logType->value.'.skin_condition');
                                $selectedItemIds = collect(old('skincare.'.$logType->value.'.item_ids', []))->map(fn ($id) => (int) $id);
                            @endphp
                            <fieldset class="border rounded-xl p-4">
                                <legend class="px-2 text-sm font-semibold text-gray-800">{{ $logType->label() }}のスキンケア</legend>
                                <div class="space-y-4">
                                    <div>
                                        <label class="block text-sm font-semibold text-gray-700 mb-2">肌状態</label>
                                        <select name="skincare[{{ $logType->value }}][skin_condition]" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                                            <option value="">未入力</option>
                                            @foreach(\App\Models\SkincareLog::SKIN_CONDITIONS as $value => $label)
                                                <option value="{{ $value }}" @selected((string) $oldSkin === (string) $value)>{{ $value }} {{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-semibold text-gray-700 mb-2">メモ</label>
                                        <textarea name="skincare[{{ $logType->value }}][memo]" rows="2" class="w-full border border-gray-300 rounded-lg px-3 py-2">{{ old('skincare.'.$logType->value.'.memo') }}</textarea>
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-gray-700 mb-2">使用した用品</p>
                                        @foreach(\App\Enums\CareType::cases() as $careType)
                                            @php $group = $skincareItems->filter(fn ($item) => $item->care_type === $careType); @endphp
                                            @if($group->isNotEmpty())
                                            <p class="text-sm text-gray-500 mt-2 mb-1">{{ $careType->label() }}</p>
                                            <div class="space-y-2">
                                                @foreach($group as $item)
                                                    <label class="flex items-start gap-2 text-sm text-gray-800">
                                                        <input type="checkbox" name="skincare[{{ $logType->value }}][item_ids][]" value="{{ $item->id }}" @checked($selectedItemIds->contains($item->id)) class="mt-1">
                                                        <span>{{ $item->item_name }}@if($item->brand) <span class="text-gray-500">（{{ $item->brand }}）</span>@endif</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                            @endif
                                        @endforeach
                                        @if($skincareItems->isEmpty())
                                            <p class="text-sm text-gray-500">登録済みの用品はまだありません。</p>
                                        @endif
                                        <div class="mt-3 grid grid-cols-1 sm:grid-cols-3 gap-3">
                                            <input name="skincare[{{ $logType->value }}][new_item_name]" value="{{ old('skincare.'.$logType->value.'.new_item_name') }}" placeholder="新しい用品名" class="sm:col-span-2 border border-gray-300 rounded-lg px-3 py-2">
                                            <select name="skincare[{{ $logType->value }}][new_item_care_type]" class="border border-gray-300 rounded-lg px-3 py-2">
                                                @foreach(\App\Enums\CareType::cases() as $careType)
                                                    <option value="{{ $careType->value }}" @selected(old('skincare.'.$logType->value.'.new_item_care_type', 'regular') === $careType->value)>{{ $careType->label() }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </fieldset>
                        @endforeach
                    </div>
                @endunless

                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-6 rounded-lg">
                    {{ $isEdit ? '更新する' : '登録する' }}
                </button>
            </form>
        </div>

        @if($isEdit)
            <div class="bg-white rounded-2xl shadow p-8 mt-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-1">スキンケア</h3>
                <p class="text-sm text-gray-500 mb-4">実施した朝・夜だけ記録します。実施しなかった時間帯は、記録を作りません。</p>
                <div class="space-y-3">
                    @foreach(\App\Enums\LogType::cases() as $logType)
                        @php
                            $log = $record->skincareLogs->first(fn ($item) => $item->log_type === $logType);
                        @endphp
                        @if($log)
                            <a href="{{ route('daily-records.skincare.edit', [$record, $log]) }}" class="block bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-4 rounded-lg text-center">{{ $logType->label() }}のスキンケアを編集する</a>
                        @else
                            <a href="{{ route('daily-records.skincare.create', [$record, 'log_type' => $logType->value]) }}" class="block bg-green-600 hover:bg-green-700 text-white font-bold py-3 px-4 rounded-lg text-center">{{ $logType->label() }}のスキンケアを記録する</a>
                        @endif
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
@unless($isEdit)
    <template id="meal-row-template">
        <div class="meal-row grid grid-cols-1 sm:grid-cols-3 gap-3">
            <select name="meals[__INDEX__][meal_type]" class="border border-gray-300 rounded-lg px-3 py-2">
                @foreach(\App\Enums\MealType::cases() as $type)
                    <option value="{{ $type->value }}">{{ $type->label() }}</option>
                @endforeach
            </select>
            <input name="meals[__INDEX__][content]" placeholder="食べたもの" class="sm:col-span-2 border border-gray-300 rounded-lg px-3 py-2">
        </div>
    </template>
    <script>
        (function () {
            const rows = document.getElementById('meal-rows');
            const button = document.getElementById('add-meal-row');
            const template = document.getElementById('meal-row-template');
            if (!rows || !button || !template) return;
            button.addEventListener('click', function () {
                const index = rows.querySelectorAll('.meal-row').length;
                rows.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', String(index)));
            });
        })();
    </script>
@endunless
@endsection
