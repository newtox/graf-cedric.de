<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use App\Models\Tag;
use App\Models\Company;
use App\Models\Game;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPermissionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function userWithRole(?string $role): User
    {
        $user = User::factory()->create();

        if ($role) {
            $user->assignRole($role);
        }

        return $user;
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin/games/create')->assertRedirect('/login');
    }

    public function test_user_without_role_cannot_create_games(): void
    {
        $this->actingAs($this->userWithRole(null))
            ->get('/admin/games/create')
            ->assertForbidden();
    }

    public function test_editor_can_create_game_with_existing_companies(): void
    {
        $developer = Company::factory()->create();
        $publisher = Company::factory()->create();

        $this->actingAs($this->userWithRole('Editor'))
            ->post('/admin/games', [
                'title' => 'Retro Racer',
                'developer_mode' => 'existing',
                'developer_existing_id' => $developer->id,
                'publisher_mode' => 'existing',
                'publisher_existing_id' => $publisher->id,
            ])
            ->assertRedirect(route('admin.games.index'));

        $this->assertDatabaseHas('games', [
            'title' => 'Retro Racer',
            'slug' => 'retro-racer',
            'developer_company_id' => $developer->id,
            'publisher_company_id' => $publisher->id,
        ]);
    }

    public function test_editor_can_create_game_with_new_company(): void
    {
        $publisher = Company::factory()->create();

        $this->actingAs($this->userWithRole('Editor'))
            ->post('/admin/games', [
                'title' => 'Retro Racer',
                'developer_mode' => 'new',
                'developer_name' => 'Brand New Studio',
                'publisher_mode' => 'existing',
                'publisher_existing_id' => $publisher->id,
            ])
            ->assertRedirect(route('admin.games.index'));

        $this->assertDatabaseHas('companies', ['name' => 'Brand New Studio']);
    }

    public function test_editor_cannot_delete_games(): void
    {
        $game = Game::factory()->create();

        $this->actingAs($this->userWithRole('Editor'))
            ->delete('/admin/games/'.$game->id)
            ->assertForbidden();

        $this->assertDatabaseHas('games', ['id' => $game->id]);
    }

    public function test_admin_can_delete_games(): void
    {
        $game = Game::factory()->create();

        $this->actingAs($this->userWithRole('Admin'))
            ->delete('/admin/games/'.$game->id)
            ->assertRedirect(route('admin.games.index'));

        $this->assertDatabaseMissing('games', ['id' => $game->id]);
    }

    public function test_editor_cannot_manage_users(): void
    {
        $this->actingAs($this->userWithRole('Editor'))
            ->get('/admin/users')
            ->assertForbidden();
    }

    public function test_admin_can_list_and_create_users(): void
    {
        $admin = $this->userWithRole('Admin');

        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/users/create')->assertOk();
    }

    public function test_editor_can_open_admin_lists(): void
    {
        $editor = $this->userWithRole('Editor');

        $this->actingAs($editor)->get('/admin/games')->assertOk();
        $this->actingAs($editor)->get('/admin/companies')->assertOk();
        $this->actingAs($editor)->get('/admin/tags')->assertOk();
    }

    public function test_updating_a_game_removes_unchecked_tags_and_the_old_thumbnail(): void
    {
        Storage::fake('public');
        $game = Game::factory()->create(['thumbnail' => UploadedFile::fake()->image('old.png')->store('games', 'public')]);
        $game->tags()->attach(Tag::factory()->create());
        $old = $game->getRawOriginal('thumbnail');

        $this->actingAs($this->userWithRole('Admin'))->put('/admin/games/'.$game->id, [
            'title' => $game->title,
            'developer_mode' => 'existing',
            'developer_existing_id' => $game->developer_company_id,
            'publisher_mode' => 'existing',
            'publisher_existing_id' => $game->publisher_company_id,
            'thumbnail' => UploadedFile::fake()->image('new.png'),
        ])->assertSessionHasNoErrors()->assertRedirect('/admin/games');

        $this->assertSame(0, $game->tags()->count());
        Storage::disk('public')->assertMissing($old);
        $new = $game->fresh()->getRawOriginal('thumbnail');
        Storage::disk('public')->assertExists($new);

        $this->delete('/admin/games/'.$game->id)->assertRedirect('/admin/games');
        Storage::disk('public')->assertMissing($new);
    }
}
