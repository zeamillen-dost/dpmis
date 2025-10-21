
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('partner_inbox', function (Blueprint $t) {
            $t->id();
            $t->string('endpoint');
            $t->string('auth_header')->nullable();
            $t->unsignedBigInteger('submission_id')->nullable();
            $t->json('payload')->nullable();
            $t->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('partner_inbox');
    }
};
