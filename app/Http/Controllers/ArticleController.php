<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Services\ArticleContent;
use App\Services\ArticleSearch;
use Illuminate\Http\Request;

class ArticleController extends Controller
{
    public function __construct(private readonly ArticleContent $content) {}

    private function render(string $view, array $data = [])
    {
        return view($view, $data + [
            'picks' => Article::published()->newest()->where('pick', true)->take(4)->get(),
            'latestArticles' => Article::published()->newest()->take(4)->get(),
        ]);
    }

    private function page(Request $request): int
    {
        $page = $request->query('page', '1');
        abort_unless(is_string($page) && preg_match('/^-?\d+$/D', $page) && strlen($page) <= 9, 400);

        return (int) $page;
    }

    public function home()
    {
        $features = Article::published()->newest()->where('top', true)->take(5)->get();

        return $this->render('home', compact('features'));
    }

    public function index(Request $request)
    {
        $page = $this->page($request);
        $total = Article::published()->count();
        $size = max(1, (int) config('site.page_size'));
        $pages = max(1, (int) ceil($total / $size));
        abort_if($page < 1 || $page > $pages, 404);
        $articles = Article::published()->newest()->skip(($page - 1) * $size)->take($size)->get();

        return $this->render('articles.index', compact('articles', 'page', 'pages'));
    }

    public function search(Request $request, ArticleSearch $search)
    {
        $query = $request->query('q', '');
        abort_unless(is_string($query) && mb_check_encoding($query, 'UTF-8') && mb_strlen($query) <= 100, 400);
        $query = trim(preg_replace('/\s+/u', ' ', $query));
        $found = $query === '' ? [] : $search->find(Article::published()->newest()->get()->all(), $query);
        $total = count($found);
        $page = $this->page($request);
        $size = max(1, (int) config('site.page_size'));
        $pages = max(1, (int) ceil($total / $size));
        abort_if($page < 1 || $page > $pages, 404);
        $articles = array_slice($found, ($page - 1) * $size, $size);

        return $this->render('articles.search', compact('articles', 'total', 'page', 'pages', 'query'));
    }

    public function show(string $slug)
    {
        $article = Article::published()->with('writer:no,name')->where('slug', $slug)->firstOrFail();
        $content = $this->content->format($article->body);
        $related = Article::published()->newest()->where('no', '<>', $article->no)->get()
            ->filter(fn ($item) => array_intersect($item->labels, $article->labels))->take(4);

        return $this->render('articles.show', compact('article', 'content', 'related'));
    }
}
