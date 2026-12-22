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
        Schema::create('board_lists', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('board_id')
                ->constrained('boards')
                ->cascadeOnDelete();

            $table->string('name', 100);
            $table->string('color', 7)->nullable();
            $table->decimal('position', 20, 10)->default(1000);
            $table->boolean('is_completed')->default(false);

            $table->timestamp('archived_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['board_id', 'position']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('board_lists');
    }
};
