<?php

namespace App\Services;

use App\Models\Article;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class ArticleManagement
{
    public function __construct(private readonly ArticleEditor $editor) {}

    public function page(int $page, bool $withNew = false, ?int $authorNo = null): array
    {
        $total = Article::count();
        $pages = max(1, (int) ceil($total / 50));
        abort_if($page < 1 || $page > $pages, 404);
        $articles = Article::orderByDesc('no')->skip(($page - 1) * 50)->take(50)->get();
        $authors = User::orderBy('id')->pluck('name', 'no')->all();
        $rows = $revisions = [];
        foreach ($articles as $article) {
            $rows[$article->no] = [
                'title' => $article->title, 'slug' => $article->slug ?? '',
                'labels' => implode('、', $article->labels), 'tags' => implode('、', $article->tags),
                'author' => (string) $article->author,
                'publishAt' => $article->publish_at?->format('Y-m-d\TH:i') ?? '',
                'top' => $article->top ? '1' : '0', 'pick' => $article->pick ? '1' : '0',
            ];
            $revisions[$article->no] = $this->editor->revision($article);
        }
        if ($withNew) {
            $rows = ['new' => ['title' => '', 'slug' => '', 'labels' => '', 'tags' => '',
                'author' => (string) $authorNo, 'publishAt' => '', 'top' => '0', 'pick' => '0']] + $rows;
            $revisions['new'] = '';
        }

        return compact('articles', 'rows', 'authors', 'total', 'page', 'pages', 'revisions')
            + ['errors' => [], 'status' => 200, 'submittedNo' => null];
    }

    public function save(int $page, ?int $no, array $submitted, string $revision): array
    {
        $data = $this->page($page, $no === null);
        $id = $no ?? 'new';
        abort_unless(isset($data['rows'][$id]), 400);
        $data['submittedNo'] = $id;
        $row = $submitted + ['top' => '0', 'pick' => '0'];
        abort_if(array_diff_key($row, $data['rows'][$id]) || array_diff_key($data['rows'][$id], $row)
            || array_filter($row, fn ($value) => ! is_string($value)), 400);
        abort_unless(in_array($row['top'], ['0', '1'], true) && in_array($row['pick'], ['0', '1'], true), 400);
        $data['rows'][$id] = $row;
        if (! mb_check_encoding($row, 'UTF-8')) {
            return array_replace($data, ['errors' => ['文字を正しく読み取れません。入力し直してください。'], 'status' => 422]);
        }
        try {
            return DB::transaction(function () use ($no, $id, $row, $revision, $data) {
                $article = $no === null ? new Article : Article::lockForUpdate()->findOrFail($no);
                if ($no !== null && ! hash_equals($this->editor->revision($article), $revision)) {
                    $data['errors'][] = '別の画面でこの記事が更新されています。入力を控えて再読み込みし、内容を確認してください。';
                    $data['status'] = 409;
                    // 入力とその時点のリビジョンを維持し、再送信でも上書きしない。
                    $data['revisions'][$id] = $revision;

                    return $data;
                }
                $value = array_map('trim', $row);
                $publish = $value['publishAt'] !== '';
                $errors = [];
                if (! array_key_exists($value['author'], $data['authors'])) {
                    $errors['author'] = '投稿者をユーザ一覧から選択してください。';
                }
                if ($publish && ! ArticleEditor::parsePublicationDate($value['publishAt'])) {
                    $errors['publishAt'] = '公開日時には、日本時間で正しい日付と時刻を入力してください。';
                }
                if ($error = ArticleEditor::validateTitle($value['title'], $publish)) {
                    $errors['title'] = $error;
                }
                if ($value['slug'] === '') {
                    if ($publish) {
                        $errors['slug'] = '公開・予約中の記事にはスラッグが必要です。';
                    }
                } elseif (strlen($value['slug']) > 32 || ! preg_match('/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/D', $value['slug'])) {
                    $errors['slug'] = 'スラッグは英小文字から始め、英小文字・数字・単語間のハイフンで32文字以内にしてください。';
                } elseif (Article::where('slug', $value['slug'])->when($no, fn ($q) => $q->where('no', '<>', $no))->exists()) {
                    $errors['slug'] = 'このスラッグは別の記事で使われています。';
                }
                foreach (['labels' => ['ラベル', 100], 'tags' => ['タグ', 30]] as $key => [$name, $length]) {
                    $words = array_map('trim', preg_split('/[,、\r\n]+/u', $value[$key]));
                    if ($key === 'tags') {
                        $words = array_map(fn ($word) => trim(preg_replace('/^[#＃]+/u', '', $word)), $words);
                    }
                    $value[$key] = array_values(array_unique(array_filter($words, fn ($word) => $word !== '')));
                    if (count($value[$key]) > 10 || array_filter($value[$key], fn ($word) => mb_strlen($word) > $length)
                        || mb_strlen(Article::encodeKeywords($value[$key])) > 128) {
                        $errors[$key] = $name.'が保存できる長さを超えています。文字数や個数を減らしてください。';
                    }
                }
                if ($article->publish_at === null && $publish && ! $errors) {
                    $candidate = clone $article;
                    $candidate->title = $value['title'];
                    $candidate->slug = $value['slug'];
                    $errors = $this->editor->validate($this->editor->values($candidate), $candidate, true);
                }
                foreach ($errors as $key => $message) {
                    $data['errors'][$id.'-'.$key] = $message;
                }
                if ($errors) {
                    $data['status'] = 422;

                    return $data;
                }
                $article->fill([
                    'title' => $value['title'], 'slug' => $value['slug'] ?: null,
                    'labels' => $value['labels'], 'tags' => $value['tags'], 'author' => (int) $value['author'],
                    'top' => $value['top'] === '1', 'pick' => $value['pick'] === '1',
                ]);
                if ($value['publishAt'] !== ($article->publish_at?->format('Y-m-d\TH:i') ?? '')) {
                    $article->publish_at = ArticleEditor::parsePublicationDate($value['publishAt']);
                }
                $article->save();

                return $data;
            });
        } catch (QueryException $exception) {
            $data['errors'][] = '保存できませんでした。スラッグの重複や投稿者の変更がないか確認してください。';
            $data['status'] = 409;

            return $data;
        }
    }
}
