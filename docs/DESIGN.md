# CampusTrade design direction (short)

The full design system is in [`/DESIGN.md`](../DESIGN.md). This page is the one-minute version for the team.

**World: Rickshaw Enamel.** Every listing is a hand-painted enamel tin plate: white plate, 2px ink outline, a painted ornament strip, sign-written titles. Ornament lives on frames only, never behind text.

| Decision | Value |
|---|---|
| Font | **Bricolage Grotesque** only (self-hosted, `resources/fonts`). Page titles use `.sign-paint` (caps, ink outline, letter shade); prices use `.numerals` (tabular). |
| Palette | Ink `#16120f` · Tin `#f6f5f1` (page ground) · Plate `#ffffff` · Graphite field `#24272c` · Muted rose `#bb3f5a` (primary action) · Marigold `#f7c531` (search, highlights) · Slate blue `#3b5a8f` (links, focus) |
| Spacing | Tailwind 4px steps: 1, 2, 3, 4, 6, 8, 10, 12, 16, 20. Tight inside a group, generous between sections. |
| Radius | Plates `0.875rem`, controls `0.625rem`, chips are pills. |
| Theme | Light only. Students use it on phones outdoors and in bright rooms. |

**Rules**
1. **Paint where action lives.** Full saturation only on things you can press or act on.
2. **Pattern, not tint.** States read without colour: reserved is hazard tape, disabled is hatched, sold or handed over is a stamp.
3. **Sign-paint is for titles.** One painted title per screen on app pages; never for body text or prices.
4. **Outline before shadow.** Every surface has the 2px ink outline; the only shadow is the soft plate lift.
5. **Honest content.** Real listings and states; never invent user counts, reviews or testimonials. No university names or branding.

**Components** (in `resources/css/app.css` and `resources/views/components`): `.plate`, `.btn-paint` + `.btn-rani` / `.btn-marigold` / `.btn-plate`, `.chip`, `.ornament-band`, `.tape`, `.stamp`, `.hatch-ink`, `<x-listing-plate>`, `<x-icon>`, `<x-wordmark>`, layout `<x-site-layout>`.

**App screens** (cart, checkout, dashboards) use a rationed version: plates, outlines, painted buttons, numerals and state patterns stay; ornament only on frames and plate caps.
