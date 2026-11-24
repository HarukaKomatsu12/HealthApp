@extends('layouts.dashboard')

@section('title', 'スキンケア用品')
@section('header-title', 'スキンケア用品')

@section('content')
<div class="py-8">
    <div class="max-w-5xl mx-auto px-4">
        @if(session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="flex justify-between items-center mb-6">
            <h2 class="text-xl font-semibold text-gray-800">自分の用品</h2>
            <a href="{{ route('skincare-items.create') }}" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded-lg">用品を登録</a>
        </div>

        @if($items->isEmpty())
            <div class="bg-white rounded-2xl shadow p-10 text-center text-gray-600">まだ用品がありません。</div>
        @else
            <div class="bg-white rounded-2xl shadow overflow-hidden">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3">商品名</th>
                            <th class="px-4 py-3">ブランド</th>
                            <th class="px-4 py-3">カテゴリ</th>
                            <th class="px-4 py-3">区分</th>
                            <th class="px-4 py-3">状態</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach($items as $item)
                            <tr class="{{ $item->isArchived() ? 'text-gray-500' : '' }}">
                                <td class="px-4 py-3 font-medium">{{ $item->item_name }}</td>
                                <td class="px-4 py-3">{{ $item->brand ?: '—' }}</td>
                                <td class="px-4 py-3">{{ $item->category ?: '—' }}</td>
                                <td class="px-4 py-3">{{ $item->careTypeLabel() }}</td>
                                <td class="px-4 py-3">{{ $item->isArchived() ? '使用停止' : '使用中' }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('skincare-items.edit', $item) }}" class="text-blue-600 hover:underline mr-3">編集</a>
                                    @if($item->isArchived())
                                        <form method="POST" action="{{ route('skincare-items.unarchive', $item) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="text-blue-600 hover:underline">再開</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('skincare-items.archive', $item) }}" class="inline mr-3">
                                            @csrf
                                            <button type="submit" class="text-amber-700 hover:underline">使用停止</button>
                                        </form>
                                        @if($item->log_items_count === 0)
                                            <form method="POST" action="{{ route('skincare-items.destroy', $item) }}" class="inline" onsubmit="return confirm('この用品を削除しますか？')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:underline">削除</button>
                                            </form>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
