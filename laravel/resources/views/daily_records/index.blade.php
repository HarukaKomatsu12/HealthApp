@extends('layouts.dashboard')

@section('title', '記録一覧')
@section('header-title', '記録一覧')

@section('content')
<div class="py-8">
    <div class="max-w-6xl mx-auto px-4">
        @if(session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                {{ session('success') }}
            </div>
        @endif

        <div class="flex flex-wrap justify-between items-center gap-4 mb-6">
            <div>
                <h2 class="text-xl font-semibold text-gray-800">日々の記録</h2>
                <p class="text-gray-600 mt-1">全{{ $records->total() }}件</p>
            </div>
            <a href="{{ route('daily-records.create') }}"
               class="inline-flex items-center bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded-lg transition">
                記録を登録
            </a>
        </div>

        @if($records->isEmpty())
            <div class="bg-white rounded-2xl shadow p-10 text-center text-gray-600">
                まだ記録がありません。最初の1件を登録してください。
            </div>
        @else
            <div class="bg-white rounded-2xl shadow overflow-hidden">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3 font-semibold">日付</th>
                            <th class="px-4 py-3 font-semibold">睡眠</th>
                            <th class="px-4 py-3 font-semibold">活動カロリー</th>
                            <th class="px-4 py-3 font-semibold">気分</th>
                            <th class="px-4 py-3 font-semibold"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach($records as $record)
                            <tr>
                                <td class="px-4 py-3">
                                    <a href="{{ route('daily-records.show', $record) }}" class="text-blue-700 hover:underline font-medium">
                                        {{ $record->record_date->format('Y-m-d') }}
                                    </a>
                                </td>
                                <td class="px-4 py-3">{{ $record->sleep_hours !== null ? $record->sleep_hours.'時間' : '—' }}</td>
                                <td class="px-4 py-3">{{ $record->active_calories_kcal !== null ? $record->active_calories_kcal.' kcal' : '—' }}</td>
                                <td class="px-4 py-3">{{ $record->moodLabel() ?? '—' }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('daily-records.show', $record) }}#skincare" class="text-blue-600 hover:underline mr-3">スキンケア</a>
                                    <a href="{{ route('daily-records.edit', $record) }}" class="text-blue-600 hover:underline mr-3">編集</a>
                                    <form method="POST" action="{{ route('daily-records.destroy', $record) }}" class="inline" onsubmit="return confirm('この記録を削除しますか？')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:underline">削除</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-6">{{ $records->links() }}</div>
        @endif
    </div>
</div>
@endsection
