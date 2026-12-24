<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meta_pages', function (Blueprint $t) {
            $t->foreignId('brand_id')->primary()->constrained()->cascadeOnDelete();
            $t->string('page');
            $t->string('name');
            $t->string('instagram')->nullable();
            $t->text('secret');
            $t->timestamps();
        });
        Schema::table('social_posts', function (Blueprint $t) {
            $t->string('delivery', 32)->nullable();
            $t->string('destination')->nullable();
            $t->string('container_id')->nullable();
            $t->string('remote_id')->nullable();
            $t->text('result')->nullable();
            $t->string('nonce')->nullable();
            $t->timestamp('sent_at')->nullable();
            $t->index(['delivery', 'slot']);
        });
        Schema::create('draft_runs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $t->date('day');
            $t->string('network');
            $t->string('result');
            $t->timestamps();
            $t->unique(['brand_id', 'day', 'network']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('draft_runs');
        Schema::dropIfExists('meta_pages');
        Schema::table('social_posts', function (Blueprint $t) {
            $t->dropIndex(['delivery', 'slot']);
            $t->dropColumn(['delivery', 'destination', 'container_id', 'remote_id', 'result', 'nonce', 'sent_at']);
        });
    }
};
