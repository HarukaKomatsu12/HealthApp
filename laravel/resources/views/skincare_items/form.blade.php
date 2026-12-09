@extends('layouts.dashboard')

@php
    $isEdit = $item !== null;
    $pageTitle = $isEdit ? '用品の編集' : '用品の登録';
@endphp

@section('title', $pageTitle)
@section('header-title', $pageTitle)

@section('content')
<div class="py-8">
    <div class="max-w-3xl mx-auto px-4">
        <div class="mb-6">
            <a href="{{ $returnTo ?? route('skincare-items.index') }}" class="text-blue-600 hover:text-blue-800 font-medium">{{ $returnTo ? '記録に戻る' : '一覧に戻る' }}</a>
        </div>

        @if($errors->any())
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="bg-white rounded-2xl shadow p-8">
            <h2 class="text-2xl font-semibold text-gray-800 mb-6">{{ $pageTitle }}</h2>
            <form method="POST" action="{{ $isEdit ? route('skincare-items.update', $item) : route('skincare-items.store') }}" class="space-y-5">
                @csrf
                @if($isEdit)
                    @method('PUT')
                @endif
                @if($returnTo)
                    <input type="hidden" name="return" value="{{ $returnTo }}">
                @endif
                <div>
                    <label for="item_name" class="block text-sm font-semibold text-gray-700 mb-2">商品名</label>
                    <input id="item_name" name="item_name" value="{{ old('item_name', $item?->item_name) }}" required class="w-full border border-gray-300 rounded-lg px-4 py-3">
                </div>
                <div>
                    <label for="brand" class="block text-sm font-semibold text-gray-700 mb-2">ブランド名</label>
                    <input id="brand" name="brand" value="{{ old('brand', $item?->brand) }}" class="w-full border border-gray-300 rounded-lg px-4 py-3">
                </div>
                <div>
                    <label for="category" class="block text-sm font-semibold text-gray-700 mb-2">カテゴリ</label>
                    <input id="category" name="category" value="{{ old('category', $item?->category) }}" placeholder="例: 化粧水、フェイスパック" class="w-full border border-gray-300 rounded-lg px-4 py-3">
                </div>
                <div>
                    <label for="care_type" class="block text-sm font-semibold text-gray-700 mb-2">ケア区分</label>
                    <select id="care_type" name="care_type" required class="w-full border border-gray-300 rounded-lg px-4 py-3">
                        @foreach(\App\Enums\CareType::cases() as $careType)
                            <option value="{{ $careType->value }}" @selected(old('care_type', $item?->care_type?->value) === $careType->value)>{{ $careType->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-6 rounded-lg">{{ $isEdit ? '更新する' : '登録する' }}</button>
            </form>
        </div>
    </div>
</div>
@endsection