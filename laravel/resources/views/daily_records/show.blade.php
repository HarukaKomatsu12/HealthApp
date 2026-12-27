@extends('layouts.dashboard')

@section('title', $record->record_date->format('Y-m-d').' の記録')
@section('header-title', '記録の詳細')

@section('content')
<div class="py-8">
    <div class="max-w-3xl mx-auto px-4 space-y-6">
        @if(session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                {{ session('success') }}
            </div>
        @endif

        <div>
            <a href="{{ route('daily-records.index') }}" class="text-blue-600 hover:text-blue-800 font-medium">一覧に戻る</a>
        </div>

        <div class="bg-white rounded-2xl shadow p-8">
            <div class="flex flex-wrap justify-between gap-4 mb-6">
                <h2 class="text-2xl font-semibold text-gray-800">{{ $record->record_date->format('Y年n月j日') }}</h2>
                <div class="flex gap-3">
                    <a href="{{ route('daily-records.edit', $record) }}" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg">編集</a>
                    <form method="POST" action="{{ route('daily-records.destroy', $record) }}" onsubmit="return confirm('この記録を削除しますか？')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="bg-white border border-red-300 text-red-600 font-bold py-2 px-4 rounded-lg hover:bg-red-50">削除</button>
                    </form>
                </div>
            </div>

            <dl class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                <div>
                    <dt class="text-gray-500">睡眠時間</dt>
                    <dd class="mt-1 text-gray-900 font-medium">{{ $record->sleep_hours !== null ? $record->sleep_hours.'時間' : '未入力' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">活動カロリー</dt>
                    <dd class="mt-1 text-gray-900 font-medium">{{ $record->active_calories_kcal !== null ? $record->active_calories_kcal.' kcal' : '未入力' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">気分</dt>
                    <dd class="mt-1 text-gray-900 font-medium">{{ $record->moodLabel() ?? '未入力' }}</dd>
                </div>
            </dl>

            @if($record->memo)
                <div class="mt-6">
                    <h3 class="text-sm text-gray-500 mb-1">メモ</h3>
                    <p class="whitespace-pre-wrap text-gray-800">{{ $record->memo }}</p>
                </div>
            @endif
        </div>

        <div id="skincare" class="bg-white rounded-2xl shadow p-8">
            <div class="flex flex-wrap justify-between items-start gap-3 mb-1">
                <h3 class="text-lg font-semibold text-gray-800">スキンケア</h3>
                <a href="{{ route('skincare-items.index') }}" class="text-sm text-blue-600 hover:underline">スキンケア用品を管理</a>
            </div>
            <p class="text-sm text-gray-500 mb-4">実施した朝・夜だけ記録します。実施しなかった時間帯は、記録を作りません。</p>

            @foreach(\App\Enums\LogType::cases() as $logType)
                @php
                    $log = $record->skincareLogs->first(fn ($item) => $item->log_type === $logType);
                @endphp
                <div class="border rounded-xl p-4 mb-4">
                    <h4 class="font-semibold text-gray-800">{{ $logType->label() }}のスキンケア</h4>
                    @if($log)
                        <p class="mt-2 text-sm text-gray-700">肌状態: {{ $log->skinLabel() ?? '未入力' }}</p>
                        <p class="mt-1 text-sm text-gray-700 whitespace-pre-wrap">メモ: {{ $log->memo ?: 'なし' }}</p>
                        <div class="mt-2 text-sm text-gray-700">
                            使用した用品:
                            @if($log->items->isEmpty())
                                なし
                            @else
                                {{ $log->items->map(fn ($item) => $item->item_name.($item->isArchived() ? '（使用停止）' : ''))->join('、') }}
                            @endif
                        </div>
                        <div class="mt-4 flex gap-3 text-sm">
                            <a href="{{ route('daily-records.skincare.edit', [$record, $log]) }}" class="inline-flex bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg">{{ $logType->label() }}のスキンケアを編集する</a>
                            <form method="POST" action="{{ route('daily-records.skincare.destroy', [$record, $log]) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-600 hover:underline py-2">削除</button>
                            </form>
                        </div>
                    @else
                        <p class="mt-2 text-sm text-gray-500">この時間帯の記録はありません。</p>
                        <a href="{{ route('daily-records.skincare.create', [$record, 'log_type' => $logType->value]) }}" class="inline-flex mt-4 bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded-lg">{{ $logType->label() }}のスキンケアを記録する</a>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="bg-white rounded-2xl shadow p-8">
            <h3 class="text-lg font-semibold text-gray-800 mb-1">食事</h3>
            <p class="text-sm text-gray-500 mb-4">朝食・昼食・夕食・間食は1日に1件までです。その他は複数登録できます。</p>

            @if($errors->has('meal_type') || $errors->has('content'))
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <ul class="list-disc list-inside">
                        @foreach(['meal_type', 'content'] as $field)
                            @foreach($errors->get($field) as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        @endforeach
                    </ul>
                </div>
            @endif

            @forelse($record->meals as $meal)
                <div class="flex justify-between gap-4 border-b py-3">
                    <div>
                        <div class="font-medium text-gray-800">{{ $meal->typeLabel() }}</div>
                        <div class="text-sm text-gray-600 whitespace-pre-wrap">{{ $meal->content ?: '内容なし' }}</div>
                    </div>
                    <form method="POST" action="{{ route('daily-records.meals.destroy', [$record, $meal]) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-red-600 text-sm hover:underline">削除</button>
                    </form>
                </div>
            @empty
                <p class="text-gray-500 text-sm mb-4">食事はまだありません。</p>
            @endforelse

            <form method="POST" action="{{ route('daily-records.meals.store', $record) }}" class="mt-6 space-y-3">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <select name="meal_type" class="border border-gray-300 rounded-lg px-3 py-2">
                        @foreach(\App\Enums\MealType::cases() as $type)
                            <option value="{{ $type->value }}" @selected(old('meal_type') === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                    <input name="content" value="{{ old('content') }}" placeholder="食べたもの" class="sm:col-span-2 border border-gray-300 rounded-lg px-3 py-2">
                </div>
                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded-lg">食事を追加</button>
            </form>
        </div>
    </div>
</div>
@endsection
