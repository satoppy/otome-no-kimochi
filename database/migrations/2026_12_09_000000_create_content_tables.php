<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';
            $table->unsignedSmallInteger('no', true);
            $table->string('id', 16)->unique('uniq_users_id');
            $table->string('password', 64);
            $table->string('name', 32);
            $table->unsignedSmallInteger('role')->default(2);
        });
        Schema::create('articles', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';
            $table->unsignedSmallInteger('no', true);
            $table->string('title', 128);
            $table->string('slug', 32)->nullable()->unique('uniq_articles_slug');
            $table->string('labels', 128)->default('[]');
            $table->string('tags', 128)->default('[]');
            $table->mediumText('body');
            $table->boolean('top')->default(false);
            $table->boolean('pick')->default(false);
            $table->unsignedSmallInteger('author')->index('idx_articles_author');
            $table->dateTime('publish_at')->nullable()->index('idx_articles_publish_at');
            $table->foreign('author', 'fk_articles_author')->references('no')->on('users')->restrictOnDelete();
        });
        $this->addJsonChecks();
    }

    private function addJsonChecks(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE articles ADD CONSTRAINT chk_articles_labels CHECK (JSON_VALID(labels)), ADD CONSTRAINT chk_articles_tags CHECK (JSON_VALID(tags))');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('articles');
        Schema::dropIfExists('users');
    }
};
