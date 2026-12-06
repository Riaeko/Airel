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
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('pages')->nullOnDelete();
            $table->string('title');
            $table->string('slug');
            $table->string('icon', 32)->default('📄');
            $table->longText('content')->nullable();
            $table->enum('status', ['draft', 'in_progress', 'review', 'completed'])->default('draft');
            $table->string('category', 100)->default('General');
            $table->boolean('is_pinned')->default(false);
            $table->integer('position')->default(0);
            $table->integer('graph_x')->default(250);
            $table->integer('graph_y')->default(200);
            $table->timestamp('last_edited_at')->nullable()->useCurrent();
            $table->timestamps();

            $table->unique(['workspace_id', 'slug']);
            $table->index(['workspace_id', 'parent_id', 'position']);
            $table->index(['workspace_id', 'status']);
            $table->index(['workspace_id', 'category']);
            $table->index(['workspace_id', 'is_pinned']);
            $table->index(['workspace_id', 'title']);
            $table->index('last_edited_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
