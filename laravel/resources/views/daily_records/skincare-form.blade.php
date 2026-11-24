@extends('layouts.dashboard')

@php
    $isEdit = $skincare !== null;
    $pageTitle = (\App\Models\SkincareLog::LOG_TYPES[$logType] ?? '').'のスキンケア';
    $selectedIds = collect(old('item_ids', $skincare?->items?->pluck('id')->all() ?? []))->map(fn ($id) => (int) $id);
@endphp

@section('title', $pageTitle)
@section('header-title', $pageTitle)

@section('content')
<div class="py-8">
    <div class="max-w-3xl mx-auto px-4">
        <div class="mb-6 flex flex-wrap gap-4">
            <a href="{{ route('daily-records.show', $record) }}" class="text-blue-600 hover:text-blue-800 font-medium">記録に戻る</a>
            <a href="{{ route('skincare-items.index') }}" class="text-blue-600 hover:text-blue-800 font-medium">スキンケア用品を管理</a>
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
            <h2 class="text-2xl font-semibold text-gray-800 mb-2">{{ $pageTitle }}</h2>
            <p class="text-sm text-gray-500 mb-6">{{ $record->record_date->format('Y年n月j日') }}。商品を選ばなくても記録できます。</p>

            <form method="POST"
                  action="{{ $isEdit ? route('daily-records.skincare.update', [$record, $skincare]) : route('daily-records.skincare.store', $record) }}"
                  class="space-y-5">
                @csrf
                @if($isEdit)
                    @method('PUT')
                @endif
                <input type="hidden" name="log_type" value="{{ $logType }}">

                <div>
                    <label for="skin_condition" class="block text-sm font-semibold text-gray-700 mb-2">肌状態</label>
                    <select id="skin_condition" name="skin_condition" class="w-full border border-gray-300 rounded-lg px-4 py-3">
                        <option value="">未入力</option>
                        @foreach(\App\Models\SkincareLog::SKIN_CONDITIONS as $value => $label)
                            <option value="{{ $value }}" @selected((string) old('skin_condition', $skincare?->skin_condition) === (string) $value)>{{ $value }} {{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="memo" class="block text-sm font-semibold text-gray-700 mb-2">メモ</label>
                    <textarea id="memo" name="memo" rows="4" placeholder="肌の状態など"
                              class="w-full border border-gray-300 rounded-lg px-4 py-3">{{ old('memo', $skincare?->memo) }}</textarea>
                </div>

                <fieldset>
                    <legend class="block text-sm font-semibold text-gray-700 mb-2">使用した用品</legend>
                    @forelse($items->groupBy('care_type') as $careType => $group)
                        <p class="text-sm text-gray-500 mt-3 mb-1">{{ \App\Models\SkincareItem::CARE_TYPES[$careType] ?? $careType }}</p>
                        <div class="space-y-2">
                            @foreach($group as $item)
                                <label class="flex items-start gap-2 text-sm text-gray-800">
                                    <input type="checkbox" name="item_ids[]" value="{{ $item->id }}" @checked($selectedIds->contains($item->id)) class="mt-1">
                                    <span>
                                        {{ $item->item_name }}
                                        @if($item->brand) <span class="text-gray-500">（{{ $item->brand }}）</span> @endif
                                        @if($item->isArchived()) <span class="text-amber-700">使用停止</span> @endif
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">選べる用品がありません。<a href="{{ route('skincare-items.create') }}" class="text-blue-600 hover:underline">用品を登録</a>してから選べます。</p>
                    @endforelse
                </fieldset>

                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-6 rounded-lg">
                    {{ $isEdit ? '更新する' : '記録する' }}
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
