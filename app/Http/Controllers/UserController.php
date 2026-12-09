<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\User;
use App\Services\UserManagement;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request, UserManagement $management)
    {
        $rows = [];
        foreach (User::orderByDesc('no')->get(['no', 'id', 'name', 'role']) as $user) {
            $rows[$user->no] = ['no' => $user->no, 'id' => $user->id, 'name' => $user->name, 'role' => (string) $user->role];
        }
        $count = count($rows);
        if ($request->boolean('new')) {
            $rows = ['new' => ['no' => null, 'id' => '', 'name' => '', 'role' => '2']] + $rows;
        }
        $error = null;
        $status = 200;
        if ($request->isMethod('post')) {
            $number = $request->request->getString('no');
            abort_unless($number === '' || preg_match('/^[1-9]\d{0,4}$/D', $number), 400);
            $no = $number === '' ? null : (int) $number;
            abort_if($no !== null && ! isset($rows[$no]), 404);
            $values = ['no' => $no];
            foreach (['id', 'name', 'role'] as $key) {
                $values[$key] = $request->request->getString($key);
            }
            $password = $request->request->getString('password');
            $request->request->remove('password');
            try {
                $management->save($no, $request->user()->no, $values['id'], $values['name'], $values['role'], $password);

                return redirect()->route('admin.users', status: 303)->with('success', $no === null ? 'ユーザを追加しました。' : 'ユーザの変更を保存しました。');
            } catch (\InvalidArgumentException $exception) {
                $error = $exception->getMessage();
                $status = 422;
            } catch (QueryException $exception) {
                $error = '保存できませんでした。ユーザIDの重複やDB接続を確認してください。';
                $status = 409;
            }
            if ($no === null) {
                $rows = ['new' => $values] + $rows;
            } else {
                $rows[$no] = $values;
            }
        }
        $articleCounts = Article::selectRaw('author, count(*) as total')->groupBy('author')->pluck('total', 'author')->all();
        $roles = UserManagement::ROLES;

        return response()->view('admin.users', compact('rows', 'count', 'articleCounts', 'roles', 'error'), $status)->header('Cache-Control', 'no-store, private');
    }

    public function delete(Request $request, int $no, UserManagement $management)
    {
        try {
            $management->delete($no, $request->user()->no);

            return redirect()->route('admin.users', status: 303)->with('success', 'ユーザを削除しました。');
        } catch (\InvalidArgumentException $exception) {
            $message = $exception->getMessage();
        } catch (QueryException $exception) {
            $message = '削除できませんでした。担当記事やDB接続を確認してください。';
        }

        return redirect()->route('admin.users', status: 303)->with('error', $message);
    }
}
