@extends('layouts.dashboard')

@section('title', '記録を出力')
@section('header-title', '記録を出力')

@section('content')
<div class="py-8">
    <div class="max-w-3xl mx-auto px-4">
        <div class="mb-6">
            <a href="{{ route('daily-records.index') }}" class="text-blue-600 hover:text-blue-800 font-medium">一覧に戻る</a>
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
            <h2 class="text-2xl font-semibold text-gray-800 mb-2">記録を出力</h2>
            <p class="text-sm text-gray-600 mb-6">期間と項目を選ぶと、自分の記録をCSVまたはPDFでダウンロードできます。AIに渡して分析したり、手元に残したりするときに使えます。</p>

            <form method="POST" action="{{ route('records.export.download') }}" class="space-y-6">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="from" class="block text-sm font-semibold text-gray-700 mb-2">開始日</label>
                        <input id="from" name="from" type="date" required value="{{ old('from', $from) }}" class="w-full border border-gray-300 rounded-lg px-4 py-3">
                    </div>
                    <div>
                        <label for="to" class="block text-sm font-semibold text-gray-700 mb-2">終了日</label>
                        <input id="to" name="to" type="date" required value="{{ old('to', $to) }}" class="w-full border border-gray-300 rounded-lg px-4 py-3">
                    </div>
                </div>

                <fieldset>
                    <legend class="block text-sm font-semibold text-gray-700 mb-2">出力する項目</legend>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        @foreach($columns as $key => $label)
                            <label class="flex items-center gap-2 text-sm text-gray-800">
                                <input type="checkbox" name="columns[]" value="{{ $key }}" @checked(in_array($key, old('columns', array_keys($columns)), true))>
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <fieldset>
                    <legend class="block text-sm font-semibold text-gray-700 mb-2">形式</legend>
                    <div class="flex flex-wrap gap-6 text-sm text-gray-800">
                        <label class="flex items-center gap-2">
                            <input type="radio" name="format" value="csv" @checked(old('format', 'csv') === 'csv')>
                            CSV
                        </label>
                        <label class="flex items-center gap-2">
                            <input type="radio" name="format" value="pdf" @checked(old('format') === 'pdf')>
                            PDF
                        </label>
                    </div>
                </fieldset>

                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-6 rounded-lg">ダウンロード</button>
            </form>
        </div>
    </div>
</div>
@endsection
