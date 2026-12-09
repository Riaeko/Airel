# Design System: Airel

## Visual Identity
Airel uses a calm, high-contrast studio-paper aesthetic tuned for long reading/writing sessions on both desktop and mobile PWA. Surfaces are separated by subtle tonal shifts and hairline borders rather than heavy shadows or decorative gradients.

## Color Tokens

### Light Theme (Default)
| Token | Value | Role |
| --- | --- | --- |
| `--airel-bg` | `#FFFFFF` | Primary document canvas |
| `--airel-surface` | `#F8F8F7` | Navigation rail, AI sidebar, cards |
| `--airel-hover` | `#F1F1EF` | Interactive hover surface |
| `--airel-active` | `#E8E8E5` | Selected nav/tree row |
| `--airel-border` | `#E5E7EB` | Hairline dividers |
| `--airel-border-strong` | `#D1D5DB` | Interactive control outlines |
| `--airel-ink` | `#111827` | Primary text (17.74:1 on white) |
| `--airel-ink-secondary` | `#4B5563` | Secondary body copy |
| `--airel-muted` | `#5A5F69` | Metadata and helper labels |
| `--airel-accent` | `#111827` | Primary action surface (swappable via `data-accent`) |

### Dark Theme (`data-theme="dark"`)
| Token | Value | Role |
| --- | --- | --- |
| `--airel-bg` | `#0E0E11` | Primary document canvas |
| `--airel-surface` | `#151519` | Sidebars and elevated cards |
| `--airel-hover` | `#1E1E24` | Hover state |
| `--airel-active` | `#27272E` | Active row |
| `--airel-border` | `#26262D` | Dividers |
| `--airel-ink` | `#F4F4F5` | Primary ink (17.53:1 on canvas) |
| `--airel-muted` | `#A1A1AA` | Metadata ink (7.04:1 on surface) |
| Selection | `#E4E4E7` bg / `#0C0C0E` fg | High-contrast unlayered selection |
| Caret & I-Beam | `#FFFFFF` | Bright caret + white-outlined SVG I-beam cursor |

### Warm Sepia Theme (`data-theme="sepia"`)
- Canvas `#FAF6EE`, Surface `#F2ECE0`, Border `#DFD5C3`, Primary Ink `#1C1917`, Selection `#FDE68A`.

### Optional Accents (`data-accent`)
- `mono` (default), `indigo` (`#4338CA` / `#4F46E5`), `emerald` (`#047857` / `#10B981`), `amber` (`#B45309` / `#F59E0B`), `rose` (`#BE123C` / `#E11D48`).

## Typography
- **UI & Display**: Self-hosted `Inter` (`font-feature-settings: 'cv02', 'cv03', 'cv04', 'cv11'`), tight display tracking (`-0.03em`), fluid hero scale (`clamp(2rem, 4.5vw, 3.25rem)`).
- **Code, Links & Counters**: Self-hosted `JetBrains Mono` strictly for Markdown source, `[[Wiki-Links]]`, keyboard shortcuts, and tabular numeric counters.
- **Reading Preference**: Optional `sans`, `serif`, or `mono` on `.airel-prose`, plus `focused` (760px), `standard` (980px), and `wide` (1320px) document measure.

## Iconography & Browser Surfaces
- All UI chrome icons use uniform `1.5px-1.6px` stroke inline SVGs (zero decorative emoji in buttons or nav chrome; user-chosen document icons remain user content).
- Custom thin scrollbars (`scrollbar-width: thin`), themed `::selection`, `caret-color`, `:focus-visible` outlines, and `100dvh` mobile app shell height.

## Responsive & Mobile Ergonomics
- **Mobile Navigation**: 5-tab fixed bottom bar (`60px` + `env(safe-area-inset-bottom)`), active top pill indicator, `pb-24` scroll clearance, and clickable header title opening the spacious `88vw` Pages sheet.
- **Touch Targets**: `40px-44px` tap targets on mobile buttons, drawer close triggers, sidebar page rows, and compact mobile `More (⋯)` document action menu.
- **Mobile Document Density**: Collapsible 1-line summary bar for page properties on `< md` viewports so note content appears immediately.
