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
        Schema::table('users', function (Blueprint $table) {
            $table->string('theme', 20)->default('light')->after('locale');
            $table->string('accent', 20)->default('mono')->after('theme');
            $table->string('editor_font', 20)->default('sans')->after('accent');
            $table->string('page_width', 20)->default('standard')->after('editor_font');
            $table->unsignedSmallInteger('idle_timeout_minutes')->default(0)->after('page_width');
        });

        Schema::table('pages', function (Blueprint $table) {
            $table->foreignId('last_edited_by')
                ->nullable()
                ->after('last_edited_at')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('last_edited_by');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'theme',
                'accent',
                'editor_font',
                'page_width',
                'idle_timeout_minutes',
            ]);
        });
    }
};
