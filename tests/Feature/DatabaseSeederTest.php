<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_seeder_creates_only_admin_and_agents_and_is_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 3);
        $this->assertSame(2, User::where('rol', 'agente')->count());
        $this->assertSame(1, User::where('rol', 'admin')->count());
        $this->assertDatabaseCount('departamentos', 0);
        $this->assertDatabaseCount('pedimentos', 0);
        $this->assertDatabaseCount('coves', 0);
        $this->assertDatabaseCount('dodas', 0);
        $this->assertDatabaseCount('document_events', 0);

        $this->assertDatabaseHas('users', [
            'email' => 'admin@aduanasim.com',
            'rol' => 'admin',
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'agente01@aduanasim.com',
            'rol' => 'agente',
        ]);

        $initialCounts = [
            'users' => DB::table('users')->count(),
            'departamentos' => DB::table('departamentos')->count(),
            'pedimentos' => DB::table('pedimentos')->count(),
            'coves' => DB::table('coves')->count(),
            'dodas' => DB::table('dodas')->count(),
            'document_events' => DB::table('document_events')->count(),
            'cat_aduanas' => DB::table('cat_aduanas')->count(),
            'cat_paises' => DB::table('cat_paises')->count(),
            'cat_restricciones' => DB::table('cat_restricciones')->count(),
        ];

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($initialCounts, [
            'users' => DB::table('users')->count(),
            'departamentos' => DB::table('departamentos')->count(),
            'pedimentos' => DB::table('pedimentos')->count(),
            'coves' => DB::table('coves')->count(),
            'dodas' => DB::table('dodas')->count(),
            'document_events' => DB::table('document_events')->count(),
            'cat_aduanas' => DB::table('cat_aduanas')->count(),
            'cat_paises' => DB::table('cat_paises')->count(),
            'cat_restricciones' => DB::table('cat_restricciones')->count(),
        ]);
    }

    public function test_seeders_do_not_replace_existing_fixture_passwords(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin conservado',
            'email' => 'admin@aduanasim.com',
            'password' => Hash::make('PasswordPersonal123!'),
            'rol' => 'admin',
        ]);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($admin->id, User::where('email', 'admin@aduanasim.com')->value('id'));
        $this->assertTrue(Hash::check('PasswordPersonal123!', $admin->fresh()->password));
    }
}
