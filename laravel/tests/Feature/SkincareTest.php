<?php

use App\Models\SkincareItem;
use App\Models\User;

test('morning and evening logs can be saved and a second morning is rejected', function () {
    $user = User::factory()->create();
    $record = $user->dailyRecords()->create(['record_date' => '2026-11-20']);
    $item = $user->skincareItems()->create([
        'item_name' => '化粧水',
        'care_type' => 'regular',
    ]);

    $this->actingAs($user)
        ->post(route('daily-records.skincare.store', $record), [
            'log_type' => 'morning',
            'skin_condition' => '4',
            'memo' => 'しっとり',
            'item_ids' => [$item->id],
        ])
        ->assertRedirect(route('daily-records.show', $record));

    $this->assertDatabaseHas('skincare_logs', [
        'daily_record_id' => $record->id,
        'log_type' => 'morning',
        'skin_condition' => 4,
    ]);
    $this->assertDatabaseHas('skincare_log_items', [
        'skincare_item_id' => $item->id,
    ]);

    $this->actingAs($user)
        ->post(route('daily-records.skincare.store', $record), [
            'log_type' => 'morning',
            'skin_condition' => '3',
        ])
        ->assertSessionHasErrors('log_type');

    $this->actingAs($user)
        ->post(route('daily-records.skincare.store', $record), [
            'log_type' => 'evening',
        ])
        ->assertRedirect(route('daily-records.show', $record));
});

test('a skincare log can be saved without products', function () {
    $user = User::factory()->create();
    $record = $user->dailyRecords()->create(['record_date' => '2026-11-21']);

    $this->actingAs($user)
        ->post(route('daily-records.skincare.store', $record), [
            'log_type' => 'evening',
            'skin_condition' => '',
            'memo' => '',
        ])
        ->assertRedirect(route('daily-records.show', $record));

    $this->assertDatabaseHas('skincare_logs', [
        'daily_record_id' => $record->id,
        'log_type' => 'evening',
        'skin_condition' => null,
        'memo' => null,
    ]);
});

test('another user cannot use or see someone elses skincare item', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $record = $other->dailyRecords()->create(['record_date' => '2026-11-22']);
    $item = $owner->skincareItems()->create([
        'item_name' => '美容液',
        'care_type' => 'special',
    ]);

    $this->actingAs($other)
        ->from(route('daily-records.skincare.create', [$record, 'log_type' => 'morning']))
        ->post(route('daily-records.skincare.store', $record), [
            'log_type' => 'morning',
            'item_ids' => [$item->id],
        ])
        ->assertSessionHasErrors('item_ids.0');

    $this->assertDatabaseMissing('skincare_log_items', [
        'skincare_item_id' => $item->id,
    ]);

    $this->actingAs($other)
        ->get(route('skincare-items.edit', $item))
        ->assertNotFound();
});

test('an item with history is archived instead of deleted', function () {
    $user = User::factory()->create();
    $record = $user->dailyRecords()->create(['record_date' => '2026-11-23']);
    $item = $user->skincareItems()->create([
        'item_name' => 'パック',
        'care_type' => 'special',
    ]);

    $this->actingAs($user)->post(route('daily-records.skincare.store', $record), [
        'log_type' => 'morning',
        'item_ids' => [$item->id],
    ]);

    $this->actingAs($user)
        ->delete(route('skincare-items.destroy', $item))
        ->assertRedirect();
    expect($item->fresh()->archived_at)->not->toBeNull();
    $this->assertDatabaseHas('skincare_items', ['id' => $item->id, 'item_name' => 'パック']);

    $this->actingAs($user)
        ->get(route('daily-records.skincare.create', [$record, 'log_type' => 'evening']))
        ->assertOk()
        ->assertDontSee('パック');

    $this->actingAs($user)
        ->get(route('daily-records.show', $record))
        ->assertOk()
        ->assertSee('パック')
        ->assertSee('使用停止');
});

test('deleting a daily record removes meals and skincare history but keeps the item', function () {
    $user = User::factory()->create();
    $record = $user->dailyRecords()->create(['record_date' => '2026-11-25']);
    $item = $user->skincareItems()->create([
        'item_name' => '乳液',
        'care_type' => 'regular',
    ]);
    $record->meals()->create(['meal_type' => 'lunch', 'content' => 'うどん']);
    $log = $record->skincareLogs()->create(['log_type' => 'evening', 'skin_condition' => 5]);
    $log->items()->sync([$item->id]);

    $this->actingAs($user)
        ->delete(route('daily-records.destroy', $record))
        ->assertRedirect(route('daily-records.index'));

    $this->assertDatabaseMissing('daily_records', ['id' => $record->id]);
    $this->assertDatabaseMissing('meals', ['daily_record_id' => $record->id]);
    $this->assertDatabaseMissing('skincare_logs', ['id' => $log->id]);
    $this->assertDatabaseMissing('skincare_log_items', ['skincare_log_id' => $log->id]);
    $this->assertDatabaseHas('skincare_items', ['id' => $item->id, 'item_name' => '乳液']);
});
