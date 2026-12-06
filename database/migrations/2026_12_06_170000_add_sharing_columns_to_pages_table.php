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
        Schema::table('pages', function (Blueprint $table) {
            $table->string('share_token', 64)->nullable()->unique()->after('last_edited_at');
            $table->enum('share_permission', ['view', 'edit'])->nullable()->after('share_token');

            $table->index(['workspace_id', 'share_token']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->dropIndex(['workspace_id', 'share_token']);
            $table->dropUnique(['share_token']);
            $table->dropColumn(['share_token', 'share_permission']);
        });
    }
};
