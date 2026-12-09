<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use App\Services\ArticleContent;
use App\Services\ArticleEditor;
use App\Services\ArticleImageUpload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SiteTest extends TestCase
{
    private function user(string $id = 'writer', int $role = 2): User
    {
        return User::create(['id' => $id, 'name' => 'テスト利用者', 'password' => 'test-password-123', 'role' => $role]);
    }

    private function article(User $user, array $attributes = []): Article
    {
        return Article::create($attributes + ['title' => '通勤の会話', 'slug' => 'commute-talk', 'body' => '<img src="/images/commute.webp" alt="通勤"><h2>朝の話</h2><p>会話のヒント</p>',
            'labels' => ['彼のことを知る'], 'tags' => ['通勤', '会話'], 'top' => true, 'pick' => true, 'author' => $user->no, 'publish_at' => now()->subDay()]);
    }

    private function row(Article $article): array
    {
        return ['title' => $article->title, 'slug' => $article->slug ?? '', 'labels' => implode('、', $article->labels), 'tags' => implode('、', $article->tags),
            'publishAt' => $article->publish_at?->format('Y-m-d\TH:i') ?? '', 'top' => '1', 'pick' => '1', 'author' => (string) $article->author];
    }

    private function saveRow(Article $article, array $changes = [], ?string $revision = null)
    {
        return $this->post('/admin/articles/', ['no' => (string) $article->no,
            'revision' => $revision ?? app(ArticleEditor::class)->revision($article), 'row' => array_replace($this->row($article), $changes)]);
    }

    private function png(): UploadedFile
    {
        $path = $this->testPublic.'/file-'.bin2hex(random_bytes(4)).'.png';
        file_put_contents($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lXcAAAAASUVORK5CYII='));

        return new UploadedFile($path, 'example.png', 'image/png', null, true);
    }

    public function test_public_pages_preserve_layout_and_hide_unpublished_articles(): void
    {
        $user = $this->user();
        $this->article($user);
        $this->article($user, ['slug' => 'draft', 'title' => '非公開の下書き', 'publish_at' => null]);
        $this->article($user, ['slug' => 'future', 'title' => '未来の記事', 'publish_at' => now()->addDay()]);
        foreach (['/', '/articles/', '/articles/commute-talk/', '/search/?q=通勤'] as $url) {
            $this->get($url)->assertOk()->assertSee('通勤の会話')->assertSee('/images/tree.png', false)->assertDontSee('非公開の下書き')->assertDontSee('未来の記事');
        }
        $this->get('/articles/draft/')->assertNotFound();
        $this->get('/articles/future/')->assertNotFound();
        $this->get('/articles/?page=0')->assertNotFound();
        $this->get('/articles/?page=abc')->assertBadRequest();
        $this->get('/search/?q[]=x')->assertBadRequest();
        $this->get('/search/?q='.str_repeat('a', 101))->assertBadRequest();
        $this->get('/articles/commute-talk/')->assertSee('article-section-1')->assertSee('https://otome.satoppy.com', false);
    }

    public function test_login_logout_and_rate_limit(): void
    {
        $user = $this->user();
        $this->get('/admin/articles/')->assertRedirect(route('login'));
        $this->post('/admin/login/', ['username' => 'writer', 'password' => 'test-password-123'])->assertStatus(303);
        $this->assertAuthenticatedAs($user);
        $this->get('/admin/articles/')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->post('/admin/logout/')->assertStatus(303);
        $this->assertGuest();
        for ($n = 0; $n < 5; $n++) {
            $this->post('/admin/login/', ['username' => 'writer', 'password' => 'bad'])->assertStatus(422);
        }
        $this->post('/admin/login/', ['username' => 'writer', 'password' => 'bad'])->assertStatus(429);
    }

    public function test_password_changes_are_hashed_hidden_and_used_to_log_in(): void
    {
        $admin = $this->user('admin', 1);
        $writer = $this->user();
        $oldPassword = 'test-password-123';
        foreach (['$2-test-password-123', '$argon-test-password-123', str_repeat('あ', 63).'い',
            password_hash('another-test-password', PASSWORD_BCRYPT, ['cost' => 4])] as $password) {
            $this->actingAs($admin)->post('/admin/users/', [
                'no' => (string) $writer->no, 'id' => $writer->id, 'name' => $writer->name,
                'role' => '2', 'password' => $password,
            ])->assertStatus(303);
            $hash = $writer->fresh()->password;
            $this->assertNotSame($password, $hash);
            $this->assertTrue(Hash::check($password, $hash));
            $this->assertSame('argon2id', Hash::info($hash)['algoName']);
            $this->get('/admin/users/')->assertOk()->assertDontSee($password)->assertDontSee($hash, false)
                ->assertSee('type="password"', false)->assertSee('変更する場合のみ入力');
            $this->post('/admin/logout/')->assertStatus(303);
            $this->post('/admin/login/', ['username' => $writer->id, 'password' => $oldPassword])->assertStatus(422);
            if (str_starts_with($password, 'あ')) {
                $this->post('/admin/login/', ['username' => $writer->id, 'password' => str_repeat('あ', 63).'う'])->assertStatus(422);
            }
            $this->assertGuest();
            $this->post('/admin/login/', ['username' => $writer->id, 'password' => $password])->assertStatus(303);
            $this->assertAuthenticatedAs($writer);
            $this->post('/admin/logout/')->assertStatus(303);
            $oldPassword = $password;
        }
    }

    public function test_writer_cannot_manage_users_or_delete_them(): void
    {
        $writer = $this->user();
        $admin = $this->user('admin', 1);
        $this->actingAs($writer)->get('/admin/users/')->assertForbidden();
        $this->post('/admin/users/', ['id' => 'hacker'])->assertForbidden();
        $this->post('/admin/users/'.$admin->no.'/delete/')->assertForbidden();
        $this->assertSame(2, User::count());
    }

    public function test_article_and_user_new_rows_are_temporary(): void
    {
        $this->actingAs($this->user('admin', 1));
        $this->get('/admin/articles/?new=1')->assertOk()->assertSee('取消');
        $this->get('/admin/users/?new=1')->assertOk()->assertSee('取消');
        $this->assertSame(0, Article::count());
        $this->assertSame(1, User::count());
        $this->post('/admin/articles/', ['no' => '', 'revision' => '', 'row' => ['title' => '', 'slug' => '', 'labels' => '', 'tags' => '', 'publishAt' => '', 'author' => '1']])->assertStatus(303);
        $this->assertSame(1, Article::count());
        $this->assertNull(Article::first()->slug);
    }

    public function test_row_save_preserves_other_articles_body_and_publication_seconds(): void
    {
        $user = $this->user();
        $a = $this->article($user, ['publish_at' => '2026-01-01 12:34:56']);
        $b = $this->article($user, ['slug' => 'other']);
        $before = $b->fresh()->getRawOriginal();
        $this->actingAs($user);
        $this->saveRow($a, ['title' => '変更しました', 'tags' => '#日本語、会話'])->assertStatus(303);
        $this->assertSame($before, $b->fresh()->getRawOriginal());
        $this->assertSame($a->body, $a->fresh()->body);
        $this->assertSame('56', $a->fresh()->publish_at->format('s'));
        $this->assertSame('["日本語","会話"]', $a->fresh()->getRawOriginal('tags'));
    }

    public function test_stale_list_and_editor_saves_are_rejected(): void
    {
        $user = $this->user();
        $a = $this->article($user);
        $revision = app(ArticleEditor::class)->revision($a);
        $a->update(['body' => $a->body.'<p>別画面の追記</p>']);
        $this->actingAs($user);
        $this->saveRow($a, ['title' => '古い入力'], $revision)->assertStatus(409);
        $this->post('/admin/articles/'.$a->no.'/edit/', ['title' => '古い入力', 'body' => '<p>古い本文</p>', 'revision' => $revision])->assertStatus(409);
        $this->assertStringContainsString('別画面の追記', $a->fresh()->body);
    }

    public function test_publication_and_length_validation(): void
    {
        $user = $this->user();
        $a = $this->article($user, ['publish_at' => null, 'body' => '']);
        $this->actingAs($user);
        $this->saveRow($a, ['publishAt' => '2026-12-10T10:00'])->assertStatus(422)->assertSee('本文に画像');
        foreach ([
            ['title' => str_repeat('あ', 129)], ['slug' => str_repeat('a', 33)],
            ['tags' => str_repeat('あ', 30).'、'.str_repeat('い', 30).'、'.str_repeat('う', 30).'、'.str_repeat('え', 30)],
            ['labels' => str_repeat('あ', 129)], ['publishAt' => '2026-02-30T00:00'], ['author' => '999'],
        ] as $row) {
            $this->saveRow($a, $row)->assertStatus(422);
        }
        $a->update(['body' => '<img src="/images/commute.webp" alt=""><p>本文</p>']);
        $this->saveRow($a, ['publishAt' => '2026-12-10T10:00'])->assertStatus(303);
    }

    public function test_editor_saves_body_and_protects_title_length(): void
    {
        $user = $this->user();
        $article = $this->article($user);
        $this->actingAs($user);
        $url = '/admin/articles/'.$article->no.'/edit/';
        $this->get($url)->assertOk()->assertSee('画像を挿入')->assertSee('data-insert-tag="h2"', false);
        $this->post($url, ['title' => str_repeat('あ', 129), 'body' => $article->body, 'revision' => app(ArticleEditor::class)->revision($article)])->assertStatus(422);
        $this->post($url, ['title' => '新しい本文', 'body' => $article->body.'<p>追記</p>', 'revision' => app(ArticleEditor::class)->revision($article)])->assertStatus(303);
        $this->assertStringContainsString('追記', $article->fresh()->body);
    }

    public function test_user_row_save_preserves_article_reference_and_blank_password(): void
    {
        $admin = $this->user('admin', 1);
        $writer = $this->user();
        $article = $this->article($writer);
        $this->actingAs($admin)->get('/admin/users/')->assertOk()->assertSee('担当記事あり')->assertSee('ログイン中');
        $this->post('/admin/users/', ['no' => (string) $writer->no, 'id' => 'changed', 'password' => '', 'name' => '新しい名前', 'role' => '2'])->assertStatus(303);
        $this->assertSame('changed', $writer->fresh()->id);
        $this->assertSame($writer->password, $writer->fresh()->password);
        $this->assertSame($writer->no, $article->fresh()->author);
        $this->post('/admin/users/'.$writer->no.'/delete/')->assertStatus(303)->assertSessionHas('error');
        $this->post('/admin/users/'.$admin->no.'/delete/')->assertSessionHas('error');
        $this->post('/admin/users/', ['no' => (string) $admin->no, 'id' => 'admin', 'password' => '', 'name' => '管理者', 'role' => '2'])->assertStatus(422);
        $this->assertSame(2, User::count());
        $this->post('/admin/users/', ['no' => '', 'id' => 'newuser', 'password' => 'test-new-password', 'name' => '追加', 'role' => '2'])->assertStatus(303);
        $new = User::where('id', 'newuser')->firstOrFail();
        $this->assertTrue(Hash::check('test-new-password', $new->password));
        $this->post('/admin/users/'.$new->no.'/delete/')->assertStatus(303);
        $this->assertSame(2, User::count());
    }

    public function test_content_is_sanitized_and_first_image_and_toc_match(): void
    {
        $result = app(ArticleContent::class)->format('<script>alert(1)</script><h1>題</h1><img src="/images/commute.webp" onerror="alert(1)"><h2 id="a">見出し</h2><a href="#a">移動</a><img src="/uploads/1-2.png"><a href="javascript:alert(1)">危険</a>');
        $this->assertStringNotContainsString('<script', $result['html']);
        $this->assertStringNotContainsString('onerror', $result['html']);
        $this->assertStringNotContainsString('javascript:', $result['html']);
        $this->assertStringNotContainsString('<h1', $result['html']);
        $this->assertSame('/images/commute.webp', $result['image']['src']);
        $this->assertSame('見出し', $result['headings'][0]['title']);
        $this->assertStringContainsString('href="#article-section-1"', $result['html']);
        $this->assertStringContainsString('loading="lazy"', $result['html']);
    }

    public function test_upload_cleanup_reuses_gap_and_preserves_other_references(): void
    {
        $user = $this->user();
        $a = $this->article($user);
        $this->actingAs($user);
        $url = '/admin/articles/'.$a->no.'/images/';
        $first = $this->post($url, ['image' => $this->png(), 'alt' => '1枚目'])->assertStatus(201)->json('src');
        $second = $this->post($url, ['image' => $this->png(), 'alt' => '2枚目'])->assertStatus(201)->json('src');
        $this->assertSame('/uploads/'.$a->no.'-1.png', $first);
        $this->assertSame('/uploads/'.$a->no.'-2.png', $second);
        $a->update(['body' => '<img src="'.$second.'">']);
        $upload = app(ArticleImageUpload::class);
        $this->assertTrue($upload->removeUnused([$first, $second], $a->no, fn () => Article::pluck('body')->all()));
        $this->assertFileDoesNotExist($this->testPublic.$first);
        $this->assertFileExists($this->testPublic.$second);
        $this->assertSame($first, $this->post($url, ['image' => $this->png(), 'alt' => '再利用'])->assertStatus(201)->json('src'));
        $other = $this->article($user, ['slug' => 'other', 'body' => '<img src="'.$first.'">']);
        $upload->removeUnused([$first], $a->no, fn () => Article::pluck('body')->all());
        $this->assertFileExists($this->testPublic.$first);
    }

    public function test_return_to_editor_and_save_cleans_unsaved_upload_but_not_later_upload(): void
    {
        $user = $this->user();
        $a = $this->article($user);
        $this->actingAs($user);
        $url = '/admin/articles/'.$a->no.'/images/';
        $first = $this->post($url, ['image' => $this->png()])->assertStatus(201)->json('src');
        $this->get('/admin/articles/'.$a->no.'/edit/')->assertOk()->assertSee($first, false);
        $second = $this->post($url, ['image' => $this->png()])->assertStatus(201)->json('src');
        $this->post('/admin/articles/'.$a->no.'/edit/', ['title' => $a->title, 'body' => $a->body, 'revision' => app(ArticleEditor::class)->revision($a), 'uploaded_images' => [$first]])->assertStatus(303);
        $this->assertFileDoesNotExist($this->testPublic.$first);
        $this->assertFileExists($this->testPublic.$second);
    }

    public function test_upload_rejects_invalid_files_and_csrf_is_required(): void
    {
        $user = $this->user();
        $a = $this->article($user);
        $this->actingAs($user);
        $file = UploadedFile::fake()->createWithContent('bad.png', '<?php echo 1;');
        $this->post('/admin/articles/'.$a->no.'/images/', ['image' => $file])->assertStatus(422);
        // Laravelはテスト時にCSRFを省略するので、この1リクエストだけ通常時の判定で確認する。
        $this->app['env'] = 'local';
        $this->post('/admin/articles/'.$a->no.'/delete/')->assertStatus(419);
        $this->assertSame(1, Article::count());
    }

    public function test_deleted_article_does_not_delete_shared_images(): void
    {
        $user = $this->user();
        $a = $this->article($user);
        $this->actingAs($user);
        $this->post('/admin/articles/'.$a->no.'/delete/')->assertStatus(303);
        $this->assertSame(0,Article::count());
        $this->assertFileExists($this->testPublic.'/images/commute.webp');
    }
}
