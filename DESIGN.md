# DESIGN.md — MonSI (Monitoring Skripsi & Wi-Fi Lab)

Dial: ENERGY 2 / RHYTHM 2 / MOTION 1

## Identity & Mood
- **Style:** Warm Lab Editorial (academic instrumentation clarity paired with warm stone paper surfaces and a deep forest-teal focal anchor).
- **Audience:** Thesis students, academic supervisors, and lab administrators on desktop and mobile.
- **Identity Motif:** One deep forest-teal focal surface (`#0D2B2A`) per screen carrying live lab context or primary hero value, paired with warm stone canvas (`#F3F4F0`) and subtle layered white sheets (`#FFFFFF`).

## Color Palette (2 core + 1 accent + warm neutrals)
- **Canvas:** `#F3F4F0` (warm stone paper)
- **Surface (Elevated):** `#FFFFFF` with border `#DCE1DC`
- **Surface (Recessed):** `#ECEFE9`
- **Focal Surface (Core 1):** `#0D2B2A` (deep forest-teal ink)
- **Primary Ink (Core 2):** `#122026`, Secondary Muted Ink: `#4B5E63` (WCAG AA >= 5.4:1 on canvas)
- **Brand Accent:** `#0F766E` (MonSI teal; hover `#0B5E58`, soft tint `#E3F2EF`)
- **Semantic Status Only:** Amber `#B45309` (pending/behind), Crimson `#BE123C` (absent/destructive)

## Typography
- **Display & UI Sans:** `Plus Jakarta Sans` (tight `-0.025em` tracking on H1/H2 for clear editorial hierarchy over 14px body text).
- **Tabular Data:** `JetBrains Mono` (`tabular-nums`) strictly for NIM, timestamps, IP/MAC, durations, and numeric ratios.

## Surface Elevation & Radius
- **3-level hierarchy:** Recessed (`#ECEFE9`, flat) < Elevated (`.sheet`, 14px radius, subtle 2-layer shadow) < Focal (`.sheet-focal`, `#0D2B2A`, white/mint typography).
- **Radius variation:** Containers `14px`, buttons & inputs `10px`, square action buttons `8px`, status pills `999px`.

## Motion & Accessibility
- **Motion (Dial 1):** Snappy 150ms hover/focus/active transitions only; disabled under `prefers-reduced-motion: reduce`.
- **Accessibility:** Base `cursor: pointer` on all enabled controls, visible `2px` `:focus-visible` outline, >= 44px mobile tap targets, explicit `width`/`height` on all `<img>`, `aria-label` on icon-only buttons.
