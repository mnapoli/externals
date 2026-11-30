<?php

declare(strict_types=1);

use App\Actions\GetOrCreateUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('guests are sent to log in', function (): void {
    $this->get('/settings')->assertRedirect(route('login'));
});

test('the settings list the verified addresses of the account', function (): void {
    $user = app(GetOrCreateUser::class)->handle('42', 'joe', 'joe@example.com', ['joe@example.com', 'joe@php.net']);

    $this->actingAs($user)->get('/settings')
        ->assertOk()
        ->assertSee('joe@example.com')
        ->assertSee('joe@php.net');
});

test('the public profile can be turned off and on', function (): void {
    $user = User::factory()->create();

    Livewire::actingAs($user)->test('pages.settings')->set('publicProfile', false);
    expect($user->fresh()->profileHidden)->toBeTrue();

    Livewire::actingAs($user)->test('pages.settings')->assertSet('publicProfile', false)->set('publicProfile', true);
    expect($user->fresh()->profileHidden)->toBeFalse();
});
