<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('password', 255)->change();
        });

        DB::transaction(function () {
            foreach (DB::table('users')->orderBy('no')->lockForUpdate()->get(['no', 'password']) as $user) {
                // A retry must not hash an already converted password a second time.
                if (! Hash::isHashed($user->password)) {
                    DB::table('users')->where('no', $user->no)->update([
                        'password' => Hash::make($user->password),
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Password hashing is irreversible. Restore a backup to revert this migration.');
    }
};
