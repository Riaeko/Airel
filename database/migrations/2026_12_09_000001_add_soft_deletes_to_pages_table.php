<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table): void {
            $table->softDeletes()->after('updated_at');
            $table->index(['workspace_id', 'deleted_at'], 'pages_workspace_deleted_idx');
        });
    }

    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table): void {
            $table->dropIndex('pages_workspace_deleted_idx');
            $table->dropSoftDeletes();
        });
    }
};
