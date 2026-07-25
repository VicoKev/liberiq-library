<?php

declare(strict_types=1);

use App\Enums\BorrowingStatus;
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
        Schema::create('borrowings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('copy_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('branch_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('returned_branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignUuid('issued_by')->constrained('users')->restrictOnDelete();
            $table->foreignUuid('returned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status')->default(BorrowingStatus::ACTIVE->value);
            $table->timestamp('borrowed_at');
            $table->timestamp('due_at');
            $table->timestamp('returned_at')->nullable();
            $table->boolean('is_overdue')->default(false);
            $table->timestamp('due_soon_reminder_sent_at')->nullable();
            $table->integer('extensions_count')->default(0);
            $table->integer('max_extensions')->default(2);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['copy_id', 'status']);
            $table->index(['is_overdue', 'status']);
            $table->index('due_at');
            $table->index('branch_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('borrowings');
    }
};
