<?php

use App\Models\DailyRecord;
use App\Models\User;

test('user can create, view, update, and delete a record', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('daily-records.store'), [
            'record_date' => '2026-11-24',
            'sleep_hours' => '7.5',
            'active_calories_kcal' => '320',
            'mood' => '4',
            'memo' => '散歩した',
        ])
        ->assertRedirect();

    $record = DailyRecord::query()->first();
    expect($record)->not->toBeNull()
        ->and($record->user_id)->toBe($user->id)
        ->and($record->memo)->toBe('散歩した');

    $this->actingAs($user)
        ->get(route('daily-records.show', $record))
        ->assertOk()
        ->assertSee('散歩した');

    $this->actingAs($user)
        ->put(route('daily-records.update', $record), [
            'record_date' => '2026-11-24',
            'sleep_hours' => '8.0',
            'active_calories_kcal' => '400',
            'mood' => '3',
            'memo' => '更新した',
        ])
        ->assertRedirect(route('daily-records.show', $record))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('daily_records', [
        'id' => $record->id,
        'memo' => '更新した',
    ]);

    $this->actingAs($user)
        ->post(route('daily-records.meals.store', $record), [
            'meal_type' => 'breakfast',
            'content' => 'ごはん',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('meals', [
        'daily_record_id' => $record->id,
        'meal_type' => 'breakfast',
        'content' => 'ごはん',
    ]);

    $meal = $record->meals()->first();

    $this->actingAs($user)
        ->delete(route('daily-records.meals.destroy', [$record, $meal]))
        ->assertRedirect();

    $this->assertDatabaseMissing('meals', ['id' => $meal->id]);

    $this->actingAs($user)
        ->delete(route('daily-records.destroy', $record))
        ->assertRedirect(route('daily-records.index'));

    $this->assertDatabaseMissing('daily_records', ['id' => $record->id]);
});

test('the same date cannot be saved twice for one user', function () {
    $user = User::factory()->create();
    $user->dailyRecords()->create([
        'record_date' => '2026-11-24',
        'mood' => 3,
    ]);

    $this->actingAs($user)
        ->from(route('daily-records.create'))
        ->post(route('daily-records.store'), [
            'record_date' => '2026-11-24',
            'mood' => '4',
        ])
        ->assertRedirect(route('daily-records.create'))
        ->assertSessionHasErrors('record_date');
});

test('a user cannot open another users record', function () {
    $owner = User::factory()->create();
    $record = $owner->dailyRecords()->create([
        'record_date' => '2026-11-24',
        'mood' => 4,
    ]);

    $this->actingAs(User::factory()->create())
        ->get(route('daily-records.show', $record))
        ->assertNotFound();

    $this->actingAs(User::factory()->create())
        ->delete(route('daily-records.destroy', $record))
        ->assertNotFound();

    $this->assertDatabaseHas('daily_records', ['id' => $record->id]);
});
