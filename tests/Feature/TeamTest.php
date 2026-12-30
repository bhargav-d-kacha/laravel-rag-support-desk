<?php

use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\URL;

$details = ['name' => 'New', 'email' => 'new@example.com', 'password' => 'password', 'password_confirmation' => 'password'];

test('a new account gets its own team', function () use ($details) {
    $this->post(route('register.store'), $details);

    expect(User::sole()->team->name)->toBe("New's team");
});

test('an invited colleague joins the team', function () use ($details) {
    $team = Team::factory()->create();

    $this->get(URL::temporarySignedRoute('team.join', now()->addDay(), $team))->assertRedirect(route('register'));
    $this->post(route('register.store'), $details);

    expect(User::sole()->team_id)->toBe($team->id);
});

test('an invitation cannot be forged', function () {
    $this->get(route('team.join', Team::factory()->create()))->assertForbidden();
});

test('tokens can be created and only revoked by their owner', function () {
    $user = User::factory()->create();
    $foreign = User::factory()->create()->createToken('x')->accessToken;
    $this->actingAs($user);

    $this->post(route('team.tokens.store'), ['name' => 'Site', 'ability' => 'tickets'])->assertRedirect();
    $this->post(route('team.tokens.store'), ['name' => 'Bad', 'ability' => '*'])->assertSessionHasErrors('ability');
    $this->delete(route('team.tokens.destroy', $foreign->id));

    expect($user->tokens()->sole()->abilities)->toBe(['tickets'])->and($foreign->fresh())->not->toBeNull();
    $this->get(route('team.show'))->assertOk();
});
