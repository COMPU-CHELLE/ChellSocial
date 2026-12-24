<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('brands', function (Blueprint $t) {
            $t->text('details')->nullable();
        });
        Schema::create('brand_files', function (Blueprint $t) {
            $t->id();
            $t->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('path');
            $t->boolean('video');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brand_files');
        Schema::table('brands', fn (Blueprint $t) => $t->dropColumn('details'));
    }
};
