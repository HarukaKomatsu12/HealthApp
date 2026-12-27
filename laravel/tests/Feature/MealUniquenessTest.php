<?php

use App\Models\DailyRecord;
use App\Models\User;

test('the same day cannot store two breakfasts', function () {
    $user = User::factory()->create();
    $record = $user->dailyRecords()->create(['record_date' => '2026-12-20']);

    $this->actingAs($user)
        ->post(route('daily-records.meals.store', $record), [
            'meal_type' => 'breakfast',
            'content' => 'ごはん',
        ])
        ->assertRedirect();

    $this->actingAs($user)
        ->from(route('daily-records.show', $record))
        ->post(route('daily-records.meals.store', $record), [
            'meal_type' => 'breakfast',
            'content' => 'パン',
        ])
        ->assertRedirect(route('daily-records.show', $record))
        ->assertSessionHasErrors([
            'meal_type' => 'すでに登録されています。内容を直す場合は編集してください。',
        ]);

    expect($record->meals()->where('meal_type', 'breakfast')->count())->toBe(1);
    $this->assertDatabaseMissing('meals', [
        'daily_record_id' => $record->id,
        'meal_type' => 'breakfast',
        'content' => 'パン',
    ]);
});

test('the same day can store two other meals', function () {
    $user = User::factory()->create();
    $record = $user->dailyRecords()->create(['record_date' => '2026-12-21']);

    $this->actingAs($user)
        ->post(route('daily-records.meals.store', $record), [
            'meal_type' => 'other',
            'content' => 'ヨーグルト',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->actingAs($user)
        ->post(route('daily-records.meals.store', $record), [
            'meal_type' => 'other',
            'content' => 'バナナ',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($record->meals()->where('meal_type', 'other')->count())->toBe(2);
    $this->assertDatabaseHas('meals', [
        'daily_record_id' => $record->id,
        'meal_type' => 'other',
        'content' => 'ヨーグルト',
    ]);
    $this->assertDatabaseHas('meals', [
        'daily_record_id' => $record->id,
        'meal_type' => 'other',
        'content' => 'バナナ',
    ]);
});

test('breakfast can be stored on different dates', function () {
    $user = User::factory()->create();
    $first = $user->dailyRecords()->create(['record_date' => '2026-12-22']);
    $second = $user->dailyRecords()->create(['record_date' => '2026-12-23']);

    $this->actingAs($user)
        ->post(route('daily-records.meals.store', $first), [
            'meal_type' => 'breakfast',
            'content' => 'トースト',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->actingAs($user)
        ->post(route('daily-records.meals.store', $second), [
            'meal_type' => 'breakfast',
            'content' => 'おにぎり',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('meals', [
        'daily_record_id' => $first->id,
        'meal_type' => 'breakfast',
        'content' => 'トースト',
    ]);
    $this->assertDatabaseHas('meals', [
        'daily_record_id' => $second->id,
        'meal_type' => 'breakfast',
        'content' => 'おにぎり',
    ]);
});

test('different users can store breakfast on the same date', function () {
    $firstUser = User::factory()->create();
    $secondUser = User::factory()->create();
    $firstRecord = $firstUser->dailyRecords()->create(['record_date' => '2026-12-24']);
    $secondRecord = $secondUser->dailyRecords()->create(['record_date' => '2026-12-24']);

    $this->actingAs($firstUser)
        ->post(route('daily-records.meals.store', $firstRecord), [
            'meal_type' => 'breakfast',
            'content' => '納豆ごはん',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->actingAs($secondUser)
        ->post(route('daily-records.meals.store', $secondRecord), [
            'meal_type' => 'breakfast',
            'content' => 'シリアル',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('meals', [
        'daily_record_id' => $firstRecord->id,
        'meal_type' => 'breakfast',
        'content' => '納豆ごはん',
    ]);
    $this->assertDatabaseHas('meals', [
        'daily_record_id' => $secondRecord->id,
        'meal_type' => 'breakfast',
        'content' => 'シリアル',
    ]);
    expect(DailyRecord::query()->whereDate('record_date', '2026-12-24')->count())->toBe(2);
});

test('creating a daily record cannot save two breakfasts at once', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('daily-records.create'))
        ->post(route('daily-records.store'), [
            'record_date' => '2026-12-25',
            'meals' => [
                ['meal_type' => 'breakfast', 'content' => 'ごはん'],
                ['meal_type' => 'breakfast', 'content' => 'パン'],
            ],
        ])
        ->assertRedirect(route('daily-records.create'))
        ->assertSessionHasErrors([
            'meals.1.meal_type' => 'すでに登録されています。内容を直す場合は編集してください。',
        ]);

    $this->assertDatabaseMissing('daily_records', [
        'user_id' => $user->id,
        'record_date' => '2026-12-25',
    ]);
});

test('creating a daily record can save two other meals at once', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('daily-records.store'), [
            'record_date' => '2026-12-26',
            'meals' => [
                ['meal_type' => 'other', 'content' => 'ヨーグルト'],
                ['meal_type' => 'other', 'content' => 'バナナ'],
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $record = $user->dailyRecords()->whereDate('record_date', '2026-12-26')->first();
    expect($record)->not->toBeNull()
        ->and($record->meals()->where('meal_type', 'other')->count())->toBe(2);
});
