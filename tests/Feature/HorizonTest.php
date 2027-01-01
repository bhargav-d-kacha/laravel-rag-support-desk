<?php

use App\Models\User;

beforeEach(fn () => config(['resolvedesk.horizon_emails' => ['owner@example.com']]));

it('opens the Horizon dashboard for a listed user', function () {
    $this->actingAs(User::factory()->create(['email' => 'owner@example.com']))
        ->get('/horizon')
        ->assertOk();
});

it('returns 403 for a user who is not listed', function (string $email) {
    $this->actingAs(User::factory()->create(['email' => $email]))
        ->get('/horizon')
        ->assertForbidden();
})->with([
    'another email' => 'agent@example.com',
    'the same email in a different letter case' => 'Owner@example.com',
]);

it('returns 403 for guests', function () {
    $this->get('/horizon')->assertForbidden();
});
