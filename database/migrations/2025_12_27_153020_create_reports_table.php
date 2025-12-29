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
    Schema::create('reports', function (Blueprint $table) {
        $table->id();

        $table->foreignId('user_id')->constrained()->cascadeOnDelete();
        $table->foreignId('category_id')->constrained()->restrictOnDelete();
        $table->foreignId('road_id')->nullable()->constrained()->nullOnDelete();

        $table->string('title');
        $table->string('slug')->unique();
        $table->text('description')->nullable();

        $table->enum('severity', ['low','medium','high'])->default('low');
        $table->enum('status', ['active','resolved'])->default('active');

        $table->decimal('lat', 10, 7);
        $table->decimal('lng', 10, 7);

        $table->string('api_road_name')->nullable();
        $table->string('api_locality')->nullable();

        $table->timestamp('happened_at')->nullable();
        $table->timestamps();

        $table->index(['status', 'category_id']);
        $table->index(['lat', 'lng']);
    });
}


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
