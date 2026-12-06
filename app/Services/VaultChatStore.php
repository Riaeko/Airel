<?php

namespace App\Services;

use App\Ai\Agents\VaultCopilotAgent;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VaultChatStore
{
    public function conversationId(Workspace $workspace): string
    {
        return "workspace-{$workspace->id}";
    }

    /**
     * Load persisted Ask Your Vault chat history for the workspace.
     *
     * @return list<array{role: string, text: string, html: string, used_fallback: bool}>
     */
    public function loadMessages(Workspace $workspace, User $user, VaultCopilotService $copilot): array
    {
        $table = config('ai.conversations.tables.messages', 'agent_conversation_messages');

        $rows = DB::table($table)
            ->where('conversation_id', $this->conversationId($workspace))
            ->where('participant_id', $user->id)
            ->orderBy('created_at')
            ->orderBy('id')
            ->limit(40)
            ->get(['role', 'content', 'meta']);

        return $rows->map(function (object $row) use ($workspace, $copilot): array {
            $meta = json_decode((string) ($row->meta ?? '{}'), true);
            $text = (string) $row->content;
            $role = (string) $row->role;

            return [
                'role' => $role,
                'text' => $text,
                'html' => $role === 'assistant'
                    ? $copilot->renderAnswerWithCitations($workspace, $text)
                    : nl2br(e($text)),
                'used_fallback' => (bool) ($meta['used_fallback'] ?? false),
            ];
        })->values()->all();
    }

    public function appendMessage(
        Workspace $workspace,
        User $user,
        string $role,
        string $content,
        bool $usedFallback = false,
    ): void {
        $conversationsTable = config('ai.conversations.tables.conversations', 'agent_conversations');
        $messagesTable = config('ai.conversations.tables.messages', 'agent_conversation_messages');
        $conversationId = $this->conversationId($workspace);
        $now = now();

        DB::table($conversationsTable)->updateOrInsert(
            ['id' => $conversationId],
            [
                'participant_type' => $user::class,
                'participant_id' => $user->id,
                'title' => $workspace->name,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        DB::table($messagesTable)->insert([
            'id' => (string) Str::uuid7(),
            'conversation_id' => $conversationId,
            'participant_type' => $user::class,
            'participant_id' => $user->id,
            'agent' => VaultCopilotAgent::class,
            'role' => $role,
            'content' => $content,
            'attachments' => '[]',
            'steps' => '[]',
            'usage' => '{}',
            'meta' => (string) json_encode(['used_fallback' => $usedFallback]),
            'status' => 'completed',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function clearConversation(Workspace $workspace, User $user): void
    {
        $messagesTable = config('ai.conversations.tables.messages', 'agent_conversation_messages');

        DB::table($messagesTable)
            ->where('conversation_id', $this->conversationId($workspace))
            ->where('participant_id', $user->id)
            ->delete();
    }
}
