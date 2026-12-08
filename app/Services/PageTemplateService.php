<?php

namespace App\Services;

class PageTemplateService
{
    /**
     * @return list<array{key: string, label: string, description: string, icon: string, category: string}>
     */
    public function catalog(): array
    {
        return [
            [
                'key' => 'blank',
                'label' => __('Blank Note'),
                'description' => __('Clean Markdown canvas'),
                'icon' => '📄',
                'category' => 'General',
            ],
            [
                'key' => 'meeting',
                'label' => __('Meeting Notes'),
                'description' => __('Agenda, decisions, and action items'),
                'icon' => '🗓️',
                'category' => 'General',
            ],
            [
                'key' => 'rfc',
                'label' => __('Architecture RFC'),
                'description' => __('Context, system design, and trade-offs'),
                'icon' => '🏗️',
                'category' => 'Engineering',
            ],
            [
                'key' => 'study',
                'label' => __('Study Summary'),
                'description' => __('Key concepts, notes, and review questions'),
                'icon' => '📘',
                'category' => 'Research',
            ],
            [
                'key' => 'weekly',
                'label' => __('Weekly Hub'),
                'description' => __('Priorities, task checklist, and reflection'),
                'icon' => '🧭',
                'category' => 'General',
            ],
        ];
    }

    /**
     * @return array{title: string, icon: string, category: string, content: string}
     */
    public function build(string $key, ?string $customTitle = null): array
    {
        $today = now()->format('Y-m-d');

        return match ($key) {
            'daily' => [
                'title' => $customTitle ?: $today,
                'icon' => '📅',
                'category' => 'Daily',
                'content' => <<<MD
# {$today}

## Top Focus

- [ ] Define the main outcome for today
- [ ] Review open notes and backlinks

## Tasks

- [ ] Follow up on priority items
- [ ] Capture new ideas with [[Wiki-Links]]

## Notes & Reflections

Write quick observations, meeting takeaways, or links to related project notes here.
MD,
            ],
            'meeting' => [
                'title' => $customTitle ?: "Meeting Notes ({$today})",
                'icon' => '🗓️',
                'category' => 'General',
                'content' => <<<MD
# Meeting Notes ({$today})

## Attendees & Context

- Participants:
- Related note:

## Agenda

1. Key update
2. Open blockers

## Decisions

- Record final decisions clearly here.

## Action Items

- [ ] Owner: Next concrete step
- [ ] Owner: Follow-up item
MD,
            ],
            'rfc' => [
                'title' => $customTitle ?: 'Architecture RFC',
                'icon' => '🏗️',
                'category' => 'Engineering',
                'content' => <<<'MD'
# Architecture RFC

## Problem Statement

Describe the technical problem, constraints, and goals.

## Proposed Design

Outline data flow, schema changes, and links to related specs via [[Wiki-Links]].

## Trade-offs & Alternatives

- Option A:
- Option B:

## Verification Plan

- [ ] Unit and feature tests added
- [ ] Query indexes verified
MD,
            ],
            'study' => [
                'title' => $customTitle ?: 'Study Summary',
                'icon' => '📘',
                'category' => 'Research',
                'content' => <<<'MD'
# Study Summary

## Core Concepts

- Concept 1:
- Concept 2:

## Detailed Notes

Summarize readings, formulas, or examples in your own words and link related topics with [[Wiki-Links]].

## Review Checklist

- [ ] Explain the core idea without looking at notes
- [ ] Generate study flashcards in the Vault Co-Pilot
MD,
            ],
            'weekly' => [
                'title' => $customTitle ?: "Weekly Hub ({$today})",
                'icon' => '🧭',
                'category' => 'General',
                'content' => <<<MD
# Weekly Hub ({$today})

## Top Priorities

- [ ] Ship main milestone
- [ ] Connect orphan notes in Knowledge Graph
- [ ] Review active projects in Kanban

## Errands & Admin

- [ ] Weekly check-in
- [ ] Clean up draft notes

## Weekly Reflection

What went well this week, and what needs attention next week?
MD,
            ],
            default => [
                'title' => $customTitle ?: 'Untitled Note',
                'icon' => '📄',
                'category' => 'General',
                'content' => '# '.($customTitle ?: 'Untitled Note')."\n\n",
            ],
        };
    }
}
