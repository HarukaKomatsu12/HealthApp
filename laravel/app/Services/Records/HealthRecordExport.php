<?php

namespace App\Services\Records;

use App\Enums\LogType;
use App\Enums\MealType;
use App\Models\DailyRecord;
use App\Models\User;
use Carbon\Carbon;

class HealthRecordExport
{
    /** @var array<string, string> */
    public const COLUMNS = [
        'sleep_hours' => '睡眠時間',
        'active_calories_kcal' => '活動カロリー（kcal）',
        'mood' => '気分',
        'memo' => 'メモ',
        'breakfast' => '朝食',
        'lunch' => '昼食',
        'dinner' => '夕食',
        'snack' => '間食',
        'other_meal' => 'その他の食事',
        'morning_skin' => '朝の肌状態',
        'morning_skincare_memo' => '朝のスキンケアメモ',
        'morning_items' => '朝の使用用品',
        'evening_skin' => '夜の肌状態',
        'evening_skincare_memo' => '夜のスキンケアメモ',
        'evening_items' => '夜の使用用品',
    ];

    /**
     * @param  list<string>  $columns
     * @return array{headers: list<string>, rows: list<list<string>>}
     */
    public function table(User $user, Carbon $from, Carbon $to, array $columns): array
    {
        $records = $user->dailyRecords()
            ->with(['meals', 'skincareLogs.items'])
            ->whereDate('record_date', '>=', $from->toDateString())
            ->whereDate('record_date', '<=', $to->toDateString())
            ->orderBy('record_date')
            ->get();

        $headers = ['日付'];
        foreach ($columns as $column) {
            $headers[] = self::COLUMNS[$column];
        }

        $rows = [];
        foreach ($records as $record) {
            $rows[] = $this->row($record, $columns);
        }

        return ['headers' => $headers, 'rows' => $rows];
    }

    /**
     * @param  list<string>  $columns
     * @return list<string>
     */
    private function row(DailyRecord $record, array $columns): array
    {
        $values = ['日付' => $record->record_date->format('Y-m-d')];
        $values['sleep_hours'] = $record->sleep_hours !== null ? (string) $record->sleep_hours : '';
        $values['active_calories_kcal'] = $record->active_calories_kcal !== null ? (string) $record->active_calories_kcal : '';
        $values['mood'] = $record->moodLabel() ?? '';
        $values['memo'] = (string) ($record->memo ?? '');

        foreach (MealType::cases() as $type) {
            $key = $type === MealType::Other ? 'other_meal' : $type->value;
            $values[$key] = $record->meals
                ->filter(fn ($meal) => $meal->meal_type === $type)
                ->pluck('content')
                ->filter(fn ($content) => $content !== null && $content !== '')
                ->implode(' / ');
        }

        foreach (LogType::cases() as $logType) {
            $log = $record->skincareLogs->first(fn ($item) => $item->log_type === $logType);
            $values[$logType->value.'_skin'] = $log?->skinLabel() ?? '';
            $values[$logType->value.'_skincare_memo'] = (string) ($log?->memo ?? '');
            $values[$logType->value.'_items'] = $log
                ? $log->items->pluck('item_name')->implode('、')
                : '';
        }

        $row = [$values['日付']];
        foreach ($columns as $column) {
            $row[] = $values[$column] ?? '';
        }

        return $row;
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<string>>  $rows
     */
    public function csv(array $headers, array $rows): string
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, $headers);
        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv === false ? '' : $csv;
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<string>>  $rows
     */
    public function pdf(array $headers, array $rows, string $period): string
    {
        $fontPath = resource_path('fonts/ipaexg.ttf');
        if (! is_file($fontPath)) {
            throw new \RuntimeException('日本語フォントが見つかりません。');
        }

        $defaultConfig = (new \Mpdf\Config\ConfigVariables)->getDefaults();
        $fontConfig = (new \Mpdf\Config\FontVariables)->getDefaults();
        $tempDir = storage_path('app/mpdf');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L',
            'tempDir' => $tempDir,
            'fontDir' => array_merge($defaultConfig['fontDir'], [resource_path('fonts')]),
            'fontdata' => $fontConfig['fontdata'] + [
                'ipaexg' => ['R' => 'ipaexg.ttf'],
            ],
            'default_font' => 'ipaexg',
            'margin_top' => 14,
            'margin_bottom' => 12,
            'margin_left' => 10,
            'margin_right' => 10,
        ]);

        $mpdf->WriteHTML($this->pdfHtml($headers, $rows, $period));

        return $mpdf->Output('', 'S');
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<string>>  $rows
     */
    private function pdfHtml(array $headers, array $rows, string $period): string
    {
        $head = '';
        foreach ($headers as $header) {
            $head .= '<th>'.$this->escape($header).'</th>';
        }

        $body = '';
        foreach ($rows as $row) {
            $body .= '<tr>';
            foreach ($row as $cell) {
                $body .= '<td>'.nl2br($this->escape($cell)).'</td>';
            }
            $body .= '</tr>';
        }

        return '<html><head><meta charset="utf-8"><style>
            body { font-family: ipaexg; font-size: 10px; color: #111; }
            h1 { font-size: 16px; margin: 0 0 4px; }
            p { margin: 0 0 10px; color: #444; }
            table { width: 100%; border-collapse: collapse; }
            th, td { border: 0.3pt solid #999; padding: 3px 4px; vertical-align: top; }
            th { background: #eef2ff; }
        </style></head><body>'
            .'<h1>健康記録</h1>'
            .'<p>'.$this->escape($period).'　'.count($rows).'日分</p>'
            .'<table><thead><tr>'.$head.'</tr></thead><tbody>'.$body.'</tbody></table>'
            .'</body></html>';
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}
