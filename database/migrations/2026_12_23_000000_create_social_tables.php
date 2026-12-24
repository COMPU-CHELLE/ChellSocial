<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brands', function (Blueprint $t) {
            $t->timestamp('campaign_imported_at')->nullable();
            $t->id();
            $t->string('name');
            $t->timestamps();
        });
        Schema::create('brand_members', function (Blueprint $t) {
            $t->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('role');
            $t->primary(['brand_id', 'user_id']);
        });
        Schema::create('social_posts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $t->string('network');
            $t->text('body');
            $t->dateTime('slot');
            $t->string('image')->nullable();
            $t->string('state');
            $t->timestamps();
            $t->unique(['brand_id', 'network', 'slot']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_posts');
        Schema::dropIfExists('brand_members');
        Schema::dropIfExists('brands');
    }
};
