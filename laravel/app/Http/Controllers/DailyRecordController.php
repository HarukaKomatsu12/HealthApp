<?php

namespace App\Http\Controllers;

use App\Enums\CareType;
use App\Enums\LogType;
use App\Enums\MealType;
use App\Http\Requests\SaveDailyRecordRequest;
use App\Http\Requests\SaveSkincareLogRequest;
use App\Http\Requests\StoreDailyRecordRequest;
use App\Http\Requests\StoreMealRequest;
use App\Models\DailyRecord;
use App\Models\Meal;
use App\Models\SkincareItem;
use App\Models\SkincareLog;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DailyRecordController extends Controller
{
    public function index(Request $request): View
    {
        $records = $request->user()
            ->dailyRecords()
            ->withCount(['meals', 'skincareLogs'])
            ->latest('record_date')
            ->paginate(10);

        return view('daily_records.index', [
            'records' => $records,
        ]);
    }

    public function create(Request $request): View
    {
        return view('daily_records.form', [
            'record' => null,
            'items' => $request->user()->skincareItems()
                ->whereNull('archived_at')
                ->orderBy('care_type')
                ->orderBy('item_name')
                ->get(),
        ]);
    }

    public function store(StoreDailyRecordRequest $request): RedirectResponse
    {
        $extras = $this->validatedInitialExtras($request);

        try {
            $record = DB::transaction(function () use ($request, $extras) {
                $record = $request->user()->dailyRecords()->create($request->safe()->only([
                    'record_date',
                    'sleep_hours',
                    'active_calories_kcal',
                    'mood',
                    'memo',
                ]));

                foreach ($extras['meals'] as $meal) {
                    $record->meals()->create($meal);
                }

                foreach ($extras['skincare'] as $log) {
                    $itemIds = $log['item_ids'];
                    if ($log['new_item_name'] !== null) {
                        $item = $request->user()->skincareItems()->create([
                            'item_name' => $log['new_item_name'],
                            'care_type' => $log['new_item_care_type'],
                        ]);
                        $itemIds[] = $item->id;
                    }

                    $created = $record->skincareLogs()->create([
                        'log_type' => $log['log_type'],
                        'skin_condition' => $log['skin_condition'],
                        'memo' => $log['memo'],
                    ]);
                    $this->assertItemsShareOwner($created, $itemIds);
                    $created->items()->sync($itemIds);
                }

                return $record;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'meals' => MealType::duplicateMessage(),
            ]);
        }

        return redirect()
            ->route('daily-records.show', $record)
            ->with('success', '記録を登録しました。');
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

    public function storeMeal(StoreMealRequest $request, DailyRecord $dailyRecord): RedirectResponse
    {
        $this->ensureOwner($request, $dailyRecord);

        try {
            $dailyRecord->meals()->create($request->validated());
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'meal_type' => MealType::duplicateMessage(),
            ]);
        }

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

    public function storeSkincare(SaveSkincareLogRequest $request, DailyRecord $dailyRecord): RedirectResponse
    {
        $this->ensureOwner($request, $dailyRecord);
        $validated = $request->validated();
        $itemIds = array_values(array_unique(array_map('intval', $validated['item_ids'] ?? [])));

        $log = $dailyRecord->skincareLogs()->create([
            'log_type' => $validated['log_type'],
            'skin_condition' => $validated['skin_condition'] ?? null,
            'memo' => $validated['memo'] ?? null,
        ]);
        $this->assertItemsShareOwner($log, $itemIds);
        $log->items()->sync($itemIds);

        return redirect()
            ->route('daily-records.show', $dailyRecord)
            ->with('success', $log->typeLabel().'のスキンケアを記録しました。');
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

    public function updateSkincare(SaveSkincareLogRequest $request, DailyRecord $dailyRecord, SkincareLog $skincareLog): RedirectResponse
    {
        $this->ensureSkincare($request, $dailyRecord, $skincareLog);
        $validated = $request->validated();
        $itemIds = array_values(array_unique(array_map('intval', $validated['item_ids'] ?? [])));

        $skincareLog->update([
            'skin_condition' => $validated['skin_condition'] ?? null,
            'memo' => $validated['memo'] ?? null,
        ]);
        $this->assertItemsShareOwner($skincareLog, $itemIds);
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

    private function requestedLogType(Request $request): string
    {
        $logType = LogType::tryFrom((string) $request->query('log_type', ''));
        abort_unless($logType instanceof LogType, 404);

        return $logType->value;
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
     * skincare_log の持ち主と skincare_item の持ち主が同じであることを確認する。
     *
     * @param  array<int, int>  $itemIds
     */
    private function assertItemsShareOwner(SkincareLog $log, array $itemIds): void
    {
        if ($itemIds === []) {
            return;
        }

        $ownerId = $log->dailyRecord()->value('user_id');
        $items = SkincareItem::query()->whereIn('id', $itemIds)->get(['id', 'user_id']);

        if ($items->count() !== count($itemIds) || $items->contains(fn (SkincareItem $item) => (int) $item->user_id !== (int) $ownerId)) {
            throw ValidationException::withMessages([
                'item_ids' => '使用する用品は、この記録の持ち主の用品だけを選べます。',
            ]);
        }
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

    /**
     * 新規登録画面で一緒に送られた食事とスキンケア。空欄の時間帯・食事は作らない。
     *
     * @return array{meals: array<int, array{meal_type: string, content: string}>, skincare: array<int, array{log_type: string, skin_condition: ?int, memo: ?string, item_ids: array<int, int>, new_item_name: ?string, new_item_care_type: string}>}
     */
    private function validatedInitialExtras(StoreDailyRecordRequest $request): array
    {
        $validated = $request->validated();

        $meals = [];
        foreach ($validated['meals'] ?? [] as $meal) {
            $content = trim((string) ($meal['content'] ?? ''));
            if ($content === '') {
                continue;
            }
            $meals[] = [
                'meal_type' => $meal['meal_type'] ?? 'other',
                'content' => $content,
            ];
        }

        $logs = [];
        foreach (LogType::cases() as $logType) {
            $input = $validated['skincare'][$logType->value] ?? [];
            $itemIds = array_values(array_unique(array_map('intval', $input['item_ids'] ?? [])));
            $newName = trim((string) ($input['new_item_name'] ?? ''));
            $skin = $input['skin_condition'] ?? null;
            $memo = trim((string) ($input['memo'] ?? ''));
            $memo = $memo === '' ? null : $memo;
            if ($skin === null && $memo === null && $itemIds === [] && $newName === '') {
                continue;
            }

            $logs[] = [
                'log_type' => $logType->value,
                'skin_condition' => $skin,
                'memo' => $memo,
                'item_ids' => $itemIds,
                'new_item_name' => $newName === '' ? null : $newName,
                'new_item_care_type' => $input['new_item_care_type'] ?? CareType::Regular->value,
            ];
        }

        return ['meals' => $meals, 'skincare' => $logs];
    }
}
