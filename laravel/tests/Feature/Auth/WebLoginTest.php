<?php

use App\Models\User;

test('login screen can be rendered', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('登録したメールアドレスとパスワードでログインしてください。');
});

test('register screen can be rendered', function () {
    $this->get('/register')->assertOk()->assertSee('新規登録');
});

test('users can register and land on records', function () {
    $this->post('/register', [
        'name' => '遥',
        'email' => 'Haruka@Example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertRedirect(route('daily-records.index', absolute: false));

    $this->assertAuthenticated();
    $this->assertDatabaseHas('users', ['email' => 'haruka@example.com']);
});

test('users can log in and log out', function () {
    $user = User::factory()->create([
        'email' => 'user@example.com',
        'password' => 'password123',
    ]);

    $this->post('/login', [
        'email' => 'User@Example.com',
        'password' => 'password123',
    ])->assertRedirect(route('daily-records.index', absolute: false));

    $this->assertAuthenticatedAs($user);

    $this->post('/logout')->assertRedirect(route('login'));
    $this->assertGuest();
});

test('wrong password shows an error and stays logged out', function () {
    User::factory()->create([
        'email' => 'user@example.com',
        'password' => 'password123',
    ]);

    $this->from('/login')
        ->post('/login', ['email' => 'user@example.com', 'password' => 'wrong'])
        ->assertRedirect('/login')
        ->assertSessionHasErrors(['email' => 'メールアドレスまたはパスワードが違います。']);

    $this->assertGuest();
});

test('login is throttled after five failures', function () {
    User::factory()->create([
        'email' => 'user@example.com',
        'password' => 'password123',
    ]);

    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', ['email' => 'user@example.com', 'password' => 'wrong']);
    }

    $this->post('/login', ['email' => 'user@example.com', 'password' => 'wrong'])
        ->assertSessionHasErrors('email');
    expect(session('errors')->first('email'))->toContain('試行回数が多すぎます');
});

test('guests are sent to login', function () {
    $this->get('/')->assertRedirect(route('login'));
    $this->get(route('daily-records.index'))->assertRedirect(route('login'));
});

test('logged in user visiting top page goes to records', function () {
    $this->actingAs(User::factory()->create())
        ->get('/')
        ->assertRedirect(route('daily-records.index', absolute: false));
});
