<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->index(['workspace_id', 'last_edited_at'], 'pages_workspace_last_edited_index');
            $table->index(['workspace_id', 'share_permission', 'share_token'], 'pages_workspace_sharing_index');

            if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
                $table->fullText(['title', 'content'], 'pages_title_content_fulltext');
            }
        });

        $messagesTable = config('ai.conversations.tables.messages', 'agent_conversation_messages');

        if (Schema::hasTable($messagesTable)) {
            Schema::table($messagesTable, function (Blueprint $table) {
                $table->index(['conversation_id', 'participant_id', 'created_at'], 'acm_conv_participant_created_index');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $messagesTable = config('ai.conversations.tables.messages', 'agent_conversation_messages');

        if (Schema::hasTable($messagesTable)) {
            Schema::table($messagesTable, function (Blueprint $table) {
                $table->dropIndex('acm_conv_participant_created_index');
            });
        }

        Schema::table('pages', function (Blueprint $table) {
            if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
                $table->dropFullText('pages_title_content_fulltext');
            }

            $table->dropIndex('pages_workspace_sharing_index');
            $table->dropIndex('pages_workspace_last_edited_index');
        });
    }
};
