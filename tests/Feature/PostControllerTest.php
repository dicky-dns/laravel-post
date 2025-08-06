<?php

namespace Tests\Feature;

use App\Http\Enums\PostStatus;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_can_get_posts(): void
    {
        Post::factory()->count(3)->create([
            'user_id' => $this->user->id,
            'status' => PostStatus::Published->value,
        ]);

        $response = $this->actingAs($this->user)->getJson(route('posts.index'));

        $response->assertOk()
            ->assertJsonFragment(['success' => true]);
    }

    public function test_can_show_post_detail(): void
    {
        $post = Post::factory()->create([
            'user_id' => $this->user->id,
            'status' => PostStatus::Published->value,
        ]);

        $response = $this->actingAs($this->user)->getJson(route('posts.show', $post->id));

        $response->assertOk()
            ->assertJsonFragment(['success' => true])
            ->assertJsonFragment(['title' => $post->title]);
    }

    public function test_cannot_show_draft_or_scheduled_post(): void
    {
        $draft = Post::factory()->create([
            'user_id' => $this->user->id,
            'status' => PostStatus::Draft->value,
        ]);

        $response = $this->actingAs($this->user)->getJson(route('posts.show', $draft->id));

        $response->assertJsonFragment(['success' => false]);
    }

    public function test_can_create_post_as_draft(): void
    {
        $payload = [
            'title' => 'Test Draft Post',
            'content' => 'Some draft content',
        ];

        $response = $this->actingAs($this->user)->postJson(route('posts.store'), $payload);

        $response->assertCreated()
            ->assertJsonFragment(['success' => true]);

        $this->assertDatabaseHas('posts', [
            'title' => $payload['title'],
            'status' => PostStatus::Draft->value,
            'user_id' => $this->user->id,
        ]);
    }

    public function test_can_create_post_as_scheduled(): void
    {
        $payload = [
            'title' => 'Scheduled Post',
            'content' => 'Post content here',
            'published_at' => now()->addDay()->toDateTimeString(),
        ];

        $response = $this->actingAs($this->user)->postJson(route('posts.store'), $payload);

        $response->assertCreated()
            ->assertJsonFragment(['success' => true]);

        $this->assertDatabaseHas('posts', [
            'title' => $payload['title'],
            'status' => PostStatus::Scheduled->value,
            'user_id' => $this->user->id,
        ]);
    }

    public function test_can_update_own_post(): void
    {
        $post = Post::factory()->create([
            'user_id' => $this->user->id,
            'status' => PostStatus::Draft->value,
        ]);

        $payload = [
            'title' => 'Updated Title',
            'content' => 'Updated Content',
            'published_at' => now()->addDay()->toDateTimeString(),
        ];

        $response = $this->actingAs($this->user)->putJson(route('posts.update', $post->id), $payload);

        $response->assertOk()
            ->assertJsonFragment(['success' => true]);

        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'title' => $payload['title'],
            'status' => PostStatus::Scheduled->value,
        ]);
    }

    public function test_cannot_update_others_post(): void
    {
        $otherUser = User::factory()->create();

        $post = Post::factory()->create([
            'user_id' => $otherUser->id,
        ]);

        $payload = [
            'title' => 'Should Fail',
            'content' => 'Denied',
        ];

        $response = $this->actingAs($this->user)->putJson(route('posts.update', $post->id), $payload);

        $response->assertJsonFragment(['success' => false]);
    }

    public function test_can_delete_own_post(): void
    {
        $post = Post::factory()->create([
            'user_id' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)->deleteJson(route('posts.destroy', $post->id));

        $response->assertOk()
            ->assertJsonFragment(['success' => true]);

        $this->assertDatabaseMissing('posts', [
            'id' => $post->id,
        ]);
    }

    public function test_cannot_delete_others_post(): void
    {
        $otherUser = User::factory()->create();

        $post = Post::factory()->create([
            'user_id' => $otherUser->id,
        ]);

        $response = $this->actingAs($this->user)->deleteJson(route('posts.destroy', $post->id));

        $response->assertJsonFragment(['success' => false]);

        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
        ]);
    }
}
