<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Workspace;
use App\Services\MarkdownPortabilityService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class VaultExportController extends Controller
{
    public function exportPage(Workspace $workspace, Page $page, MarkdownPortabilityService $portability): Response
    {
        abort_unless($workspace->user_id === Auth::id() && $page->workspace_id === $workspace->id, 403);

        $markdown = $portability->exportPageMarkdown($page);
        $safeSlug = preg_replace('/[^A-Za-z0-9._-]/', '-', (string) ($page->slug ?: 'note')) ?: 'note';
        $filename = $safeSlug.'.md';

        return response($markdown, 200, [
            'Content-Type' => 'text/markdown; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function exportWorkspace(Workspace $workspace, MarkdownPortabilityService $portability): BinaryFileResponse
    {
        abort_unless($workspace->user_id === Auth::id(), 403);

        $zipPath = $portability->createWorkspaceZip($workspace);
        $safeSlug = preg_replace('/[^A-Za-z0-9._-]/', '-', (string) ($workspace->slug ?: 'airel-vault')) ?: 'airel-vault';
        $filename = $safeSlug.'-markdown-export.zip';

        return response()
            ->download($zipPath, $filename, ['Content-Type' => 'application/zip'])
            ->deleteFileAfterSend(true);
    }
}
