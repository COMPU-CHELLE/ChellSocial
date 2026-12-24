<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('social_posts', function (Blueprint $t) {
            $t->unsignedTinyInteger('dec_piece')->nullable();
            $t->text('dec_report')->nullable();
            $t->unique(['brand_id', 'network', 'dec_piece'], 'dec_piece_unique');
        });
    }

    public function down(): void
    {
        Schema::table('social_posts', function (Blueprint $t) {
            $t->dropUnique('dec_piece_unique');
            $t->dropColumn(['dec_piece', 'dec_report']);
        });
    }
};
