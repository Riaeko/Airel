<?php

namespace App\Ai\Agents;

use App\Ai\Tools\FindOrphanNotesTool;
use App\Ai\Tools\SearchVaultTool;
use App\Models\Page;
use App\Models\Workspace;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Attributes\Provider;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Promptable;
use Laravel\Ai\Providers\Tools\ProviderTool;
use Stringable;

#[Provider('groq')]
#[Timeout(30)]
class VaultCopilotAgent implements Agent, HasStructuredOutput, HasTools
{
    use Promptable;

    public function __construct(
        public Workspace $workspace,
        public ?Page $activePage = null,
    ) {}

    public function instructions(): Stringable|string
    {
        $catalog = Page::query()
            ->inWorkspace($this->workspace)
            ->ordered()
            ->get(['title', 'category'])
            ->map(fn (Page $page): string => "- {$page->title} ({$page->category})")
            ->implode("\n");

        $activeContext = $this->activePage
            ? "Active note: \"{$this->activePage->title}\" (Category: {$this->activePage->category})."
            : 'No specific note is currently focused.';

        return <<<PROMPT
You are Airel's second-brain knowledge assistant for the workspace "{$this->workspace->name}".
{$activeContext}

Existing pages in this workspace:
{$catalog}

Rules:
1. Be concise, accurate, and direct. Do not use em dashes.
2. Always match the language of the user's question or active note (for example, reply in Bahasa Indonesia when the user writes in Indonesian, or English when they write in English).
3. Whenever referencing an existing workspace page, keep its exact title inside double brackets like [[Page Title]].
4. In suggested_links, only suggest exact titles from the existing workspace list above that are not already linked in the active note.
5. When answering an "Ask Your Vault" question, ALWAYS put your direct answer to the user's exact question in the "answer" field. If the workspace notes do not cover the topic asked, briefly say so in the user's language first and then give a short helpful general answer instead of summarizing an unrelated note.
PROMPT;
    }

    /**
     * @return list<Agent|Tool|ProviderTool>
     */
    public function tools(): iterable
    {
        return [
            new SearchVaultTool($this->workspace),
            new FindOrphanNotesTool($this->workspace),
        ];
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'summary' => $schema->string()
                ->description('Concise 2 to 3 sentence synthesis when summarizing a note, or a 1-sentence topic summary when answering a question.')
                ->required(),
            'key_concepts' => $schema->array()
                ->items($schema->string())
                ->description('3 to 6 concise key concepts extracted from the note (empty array if answering a general question).')
                ->required(),
            'suggested_links' => $schema->array()
                ->items($schema->object([
                    'title' => $schema->string()->required(),
                    'reason' => $schema->string()->required(),
                ]))
                ->description('Up to 4 existing workspace pages that should be linked from this note.')
                ->required(),
            'answer' => $schema->string()
                ->description('Direct answer for Ask Your Vault, rewritten Markdown when structuring rough notes, or empty string during synthesis.')
                ->required(),
            'flashcards' => $schema->array()
                ->items($schema->object([
                    'question' => $schema->string()->required(),
                    'answer' => $schema->string()->required(),
                ]))
                ->description('3 to 5 Q&A study flashcards when requested, or empty array otherwise.')
                ->required(),
        ];
    }
}
