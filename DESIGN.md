# DESIGN.md | MonSI (Adapted from Unlock Potential Pro Plan)

Dial: ENERGY 3 / RHYTHM 2 / MOTION 2

## Identity & Mood
- **Style:** Neo-Editorial Acid Lime & Charcoal Lab (high-contrast tactile cards with `#2A2B22` ink borders, `#D4ED57` electric lime actions, `#DCE8AD` soft lime highlights, and `#ECEEF0` slate-paper canvas).
- **Audience:** Thesis students, academic supervisors, and lab administrators on desktop and mobile.
- **Identity Motif:** Tactile `#2A2B22` focal anchor cards paired with `#D4ED57` lime primary actions, `#DCE8AD` soft lime highlight blocks, and crisp `1.5px solid #2A2B22` borders across cards and controls.

## Color Palette
- **Primary:** `#D4ED57` (electric acid lime for primary CTAs and focal highlights; paired with `#111827` dark ink, WCAG AAA 13.7:1)
- **Secondary:** `#FFFFFF` (crisp elevated card surfaces)
- **Accent:** `#5A6A18` (deep olive for readable links, chart strokes, and progress bars; WCAG AA 5.9:1 on white)
- **Background:** `#ECEEF0` (clean light neutral canvas)
- **Surface (Lime Highlight):** `#DCE8AD` (inset callouts, active tags, and summary blocks)
- **Focal / Border:** `#2A2B22` (deep olive-charcoal for dark focal surfaces, active navigation, and crisp borders)
- **Text Primary:** `#111827`, **Text Secondary:** `#4B5563`
- **Semantic Status Only:** Amber `#B45309` (pending/behind), Crimson `#BE123C` (absent/destructive)

## Typography
- **Display & UI Sans:** `Inter` (`font-weight: 500–700`, tight `line-height: 1.04–1.12` on display headings; clean 14px body for dense tables and logbooks).
- **Tech Kicker Accent:** `Michroma` (strictly for uppercase micro-kickers and brand accent tags so long Indonesian data rows stay effortless to read).
- **Labels & Technical Data:** `JetBrains Mono` (`600`, `tabular-nums`) for NIM, IP/MAC, clocks, ratios, and status pills.

## Surface Elevation & Radius
- **Card radius:** `16px`
- **Control radius (buttons, inputs, icon actions):** `8px`
- **Pill radius:** `9999px`
- **Elevation:** Flat canvas (`#ECEEF0`) < Lime inset (`.sheet-inset`, `#DCE8AD`) < Crisp white card (`.sheet`, `#FFFFFF`, `1.5px solid #2A2B22`, offset shadow) < Focal block (`.sheet-focal`, `#2A2B22`, `#D4ED57` highlights).

## Motion & Accessibility
- **Motion:** Tactile `-1px` hover lift with offset shadow expansion and `+1px` active press on controls; disabled under `prefers-reduced-motion: reduce`.
- **Accessibility:** Base `cursor: pointer`, visible `2px` `:focus-visible` outline, >= 44px mobile tap targets, explicit `width`/`height` on `<img>`, `aria-label` on icon-only buttons.
