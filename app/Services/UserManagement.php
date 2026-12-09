<?php

namespace App\Services;

use App\Models\Article;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserManagement
{
    public const ROLES = [1 => '管理者', 2 => 'ライター'];

    public function save(?int $no, int $actorNo, string $id, string $name, string $role, #[\SensitiveParameter] string $password): User
    {
        $id = strtolower(trim($id));
        $name = trim($name);
        if (! preg_match('/^[a-z0-9][a-z0-9_.-]{2,15}$/D', $id)) {
            throw new \InvalidArgumentException('ユーザIDは半角英数字・_・.・-で3〜16文字にしてください。先頭は英数字にします。');
        }
        if (! mb_check_encoding($name, 'UTF-8') || $name === '' || mb_strlen($name) > 32 || preg_match('/[\x00-\x1f\x7f]/u', $name)) {
            throw new \InvalidArgumentException('表示名は改行を含めず、1〜32文字で入力してください。');
        }
        if (! in_array($role, ['1', '2'], true)) {
            throw new \InvalidArgumentException('権限を選択してください。');
        }
        if ($no === null || $password !== '') {
            if (! mb_check_encoding($password, 'UTF-8') || mb_strlen($password) < 12 || mb_strlen($password) > 64
                || preg_match('/[\x00-\x1f\x7f]/u', $password)) {
                throw new \InvalidArgumentException('パスワードは制御文字を含めず12〜64文字にしてください。');
            }
        }

        return DB::transaction(function () use ($no, $actorNo, $id, $name, $role, $password) {
            $users = $this->lockedUsers($actorNo);
            $user = $no === null ? new User : $users->get($no);
            if (! $user) {
                throw new \InvalidArgumentException('ユーザが見つかりません。');
            }
            if ($no === $actorNo && $role !== '1') {
                throw new \InvalidArgumentException('ログイン中の自分の管理者権限は変更できません。');
            }
            foreach ($users as $existing) {
                if ($existing->no !== $no && $existing->id === $id) {
                    throw new \InvalidArgumentException('このユーザIDはすでに使われています。');
                }
            }
            $user->fill(['id' => $id, 'name' => $name, 'role' => (int) $role]);
            if ($password !== '') {
                $user->password = Hash::make($password);
            }
            $user->save();

            return $user;
        });
    }

    public function delete(int $no, int $actorNo): void
    {
        DB::transaction(function () use ($no, $actorNo) {
            $users = $this->lockedUsers($actorNo);
            if ($no === $actorNo) {
                throw new \InvalidArgumentException('ログイン中の自分は削除できません。');
            }
            if (! $users->has($no)) {
                throw new \InvalidArgumentException('ユーザが見つかりません。');
            }
            if (Article::where('author', $no)->exists()) {
                throw new \InvalidArgumentException('担当記事の投稿者を別のユーザに変更してから削除してください。');
            }
            $users[$no]->delete();
        });
    }

    private function lockedUsers(int $actorNo)
    {
        $users = User::orderBy('no')->lockForUpdate()->get()->keyBy('no');
        if (! $users->get($actorNo)?->isAdmin()) {
            throw new \InvalidArgumentException('ユーザを管理できるのは管理者だけです。ログインし直してください。');
        }

        return $users;
    }
}
