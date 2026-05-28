<?php

use App\Models\Task;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->enum('status', Task::STATUSES)->default(Task::STATUS_PENDING);
            $table->enum('priority', Task::PRIORITIES)->default(Task::PRIORITY_MEDIUM);
            $table->date('due_date')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Speed up the most common query: user's tasks sorted by created_at
            $table->index(['user_id', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
