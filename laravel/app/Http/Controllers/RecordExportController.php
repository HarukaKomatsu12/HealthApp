<?php

namespace App\Http\Controllers;

use App\Services\Records\HealthRecordExport;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RecordExportController extends Controller
{
    public function create(): View
    {
        return view('records.export', [
            'columns' => HealthRecordExport::COLUMNS,
            'from' => now()->subDays(29)->toDateString(),
            'to' => now()->toDateString(),
        ]);
    }

    public function download(Request $request, HealthRecordExport $export): Response|RedirectResponse
    {
        $validated = $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
            'format' => ['required', Rule::in(['csv', 'pdf'])],
            'columns' => ['required', 'array', 'min:1'],
            'columns.*' => ['string', Rule::in(array_keys(HealthRecordExport::COLUMNS))],
        ], [
            'from.required' => '開始日を入力してください。',
            'to.required' => '終了日を入力してください。',
            'to.after_or_equal' => '終了日は開始日以降にしてください。',
            'columns.required' => '出力する項目を1つ以上選んでください。',
            'columns.min' => '出力する項目を1つ以上選んでください。',
            'format.in' => '出力形式はCSVまたはPDFを選んでください。',
        ], [
            'from' => '開始日',
            'to' => '終了日',
            'columns' => '項目',
            'format' => '出力形式',
        ]);

        $from = Carbon::parse($validated['from'])->startOfDay();
        $to = Carbon::parse($validated['to'])->startOfDay();
        if ($from->diffInDays($to) > 366) {
            return back()
                ->withInput()
                ->withErrors(['to' => '一度に出力できる期間は366日までです。']);
        }

        $columns = array_values(array_unique($validated['columns']));
        $table = $export->table($request->user(), $from, $to, $columns);
        if ($table['rows'] === []) {
            return back()
                ->withInput()
                ->withErrors(['from' => 'この期間の記録はありません。']);
        }

        $period = $from->toDateString().'〜'.$to->toDateString();
        $filename = 'health-records_'.$from->toDateString().'_'.$to->toDateString();

        if ($validated['format'] === 'csv') {
            return response($export->csv($table['headers'], $table['rows']), 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="'.$filename.'.csv"',
            ]);
        }

        try {
            $pdf = $export->pdf($table['headers'], $table['rows'], $period);
        } catch (\Throwable $e) {
            report($e);

            return back()
                ->withInput()
                ->withErrors(['format' => 'PDFを作成できませんでした。CSVで出力してください。']);
        }

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'.pdf"',
        ]);
    }
}
