# Design System Master File — Kopi Rahasia

> Reconciled from **UI UX Pro Max** recommendations (`--design-system`, `--domain ux/typography/style/chart/icons`, `--stack laravel`) and Kopi Rahasia's authentic brand identity.
> When building a specific page, check `design-system/kopi-rahasia/pages/[page-name].md` first.

**Project:** Kopi Rahasia (Laravel 12 + MySQL + Blade + Bootstrap 5 + Vite/Lenis)
**Direction:** Editorial Minimalist Coffee House (dark roasted hero, warm cream gallery, serif/sans pairing, restrained motion)
**Design Dials:** Variance `7/10` (Balanced Editorial) · Motion `6/10` (Standard, reduced-motion safe) · Density `4/10` (Customer) / `8/10` (Admin)

---

## 1. Color Palette (WCAG AA Checked)

| Role | Hex | CSS Variable | Notes / Contrast |
|---|---|---|---|
| Espresso (Primary) | `#4E342E` | `--kr-espresso` | On `#F6F3EE`: ~9.8:1 |
| Dark Espresso | `#2B1B18` | `--kr-espresso-dark` | Header/Sidebar/Footer |
| Deep Roast | `#191210` | `--kr-espresso-deeper` | Hero scrim base |
| Light Espresso | `#6D4C41` | `--kr-espresso-light` | Primary hover |
| Cream (Background) | `#F6F3EE` | `--kr-cream` | Main page canvas |
| Warm White (Surface) | `#FFFEFC` | `--kr-warm-white` | Cards & elevated panels |
| Caramel (Decorative Accent) | `#C67C4E` | `--kr-accent` | Borders, icons, spotlight glow |
| Roasted Caramel (CTA Fill) | `#A3572D` | `--kr-accent-btn` | `#FFFFFF` text contrast ~5.0:1 (WCAG AA) |
| Roasted Caramel Hover | `#8D4924` | `--kr-accent-hover` | Clear hover darkening |
| Caramel Text (Accessible) | `#944C23` | `--kr-accent-text` | Text on cream/white ~5.4–5.9:1 (WCAG AA) |
| Gold / Champagne | `#D4AF37` / `#E6C687` | `--kr-gold` / `--kr-champagne` | Dark-bg display accent & focus ring |
| Sage / Taupe Studio Tones | `#5E6B5D` / `#7D7066` | `--kr-sage` / `--kr-taupe` | Alternating product mat tones |
| Success | `#2E7D32` | `--kr-success` | Paid / Approved states |
| Ink / Muted | `#1F1512` / `#62544E` | `--kr-ink` / `--kr-muted` | Body >= 6.1:1 on `#F6F3EE` |
| Hairline Border | `rgba(78, 52, 46, 0.12)` | `--kr-border` | Subtle structural dividers |

## 2. Typography Pairing

- **Display / Editorial Headings:** `Playfair Display` (500, 600, 700 + Italic 500, 600) — Georgia fallback
- **UI & Body:** `Plus Jakarta Sans` (400, 500, 600, 700, 800) — system sans fallback
- **Numbers / Prices / KPIs:** `font-variant-numeric: tabular-nums;`
- **Heading balance:** `text-wrap: balance;` on multi-line hero & section headings
- **Reading measure:** `max-inline-size: 62ch;` on editorial copy
- **Body line-height:** `1.65`

## 3. Spacing Rhythm (8px Scale)

| Token | Value | Usage |
|---|---|---|
| `--space-xs` | `4px` | Micro icon gaps |
| `--space-sm` | `8px` | Compact inline/chip gaps |
| `--space-md` | `16px` | Standard card & form spacing |
| `--space-lg` | `24px` | Card padding & grid gutter |
| `--space-xl` | `32px` | Component group spacing |
| `--space-2xl` | `48px` | Section header gaps |
| `--space-3xl` | `64px`–`96px` | Section vertical rhythm |

## 4. Accessibility & Interaction Rules (UI UX Pro Max)

- **Skip link** (`Lewati ke konten utama`) targeting `#main-content`.
- **Focus Not Obscured (WCAG 2.2 AA):** `scroll-padding-top: 92px` on `html`, `scroll-margin-top: 96px` on section anchors, `2px solid` high-contrast `:focus-visible` ring.
- **Focusable Error Summary:** `role="alert" tabindex="-1"` linking each invalid field error to `#field` while keeping inline `@error` messages.
- **Icons:** Single consistent family (`Bootstrap Icons` local SVG/webfont); `aria-hidden="true"` on decorative icons beside text; accessible `aria-label` on icon-only controls.
- **Live Badge Context:** Screen-reader text (`item di keranjang`) paired with visual badge numbers.
- **Compact Labels:** Pills stay single-line at `375px–390px` with responsive padding/tracking.
- **Motion:** Lenis smooth scrolling + subtle scroll reveal + restrained tilt/spotlight on pointer-fine desktop only; fully disabled under `prefers-reduced-motion: reduce` and touch devices.
- **Charts:** Always provide a collapsible accessible HTML data table fallback alongside Chart.js canvases.
