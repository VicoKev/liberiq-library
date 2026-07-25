<?php

declare(strict_types=1);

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
        Schema::create('books', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('author_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('category_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('publisher_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('collection_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('collection_number')->nullable();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('isbn')->unique()->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('total_copies')->default(0);
            $table->unsignedInteger('available_copies')->default(0);
            $table->integer('publication_year')->nullable();
            $table->string('language')->default('fr');
            $table->timestamps();
            $table->softDeletes();

            $table->index('slug');
            $table->index('available_copies');
            $table->index('author_id');
            $table->index('category_id');
            $table->index('publisher_id');
            $table->index('collection_id');
            $table->index(['title', 'description']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
