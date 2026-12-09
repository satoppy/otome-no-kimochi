<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Services\ArticleEditor;
use App\Services\ArticleImageUpload;
use App\Services\ArticleManagement;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\File\Exception\FileException;

class AdminArticleController extends Controller
{
    public function index(Request $request, ArticleManagement $management)
    {
        $rawPage = $request->query('page', '1');
        abort_unless(is_string($rawPage) && preg_match('/^\d{1,9}$/D', $rawPage), 400);
        $page = (int) $rawPage;
        if ($request->isMethod('post')) {
            $number = $request->request->getString('no');
            abort_unless($number === '' || preg_match('/^[1-9]\d{0,4}$/D', $number), 400);
            $no = $number === '' ? null : (int) $number;
            $data = $management->save($page, $no, $request->request->all('row'), $request->request->getString('revision'));
            if (! $data['errors']) {
                return redirect()->route('admin.articles', ['page' => $no === null ? 1 : $page], 303)
                    ->with('success', $no === null ? '新しい下書きを保存しました。「記事内容」から本文を入力できます。' : 'No '.$no.' の変更を保存しました。');
            }
        } else {
            $data = $management->page($page, $request->boolean('new'), $request->user()->no);
        }

        return response()->view('admin.index', $data, $data['status'])->header('Cache-Control', 'no-store, private');
    }

    public function edit(Request $request, int $no, ArticleEditor $editor, ArticleImageUpload $upload)
    {
        if ($request->isMethod('post')) {
            $values = $editor->read($request->request);
            $revision = $request->request->getString('revision');
            $uploadedImages = $request->request->all('uploaded_images');
            $previousBody = '';
            $data = DB::transaction(function () use ($no, $editor, $values, $revision, &$previousBody) {
                $article = Article::lockForUpdate()->findOrFail($no);
                $previousBody = $article->body;
                $errors = $editor->validate($values, $article);
                $status = $errors ? 422 : 200;
                if (! hash_equals($editor->revision($article), $revision)) {
                    $errors['revision'] = '別の画面でこの記事が更新されています。入力を控えて再読み込みし、内容を確認してください。';
                    $status = 409;
                }
                if (! $errors) {
                    $editor->apply($article, $values);
                    $article->save();
                }

                return compact('article', 'values', 'revision', 'errors', 'status');
            });
            if (! $data['errors']) {
                $candidates = [...$upload->pathsIn($previousBody), ...$uploadedImages];
                try {
                    $removed = $upload->removeUnused($candidates, $no, fn () => Article::pluck('body')->all());
                } catch (FileException|QueryException) {
                    $removed = false;
                }
                $response = redirect()->route('admin.articles.edit', ['no' => $no], 303)->with('success', '記事を保存しました。');
                if (! $removed) {
                    $response->with('error', '記事は保存しましたが、使わなくなった画像を一部削除できませんでした。保存先の権限・DB接続を確認してください。');
                }

                return $response;
            }
        } else {
            $article = Article::findOrFail($no);
            $data = ['article' => $article, 'values' => $editor->values($article), 'revision' => $editor->revision($article), 'errors' => [], 'status' => 200];
            $uploadedImages = $upload->pathsForArticle($no);
        }

        return response()->view('admin.edit', $data + compact('uploadedImages'), $data['status'])->header('Cache-Control', 'no-store, private');
    }

    public function delete(int $no)
    {
        Article::findOrFail($no)->delete();

        return redirect()->route('admin.articles', status: 303)->with('success', '記事を削除しました。');
    }

    public function upload(Request $request, int $no, ArticleImageUpload $upload)
    {
        Article::findOrFail($no);
        try {
            $file = $request->file('image');
            $image = $upload->store($file instanceof UploadedFile ? $file : null, $request->request->getString('alt'), $no, Article::pluck('body')->all());

            return response()->json($image, 201)->header('Cache-Control', 'no-store, private');
        } catch (\InvalidArgumentException $exception) {
            return response()->json(['error' => $exception->getMessage()], 422);
        } catch (FileException $exception) {
            return response()->json(['error' => '画像を保存できませんでした。保存先の容量や権限を確認してください。'], 500);
        }
    }
}
