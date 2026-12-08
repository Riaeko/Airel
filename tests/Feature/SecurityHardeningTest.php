<?php

use App\Enums\SharePermission;
use App\Livewire\WorkspaceShell;
use App\Models\Page;
use App\Models\User;
use App\Models\Workspace;
use App\Services\VaultCopilotService;
use App\Services\WikiLinkSyncService;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

it('neutralizes XSS payloads across Markdown preview, shared links, and AI citations', function (): void {
    $workspace = Workspace::factory()->create();

    $page = Page::factory()->for($workspace)->create([
        'title' => 'XSS Probe',
        'share_token' => 'xss-safe-token-12345678901234567',
        'share_permission' => SharePermission::View,
        'content' => <<<'MD'
<script>alert('xss')</script>
<img src=x onerror=alert('img')>
<svg onload=alert('svg')></svg>
[Evil Link](javascript:alert('js'))
[[<script>alert('wiki')</script>]]
MD,
    ]);

    $sync = app(WikiLinkSyncService::class);
    $previewHtml = $sync->renderHtmlWithLinks($page);
    $sharedHtml = $sync->renderSharedHtml($page, false);
    $chatHtml = app(VaultCopilotService::class)->renderAnswerWithCitations(
        $workspace,
        '<script>alert(1)</script> See [[XSS Probe]]'
    );

    foreach ([$previewHtml, $sharedHtml, $chatHtml] as $html) {
        expect($html)
            ->not->toContain('<script')
            ->not->toContain('<img')
            ->not->toContain('<svg')
            ->not->toContain('href="javascript:');
    }
});

it('safely parameterizes SQL injection payloads in search, wiki-links, and login', function (): void {
    $user = User::factory()->create([
        'email' => 'safe@airel.test',
        'password' => Hash::make('correct-password'),
    ]);
    $workspace = Workspace::factory()->for($user)->create();

    $page = Page::factory()->for($workspace)->create([
        'title' => 'Legitimate Note',
        'content' => 'Normal note content.',
    ]);

    $sqliPayload = "' OR '1'='1' -- ; DROP TABLE pages; --";

    // SQLi in search must return 0 matches and keep pages table intact.
    $matches = Page::query()->inWorkspace($workspace)->search($sqliPayload)->get();
    expect($matches)->toHaveCount(0)
        ->and(Page::query()->whereKey($page->id)->exists())->toBeTrue();

    // SQLi in login email must not bypass authentication.
    $this->post(route('login.store'), [
        'email' => "' OR '1'='1",
        'password' => 'anything',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();

    // SQLi in wiki-link creation must be parameterized safely.
    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->call('createAndOpenMissingPage', "Note' OR 1=1 --");

    expect(Page::query()->whereKey($page->id)->exists())->toBeTrue();
});

it('blocks cross-user IDOR across workspaces, pages, and exports', function (): void {
    $victim = User::factory()->create();
    $attacker = User::factory()->create();

    $victimWorkspace = Workspace::factory()->for($victim)->create(['slug' => 'victim-vault']);
    $victimPage = Page::factory()->for($victimWorkspace)->create([
        'title' => 'Victim Secret Note',
        'content' => 'Top secret content',
    ]);

    $attackerWorkspace = Workspace::factory()->for($attacker)->create(['slug' => 'attacker-vault']);

    // Attacker cannot export victim's page or workspace zip.
    $this->actingAs($attacker)
        ->get(route('page.export', [$victimWorkspace, $victimPage]))
        ->assertForbidden();

    $this->actingAs($attacker)
        ->get(route('workspace.export', $victimWorkspace))
        ->assertForbidden();

    // Attacker cannot switch into victim's workspace or delete/edit victim's page via Livewire.
    Livewire::actingAs($attacker)
        ->test(WorkspaceShell::class, ['workspace' => $attackerWorkspace])
        ->call('switchWorkspace', $victimWorkspace->id)
        ->call('deletePage', $victimPage->id)
        ->call('updatePageStatus', $victimPage->id, 'completed');

    expect($victimPage->fresh())->not->toBeNull()
        ->and($victimPage->fresh()->content)->toBe('Top secret content');
});

it('prevents open redirects on login next parameter while allowing safe shared note redirects', function (): void {
    $user = User::factory()->create([
        'email' => 'collab@airel.test',
        'password' => Hash::make('secret-pass-123'),
    ]);

    // External URL must be ignored (no open redirect).
    $this->get(route('login', ['next' => 'https://evil.example/phish']))->assertOk();
    $this->post(route('login.store'), [
        'email' => 'collab@airel.test',
        'password' => 'secret-pass-123',
    ])->assertRedirect(route('workspace'));

    $this->post(route('logout'));

    // Safe relative /s/{token} path must redirect back after sign in.
    $this->get(route('login', ['next' => '/s/validToken1234567890']))->assertOk();
    $this->post(route('login.store'), [
        'email' => 'collab@airel.test',
        'password' => 'secret-pass-123',
    ])->assertRedirect('/s/validToken1234567890');
});

it('sends defensive HTTP security headers and persists appearance and idle timeout settings', function (): void {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->for($user)->create();

    $shared = Page::factory()->for($workspace)->create([
        'title' => 'Header Check',
        'share_token' => 'header-check-token-123456789012',
        'share_permission' => SharePermission::View,
    ]);

    $this->get(route('pages.shared', $shared->share_token))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'no-referrer');

    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->call('updateAppearance', 'theme', 'dark')
        ->call('updateAppearance', 'accent', 'indigo')
        ->call('updateAppearance', 'editor_font', 'serif')
        ->call('updateAppearance', 'page_width', 'focused')
        ->call('updateIdleTimeout', 30);

    $user->refresh();

    expect($user->theme)->toBe('dark')
        ->and($user->accent)->toBe('indigo')
        ->and($user->editor_font)->toBe('serif')
        ->and($user->page_width)->toBe('focused')
        ->and($user->idle_timeout_minutes)->toBe(30);
});
