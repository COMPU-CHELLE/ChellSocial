<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cs_centro', function (Blueprint $t) {
            $t->id();
            $t->foreignId('brand_id')->constrained('brands')->cascadeOnDelete();
            $t->string('kind', 24);
            $t->string('code', 100);
            $t->longText('payload');
            $t->timestamps();
            $t->unique(['brand_id', 'kind', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cs_centro');
    }
};
