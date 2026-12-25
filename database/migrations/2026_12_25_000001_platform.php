<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('cs_platform', function(Blueprint $t){
            $t->string('code',80)->primary();
            $t->text('payload');
            $t->timestamp('updated_at');
        });
    }
    public function down(): void { Schema::dropIfExists('cs_platform'); }
};
