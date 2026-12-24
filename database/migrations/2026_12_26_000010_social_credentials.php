<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('social_credentials', function (Blueprint $t) {
            $t->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $t->string('network', 20);
            $t->text('payload');
            $t->timestamps();
            $t->primary(['brand_id','network']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_credentials');
    }
};
