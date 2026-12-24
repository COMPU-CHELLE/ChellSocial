<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('channels', function (Blueprint $t) {
            $t->id();
            $t->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $t->string('network');
            $t->string('account');
            $t->string('label');
            $t->text('secret');
            $t->text('renewal')->nullable();
            $t->bigInteger('expires')->nullable();
            $t->text('options')->nullable();
            $t->timestamps();
            $t->unique(['brand_id', 'network']);
        });
        Schema::table('social_posts', function (Blueprint $t) {
            $t->foreignId('video_id')->nullable()->constrained('brand_files')->restrictOnDelete();
            $t->string('headline')->nullable();
            $t->text('preferences')->nullable();
            $t->text('metrics')->nullable();
        });
        Schema::table('brands', function (Blueprint $t) {
            $t->string('plan')->default('Local');
            $t->date('paid_until')->nullable();
            $t->boolean('suspended')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('social_posts', function (Blueprint $t) {
            $t->dropConstrainedForeignId('video_id');
            $t->dropColumn(['headline', 'preferences', 'metrics']);
        });
        Schema::dropIfExists('channels');
        Schema::table('brands', fn (Blueprint $t) => $t->dropColumn(['plan', 'paid_until', 'suspended']));
    }
};
