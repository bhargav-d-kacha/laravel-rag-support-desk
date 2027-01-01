<?php

use App\Models\Document;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Laravel\Ai\Embeddings;
use Laravel\Ai\Prompts\EmbeddingsPrompt;

test('a visitor gets a workspace with a searchable sample document, without an account', function () {
    Embeddings::fake(fn (EmbeddingsPrompt $prompt) => array_map(fn () => axis(1), $prompt->inputs));

    $this->post(route('demo.store'))->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs(User::sole());
    expect(User::sole()->team->documents()->sole()->status)->toBe(Document::READY);
    $this->get(route('dashboard'))->assertOk();
});

test('opening the demo again keeps the same workspace', function () {
    Queue::fake();

    $this->post(route('demo.store'));
    $this->post(route('demo.store'))->assertRedirect(route('dashboard'));

    expect(Team::count())->toBe(1);
});

test('visitors get separate workspaces, and one address cannot create them without limit', function () {
    Queue::fake();

    foreach (range(1, 10) as $visit) {
        $this->post(route('demo.store'))->assertRedirect();
        auth()->logout();
    }

    expect(User::distinct()->count('team_id'))->toBe(10);
    $this->post(route('demo.store'))->assertTooManyRequests();
});

test('login and registration do not exist', function (string $path) {
    $this->get($path)->assertNotFound();
    $this->post($path)->assertNotFound();
})->with(['/login', '/register', '/forgot-password']);

test('MCP tokens can be created and only revoked by their owner', function () {
    $user = User::factory()->create();
    $foreign = User::factory()->create()->createToken('x')->accessToken;
    $this->actingAs($user);

    $this->post(route('connect.tokens.store'))->assertRedirect();
    $this->delete(route('connect.tokens.destroy', $foreign->id));

    expect($user->tokens()->sole()->abilities)->toBe(['mcp'])->and($foreign->fresh())->not->toBeNull();
    $this->get(route('connect.show'))->assertOk();
});

test('the explanation page is public', function () {
    $this->get(route('how-it-works'))->assertOk();
});
