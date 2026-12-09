@extends('layouts.dashboard')

@php
    $isEdit = $skincare !== null;
    $pageTitle = (\App\Enums\LogType::tryFrom((string) $logType)?->label() ?? '').'のスキンケア';
    $selectedIds = collect(old('item_ids', $skincare?->items?->pluck('id')->all() ?? []))->map(fn ($id) => (int) $id);
    if ($newItemId = session('selected_item_id')) {
        $selectedIds->push((int) $newItemId);
    }
    $selectedIds = $selectedIds->unique();
    $returnTo = request()->getRequestUri();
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

        @if(session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">{{ session('success') }}</div>
        @endif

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

            <form id="skincare-log-form" method="POST"
                  action="{{ $isEdit ? route('daily-records.skincare.update', [$record, $skincare]) : route('daily-records.skincare.store', $record) }}"
                  class="space-y-5"
                  data-draft-key="skincare-draft-{{ $record->id }}-{{ $logType }}"
                  @if($errors->any()) data-keep-server-values="1" @endif>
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
                    <p class="text-sm text-gray-500 mb-3">登録済みの用品から選びます。新しい用品は下の欄から追加でき、名前はあとから編集できます。</p>
                    @foreach(\App\Enums\CareType::cases() as $careType)
                        @php $group = $items->filter(fn ($item) => $item->care_type === $careType); @endphp
                        @if($group->isNotEmpty())
                        <p class="text-sm text-gray-500 mt-3 mb-1">{{ $careType->label() }}</p>
                        <div class="space-y-2">
                            @foreach($group as $item)
                                <div class="flex items-start justify-between gap-3 text-sm text-gray-800">
                                    <label class="flex items-start gap-2">
                                        <input type="checkbox" name="item_ids[]" value="{{ $item->id }}" @checked($selectedIds->contains($item->id)) class="mt-1">
                                        <span>
                                            {{ $item->item_name }}
                                            @if($item->brand) <span class="text-gray-500">（{{ $item->brand }}）</span> @endif
                                            @if($item->isArchived()) <span class="text-amber-700">使用停止</span> @endif
                                        </span>
                                    </label>
                                    @unless($item->isArchived())
                                        <a data-save-draft href="{{ route('skincare-items.edit', ['skincareItem' => $item, 'return' => $returnTo]) }}" class="shrink-0 text-blue-600 hover:underline">編集</a>
                                    @endunless
                                </div>
                            @endforeach
                        </div>
                        @endif
                    @endforeach
                    @if($items->isEmpty())
                        <p class="text-sm text-gray-500">まだ用品がありません。下の欄から最初の1件を追加してください。</p>
                    @endif

                    <div class="mt-4 border-t pt-4">
                        <p class="text-sm font-semibold text-gray-700 mb-2">新しい用品を追加</p>
                        <div class="flex flex-col sm:flex-row gap-2">
                            <input form="skincare-item-create" name="item_name" value="{{ old('item_name') }}" required placeholder="商品名" class="flex-1 border border-gray-300 rounded-lg px-3 py-2">
                            <select form="skincare-item-create" name="care_type" class="border border-gray-300 rounded-lg px-3 py-2">
                                @foreach(\App\Enums\CareType::cases() as $careType)
                                    <option value="{{ $careType->value }}" @selected(old('care_type', 'regular') === $careType->value)>{{ $careType->label() }}</option>
                                @endforeach
                            </select>
                            <button form="skincare-item-create" type="submit" data-save-draft class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded-lg">追加</button>
                        </div>
                    </div>
                </fieldset>

                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-6 rounded-lg">
                    {{ $isEdit ? '更新する' : '記録する' }}
                </button>
            </form>
            <form id="skincare-item-create" method="POST" action="{{ route('skincare-items.store') }}" hidden>
                @csrf
                <input type="hidden" name="return" value="{{ $returnTo }}">
            </form>
        </div>
    </div>
</div>
<script>
    (function () {
        const form = document.getElementById('skincare-log-form');
        if (!form) return;
        const key = form.dataset.draftKey;
        const persist = function () {
            const itemIds = Array.from(form.querySelectorAll('input[name="item_ids[]"]:checked')).map(function (input) {
                return input.value;
            });
            sessionStorage.setItem(key, JSON.stringify({
                skin_condition: form.skin_condition.value,
                memo: form.memo.value,
                item_ids: itemIds,
            }));
        };
        if (!form.dataset.keepServerValues) {
            const saved = sessionStorage.getItem(key);
            if (saved) {
                try {
                    const data = JSON.parse(saved);
                    if (typeof data.skin_condition === 'string') form.skin_condition.value = data.skin_condition;
                    if (typeof data.memo === 'string') form.memo.value = data.memo;
                    const ids = new Set((data.item_ids || []).map(String));
                    form.querySelectorAll('input[name="item_ids[]"]').forEach(function (input) {
                        if (ids.has(input.value)) input.checked = true;
                    });
                } catch (e) {}
            }
        }
        form.addEventListener('input', persist);
        form.addEventListener('change', persist);
        form.addEventListener('submit', function () { sessionStorage.removeItem(key); });
        document.querySelectorAll('[data-save-draft]').forEach(function (element) {
            element.addEventListener('click', persist);
        });
    })();
</script>
@endsection
