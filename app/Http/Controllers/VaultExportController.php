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
        $filename = ($page->slug ?: 'note').'.md';

        return response($markdown, 200, [
            'Content-Type' => 'text/markdown; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function exportWorkspace(Workspace $workspace, MarkdownPortabilityService $portability): BinaryFileResponse
    {
        abort_unless($workspace->user_id === Auth::id(), 403);

        $zipPath = $portability->createWorkspaceZip($workspace);
        $filename = ($workspace->slug ?: 'airel-vault').'-markdown-export.zip';

        return response()
            ->download($zipPath, $filename, ['Content-Type' => 'application/zip'])
            ->deleteFileAfterSend(true);
    }
}
