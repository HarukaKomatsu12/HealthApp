<?php

uses(Tests\TestCase::class);

test('tests use the mysql database laravel_test', function () {
    expect(config('database.default'))->toBe('mysql')
        ->and(config('database.connections.mysql.database'))->toBe('laravel_test');
});
