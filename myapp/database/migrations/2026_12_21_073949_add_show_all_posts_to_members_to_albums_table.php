<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('albums', function (Blueprint $table) {
            // true: 共有アルバムのメンバーには、アルバム内の投稿をタグ制限に関係なく見せる
            // false（既定）: 投稿ごとの公開範囲（タグ）に従う
            $table->boolean('show_all_posts_to_members')->default(false)->after('is_shared');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('albums', function (Blueprint $table) {
            $table->dropColumn('show_all_posts_to_members');
        });
    }
};
