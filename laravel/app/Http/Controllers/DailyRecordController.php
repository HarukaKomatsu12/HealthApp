<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveDailyRecordRequest;
use App\Models\DailyRecord;
use App\Models\Meal;
use App\Models\SkincareItem;
use App\Models\SkincareLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DailyRecordController extends Controller
{
    public function index(Request $request): View
    {
        $records = $request->user()
            ->dailyRecords()
            ->latest('record_date')
            ->paginate(10);

        return view('daily_records.index', [
            'records' => $records,
        ]);
    }

    public function create(): View
    {
        return view('daily_records.form', [
            'record' => null,
        ]);
    }

    public function store(SaveDailyRecordRequest $request): RedirectResponse
    {
        $record = $request->user()->dailyRecords()->create($request->validated());

        return redirect()
            ->route('daily-records.show', $record)
            ->with('success', '記録を登録しました。朝・夜のスキンケアは、実施したときだけ下のボタンから記録できます。');
    }

    public function show(Request $request, DailyRecord $dailyRecord): View
    {
        $this->ensureOwner($request, $dailyRecord);
        $dailyRecord->load(['meals', 'skincareLogs.items']);

        return view('daily_records.show', [
            'record' => $dailyRecord,
        ]);
    }

    public function edit(Request $request, DailyRecord $dailyRecord): View
    {
        $this->ensureOwner($request, $dailyRecord);
        $dailyRecord->load('skincareLogs');

        return view('daily_records.form', [
            'record' => $dailyRecord,
        ]);
    }

    public function update(SaveDailyRecordRequest $request, DailyRecord $dailyRecord): RedirectResponse
    {
        $this->ensureOwner($request, $dailyRecord);
        $dailyRecord->update($request->validated());

        return redirect()
            ->route('daily-records.show', $dailyRecord)
            ->with('success', '記録を更新しました。');
    }

    public function destroy(Request $request, DailyRecord $dailyRecord): RedirectResponse
    {
        $this->ensureOwner($request, $dailyRecord);
        $dailyRecord->delete();

        return redirect()
            ->route('daily-records.index')
            ->with('success', '記録を削除しました。');
    }

    public function storeMeal(Request $request, DailyRecord $dailyRecord): RedirectResponse
    {
        $this->ensureOwner($request, $dailyRecord);

        $validated = $request->validate([
            'meal_type' => ['required', Rule::in(array_keys(Meal::TYPES))],
            'content' => ['nullable', 'string', 'max:2000'],
        ], [
            'meal_type.in' => '食事の種類は朝食、昼食、夕食、間食、その他から選択してください。',
        ], [
            'meal_type' => '食事の種類',
            'content' => '食事内容',
        ]);

        if (($validated['content'] ?? null) === '') {
            $validated['content'] = null;
        }

        $dailyRecord->meals()->create($validated);

        return back()->with('success', '食事を追加しました。');
    }

    public function destroyMeal(Request $request, DailyRecord $dailyRecord, Meal $meal): RedirectResponse
    {
        $this->ensureOwner($request, $dailyRecord);
        abort_unless($meal->daily_record_id === $dailyRecord->id, 404);

        $meal->delete();

        return back()->with('success', '食事を削除しました。');
    }

    public function createSkincare(Request $request, DailyRecord $dailyRecord): View|RedirectResponse
    {
        $this->ensureOwner($request, $dailyRecord);
        $logType = $this->requestedLogType($request);
        $existing = $dailyRecord->skincareLogs()->where('log_type', $logType)->first();

        if ($existing) {
            return redirect()->route('daily-records.skincare.edit', [$dailyRecord, $existing]);
        }

        return view('daily_records.skincare-form', [
            'record' => $dailyRecord,
            'skincare' => null,
            'logType' => $logType,
            'items' => $this->selectableItems($request, []),
        ]);
    }

    public function storeSkincare(Request $request, DailyRecord $dailyRecord): RedirectResponse
    {
        $this->ensureOwner($request, $dailyRecord);
        $validated = $this->validatedSkincare($request, $dailyRecord);
        $itemIds = $this->authorizedItemIds($request, $validated['item_ids'] ?? [], []);

        $log = $dailyRecord->skincareLogs()->create([
            'log_type' => $validated['log_type'],
            'skin_condition' => $validated['skin_condition'] ?? null,
            'memo' => $validated['memo'] ?? null,
        ]);
        $log->items()->sync($itemIds);

        return redirect()
            ->route('daily-records.show', $dailyRecord)
            ->with('success', SkincareLog::LOG_TYPES[$log->log_type].'のスキンケアを記録しました。');
    }

    public function editSkincare(Request $request, DailyRecord $dailyRecord, SkincareLog $skincareLog): View
    {
        $this->ensureSkincare($request, $dailyRecord, $skincareLog);
        $skincareLog->load('items');

        return view('daily_records.skincare-form', [
            'record' => $dailyRecord,
            'skincare' => $skincareLog,
            'logType' => $skincareLog->log_type,
            'items' => $this->selectableItems($request, $skincareLog->items->pluck('id')->all()),
        ]);
    }

    public function updateSkincare(Request $request, DailyRecord $dailyRecord, SkincareLog $skincareLog): RedirectResponse
    {
        $this->ensureSkincare($request, $dailyRecord, $skincareLog);
        $validated = $this->validatedSkincare($request, $dailyRecord, $skincareLog);
        $itemIds = $this->authorizedItemIds(
            $request,
            $validated['item_ids'] ?? [],
            $skincareLog->items()->pluck('skincare_items.id')->map(fn ($id) => (int) $id)->all(),
        );

        $skincareLog->update([
            'skin_condition' => $validated['skin_condition'] ?? null,
            'memo' => $validated['memo'] ?? null,
        ]);
        $skincareLog->items()->sync($itemIds);

        return redirect()
            ->route('daily-records.show', $dailyRecord)
            ->with('success', 'スキンケア記録を更新しました。');
    }

    public function destroySkincare(Request $request, DailyRecord $dailyRecord, SkincareLog $skincareLog): RedirectResponse
    {
        $this->ensureSkincare($request, $dailyRecord, $skincareLog);
        $skincareLog->delete();

        return back()->with('success', 'スキンケア記録を削除しました。');
    }

    /**
     * @return array{log_type: string, skin_condition: ?int, memo: ?string, item_ids: array<int, int>}
     */
    private function validatedSkincare(Request $request, DailyRecord $dailyRecord, ?SkincareLog $skincareLog = null): array
    {
        if ($request->input('skin_condition') === '') {
            $request->merge(['skin_condition' => null]);
        }
        if ($request->input('memo') === '') {
            $request->merge(['memo' => null]);
        }

        $validated = $request->validate([
            'log_type' => [
                'required',
                Rule::in(array_keys(SkincareLog::LOG_TYPES)),
                Rule::unique('skincare_logs', 'log_type')
                    ->where(fn ($query) => $query->where('daily_record_id', $dailyRecord->id))
                    ->ignore($skincareLog?->id),
            ],
            'skin_condition' => ['nullable', 'integer', Rule::in(array_keys(SkincareLog::SKIN_CONDITIONS))],
            'memo' => ['nullable', 'string', 'max:2000'],
            'item_ids' => ['nullable', 'array'],
            'item_ids.*' => ['integer'],
        ], [
            'log_type.unique' => 'この時間帯のスキンケアはすでに記録されています。',
            'skin_condition.in' => '肌状態は1から5で選択してください。',
        ], [
            'log_type' => '時間帯',
            'skin_condition' => '肌状態',
            'memo' => 'メモ',
            'item_ids' => '使用した用品',
        ]);

        $validated['skin_condition'] = ($validated['skin_condition'] ?? null) === ''
            ? null
            : ($validated['skin_condition'] ?? null);
        $validated['memo'] = ($validated['memo'] ?? null) === ''
            ? null
            : ($validated['memo'] ?? null);
        $validated['item_ids'] = array_values(array_unique($validated['item_ids'] ?? []));

        return $validated;
    }

    private function requestedLogType(Request $request): string
    {
        $logType = (string) $request->query('log_type', '');
        abort_unless(array_key_exists($logType, SkincareLog::LOG_TYPES), 404);

        return $logType;
    }

    /**
     * @param  array<int, int|string>  $selectedIds
     * @return \Illuminate\Database\Eloquent\Collection<int, SkincareItem>
     */
    private function selectableItems(Request $request, array $selectedIds)
    {
        return $request->user()->skincareItems()
            ->where(function ($query) use ($selectedIds) {
                $query->whereNull('archived_at');
                if ($selectedIds !== []) {
                    $query->orWhereIn('id', $selectedIds);
                }
            })
            ->orderBy('care_type')
            ->orderBy('item_name')
            ->get();
    }

    /**
     * @param  array<int, int|string>  $itemIds
     * @param  array<int, int>  $alreadySelectedIds
     * @return array<int, int>
     */
    private function authorizedItemIds(Request $request, array $itemIds, array $alreadySelectedIds): array
    {
        $itemIds = array_values(array_unique(array_map('intval', $itemIds)));
        if ($itemIds === []) {
            return [];
        }

        $items = SkincareItem::query()->whereIn('id', $itemIds)->get();
        if ($items->count() !== count($itemIds)) {
            abort(404);
        }

        foreach ($items as $item) {
            abort_unless($item->user_id === $request->user()->id, 404);
            $alreadySelected = in_array($item->id, $alreadySelectedIds, true);
            abort_if($item->isArchived() && ! $alreadySelected, 404);
        }

        return $itemIds;
    }

    private function ensureSkincare(Request $request, DailyRecord $dailyRecord, SkincareLog $skincareLog): void
    {
        $this->ensureOwner($request, $dailyRecord);
        abort_unless($skincareLog->daily_record_id === $dailyRecord->id, 404);
    }

    private function ensureOwner(Request $request, DailyRecord $dailyRecord): void
    {
        abort_unless($dailyRecord->user_id === $request->user()->id, 404);
    }
}
