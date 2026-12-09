<?php

use App\Models\DailyRecord;
use App\Models\User;

test('sleep hours of 24 can be saved and values outside 0 to 24 are rejected', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('daily-records.store'), [
            'record_date' => '2026-12-01',
            'sleep_hours' => '24',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $record = DailyRecord::query()->where('user_id', $user->id)->first();
    expect($record)->not->toBeNull()
        ->and((float) $record->sleep_hours)->toBe(24.0);

    $this->actingAs($user)
        ->from(route('daily-records.create'))
        ->post(route('daily-records.store'), [
            'record_date' => '2026-12-02',
            'sleep_hours' => '24.1',
        ])
        ->assertSessionHasErrors('sleep_hours');

    $this->actingAs($user)
        ->from(route('daily-records.create'))
        ->post(route('daily-records.store'), [
            'record_date' => '2026-12-03',
            'sleep_hours' => '-1',
        ])
        ->assertSessionHasErrors('sleep_hours');
});

test('mood and skin condition accept 1 and 5 and reject 0 and 6', function () {
    $user = User::factory()->create();

    foreach ([1, 5] as $index => $score) {
        $this->actingAs($user)
            ->post(route('daily-records.store'), [
                'record_date' => '2026-12-1'.$index,
                'mood' => (string) $score,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
    }

    $this->assertDatabaseHas('daily_records', ['user_id' => $user->id, 'mood' => 1]);
    $this->assertDatabaseHas('daily_records', ['user_id' => $user->id, 'mood' => 5]);

    foreach (['0', '6'] as $score) {
        $this->actingAs($user)
            ->from(route('daily-records.create'))
            ->post(route('daily-records.store'), [
                'record_date' => '2026-12-20',
                'mood' => $score,
            ])
            ->assertSessionHasErrors('mood');
    }

    $record = $user->dailyRecords()->whereDate('record_date', '2026-12-10')->first();

    foreach ([1, 5] as $score) {
        $this->actingAs($user)
            ->post(route('daily-records.skincare.store', $record), [
                'log_type' => $score === 1 ? 'morning' : 'evening',
                'skin_condition' => (string) $score,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
    }

    $this->assertDatabaseHas('skincare_logs', [
        'daily_record_id' => $record->id,
        'log_type' => 'morning',
        'skin_condition' => 1,
    ]);
    $this->assertDatabaseHas('skincare_logs', [
        'daily_record_id' => $record->id,
        'log_type' => 'evening',
        'skin_condition' => 5,
    ]);

    foreach (['0', '6'] as $score) {
        $this->actingAs($user)
            ->from(route('daily-records.show', $record))
            ->put(route('daily-records.skincare.update', [$record, $record->skincareLogs()->where('log_type', 'morning')->first()]), [
                'log_type' => 'morning',
                'skin_condition' => $score,
            ])
            ->assertSessionHasErrors('skin_condition');
    }
});

test('the same user cannot save two daily records on the same date', function () {
    $user = User::factory()->create();
    $user->dailyRecords()->create(['record_date' => '2026-12-04']);

    $this->actingAs($user)
        ->from(route('daily-records.create'))
        ->post(route('daily-records.store'), [
            'record_date' => '2026-12-04',
        ])
        ->assertSessionHasErrors('record_date');

    expect($user->dailyRecords()->count())->toBe(1);
});

test('the same log type cannot be saved twice on one day', function () {
    $user = User::factory()->create();
    $record = $user->dailyRecords()->create(['record_date' => '2026-12-05']);

    $this->actingAs($user)
        ->post(route('daily-records.skincare.store', $record), [
            'log_type' => 'morning',
            'skin_condition' => '3',
        ])
        ->assertRedirect();

    $this->actingAs($user)
        ->from(route('daily-records.skincare.create', [$record, 'log_type' => 'morning']))
        ->post(route('daily-records.skincare.store', $record), [
            'log_type' => 'morning',
            'skin_condition' => '2',
        ])
        ->assertSessionHasErrors('log_type');

    expect($record->skincareLogs()->count())->toBe(1);
});

test('another users skincare item cannot be attached to my log', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $record = $other->dailyRecords()->create(['record_date' => '2026-12-06']);
    $item = $owner->skincareItems()->create([
        'item_name' => '他人の美容液',
        'care_type' => 'special',
    ]);

    $this->actingAs($other)
        ->from(route('daily-records.skincare.create', [$record, 'log_type' => 'evening']))
        ->post(route('daily-records.skincare.store', $record), [
            'log_type' => 'evening',
            'item_ids' => [$item->id],
        ])
        ->assertSessionHasErrors('item_ids.0');

    $this->assertDatabaseMissing('skincare_logs', ['daily_record_id' => $record->id]);
    $this->assertDatabaseMissing('skincare_log_items', ['skincare_item_id' => $item->id]);
});

test('deleting a used skincare item archives it', function () {
    $user = User::factory()->create();
    $record = $user->dailyRecords()->create(['record_date' => '2026-12-07']);
    $item = $user->skincareItems()->create([
        'item_name' => '使用済み化粧水',
        'care_type' => 'regular',
    ]);
    $log = $record->skincareLogs()->create([
        'log_type' => 'evening',
        'skin_condition' => 3,
    ]);
    $log->items()->sync([$item->id]);

    $this->actingAs($user)
        ->delete(route('skincare-items.destroy', $item))
        ->assertRedirect();

    $fresh = $item->fresh();
    expect($fresh)->not->toBeNull()
        ->and($fresh->archived_at)->not->toBeNull();
    $this->assertDatabaseHas('skincare_log_items', [
        'skincare_log_id' => $log->id,
        'skincare_item_id' => $item->id,
    ]);
});
