<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordTest extends TestCase
{
    public function test_passwords_are_not_returned_when_user_validation_fails(): void
    {
        $admin = User::create(['id' => 'admin', 'name' => '管理者', 'password' => 'existing-test-password', 'role' => 1]);
        $hash = $admin->password;
        foreach ([
            ['invalid id', 'new-private-password'],
            ['admin', 'pw-short!'],
            ['admin', str_repeat('a', 65)],
        ] as [$id, $password]) {
            $this->actingAs($admin)->post('/admin/users/', [
                'no' => (string) $admin->no, 'id' => $id, 'name' => '管理者',
                'role' => '1', 'password' => $password,
            ])->assertStatus(422)->assertDontSee($password, false)->assertDontSee($hash, false)
                ->assertSessionMissing('_old_input.password');
        }
        $this->assertSame($hash, $admin->fresh()->password);
        $this->post('/admin/users/', [
            'no' => '', 'id' => 'newuser', 'name' => '新規', 'role' => '2', 'password' => '',
        ])->assertStatus(422);
        $this->assertSame(1, User::count());
        $this->post('/admin/logout/');
        $this->post('/admin/login/', ['username' => 'admin', 'password' => 'wrong-private-password'])
            ->assertStatus(422)->assertDontSee('wrong-private-password')->assertSessionMissing('_old_input.password');
    }

    public function test_initial_admin_command_stores_a_hash(): void
    {
        $password = 'initial-test-password';
        $this->artisan('site:admin', ['id' => 'admin'])
            ->expectsQuestion('表示名', '管理者')
            ->expectsQuestion('パスワード（12〜64文字）', $password)
            ->expectsConfirmation('最初の管理者をこのDBに作成しますか？', 'yes')
            ->expectsOutput('管理者を作成しました。')
            ->assertSuccessful();

        $admin = User::sole();
        $this->assertNotSame($password, $admin->password);
        $this->assertTrue(Hash::check($password, $admin->password));
        $this->post('/admin/login/', ['username' => 'admin', 'password' => $password])->assertStatus(303);
        $this->assertAuthenticatedAs($admin);
    }

    public function test_migration_preserves_passwords_and_article_references_on_retry(): void
    {
        $admin = User::create(['id' => 'admin', 'name' => '管理者', 'password' => 'already-hashed-password', 'role' => 1]);
        $adminHash = $admin->password;
        $password = '$2-legacy-password-123';
        $no = DB::table('users')->insertGetId(['id' => 'writer', 'name' => 'ライター', 'password' => $password, 'role' => 2], 'no');
        $article = Article::create(['title' => '本文', 'slug' => null, 'body' => '<p>内容</p>', 'author' => $no]);
        $beforeArticle = $article->fresh()->getRawOriginal();
        $beforeUser = (array) DB::table('users')->where('no', $no)->first();

        $migration = require database_path('migrations/2026_12_10_000000_hash_user_passwords.php');
        $migration->up();

        $afterUser = (array) DB::table('users')->where('no', $no)->first();
        $hash = $afterUser['password'];
        $this->assertNotSame($password, $hash);
        $this->assertTrue(Hash::check($password, $hash));
        unset($beforeUser['password'], $afterUser['password']);
        $this->assertSame($beforeUser, $afterUser);
        $this->assertSame($beforeArticle, $article->fresh()->getRawOriginal());
        $this->assertSame($adminHash, $admin->fresh()->password);

        $migration->up();
        $this->assertSame($hash, User::findOrFail($no)->password);
        $this->post('/admin/login/', ['username' => 'writer', 'password' => $password])->assertStatus(303);
        $this->assertAuthenticatedAs(User::findOrFail($no));
    }
}
