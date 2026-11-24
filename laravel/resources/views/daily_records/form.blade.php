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

                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-6 rounded-lg">
                    {{ $isEdit ? '更新する' : '登録する' }}
                </button>
            </form>
        </div>

        <div class="bg-white rounded-2xl shadow p-8 mt-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-1">スキンケア</h3>
            @if($isEdit)
                <p class="text-sm text-gray-500 mb-4">実施した朝・夜だけ記録します。実施しなかった時間帯は、記録を作りません。</p>
                <div class="space-y-3">
                    @foreach(\App\Models\SkincareLog::LOG_TYPES as $logType => $logLabel)
                        @php
                            $log = $record->skincareLogs->firstWhere('log_type', $logType);
                        @endphp
                        @if($log)
                            <a href="{{ route('daily-records.skincare.edit', [$record, $log]) }}" class="block bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-4 rounded-lg text-center">{{ $logLabel }}のスキンケアを編集する</a>
                        @else
                            <a href="{{ route('daily-records.skincare.create', [$record, 'log_type' => $logType]) }}" class="block bg-green-600 hover:bg-green-700 text-white font-bold py-3 px-4 rounded-lg text-center">{{ $logLabel }}のスキンケアを記録する</a>
                        @endif
                    @endforeach
                </div>
            @else
                <p class="text-sm text-gray-600">この日の記録を登録したあと、詳細画面に「朝のスキンケアを記録する」「夜のスキンケアを記録する」が表示されます。実施しなかった時間帯は記録されません。</p>
            @endif
        </div>
    </div>
</div>
@endsection
