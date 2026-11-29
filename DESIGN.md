---
name: CampusTrade
description: A student marketplace painted like a rickshaw panel; every listing is an enamel tin plate.
colors:
  ink: "#16120f"
  ink-soft: "#57544e"
  tin: "#f6f5f1"
  tin-deep: "#e6e4dd"
  plate: "#ffffff"
  field: "#24272c"
  field-ink: "#ecebe6"
  rani: "#bb3f5a"
  rani-deep: "#9b344a"
  marigold: "#f7c531"
  cobalt: "#3b5a8f"
  chrome: "#d5dae0"
  danger: "#c81e1e"
typography:
  display:
    fontFamily: "Bricolage Grotesque, ui-sans-serif, system-ui, sans-serif"
    fontSize: "clamp(2.6rem, 6vw, 4.5rem)"
    fontWeight: 800
    lineHeight: 0.98
    letterSpacing: "-0.01em"
  headline:
    fontFamily: "Bricolage Grotesque, ui-sans-serif, system-ui, sans-serif"
    fontSize: "3rem"
    fontWeight: 800
    lineHeight: 0.98
    letterSpacing: "-0.01em"
  title:
    fontFamily: "Bricolage Grotesque, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.125rem"
    fontWeight: 700
    lineHeight: 1.375
  price:
    fontFamily: "Bricolage Grotesque, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.5rem"
    fontWeight: 800
    lineHeight: 0.95
    letterSpacing: "-0.035em"
    fontFeature: "tnum, lnum"
  body:
    fontFamily: "Bricolage Grotesque, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1rem"
    fontWeight: 400
    lineHeight: 1.5
    fontFeature: "ss01"
  label:
    fontFamily: "Bricolage Grotesque, ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.875rem"
    fontWeight: 600
    lineHeight: 1.25
rounded:
  control: "0.625rem"
  plate: "0.875rem"
  pill: "999px"
spacing:
  "1": "4px"
  "1.5": "6px"
  "2": "8px"
  "3": "12px"
  "4": "16px"
  "5": "20px"
  "6": "24px"
  "8": "32px"
  "10": "40px"
  "12": "48px"
  "14": "56px"
  "16": "64px"
  "20": "80px"
components:
  button-marigold:
    backgroundColor: "{colors.marigold}"
    textColor: "{colors.ink}"
    rounded: "{rounded.control}"
    padding: "10px 20px"
    height: "44px"
  button-rani:
    backgroundColor: "{colors.rani}"
    textColor: "{colors.plate}"
    rounded: "{rounded.control}"
    padding: "10px 20px"
    height: "44px"
  button-rani-hover:
    backgroundColor: "{colors.rani-deep}"
  button-plate:
    backgroundColor: "{colors.plate}"
    textColor: "{colors.ink}"
    rounded: "{rounded.control}"
    padding: "10px 20px"
    height: "44px"
  button-pressed:
    boxShadow: "inset 0 3px 7px -1px rgb(22 18 15 / 0.45)"
    translate: "0 1px"
  chip:
    backgroundColor: "{colors.plate}"
    textColor: "{colors.ink}"
    rounded: "{rounded.pill}"
    padding: "6px 14px"
    height: "36px"
  chip-current:
    backgroundColor: "{colors.ink}"
    textColor: "{colors.marigold}"
  plate:
    backgroundColor: "{colors.plate}"
    textColor: "{colors.ink}"
    rounded: "{rounded.plate}"
  input:
    backgroundColor: "{colors.tin}"
    textColor: "{colors.ink}"
    rounded: "{rounded.control}"
    height: "48px"
  hood:
    backgroundColor: "{colors.ink}"
    textColor: "#ffffff"
    height: "64px"
---

# Design System: CampusTrade

## Overview

**Creative North Star: "Rickshaw Enamel"**

CampusTrade is painted, not printed. Each listing is a white enamel tin plate with a lamp-black outline; page-scale fields are flat gloss enamel (graphite); frames carry hand-painted petal-and-rosette ornament on muted rose. Headings are sign-written: heavy caps with an ink outline and a stepped letter shade. Everything else stays plain, legible and fast, because people use it on phones outdoors and in bright classrooms.

The world has one loud layer and one quiet layer. The loud layer (fields, ornament bands, sign-paint headings, the stamp) frames the page. The quiet layer (plates, plain body text, tabular prices) carries the work. Saturation sits where action lives. State is shown as a material change (fresh plate, hazard tape, painted stamp, hatching), never as a tint alone.

Light only. There is no dark theme; the palette was picked for glare, not for night use.

**Key Characteristics:**
- One family, Bricolage Grotesque: sign-writer caps for headings, plain weights for everything else.
- 2px ink outlines on every plate, control, chip and band.
- Ornament lives on frames and bands, never behind copy.
- Prices, counters, codes and dates always use tabular numerals.
- Controls are painted plates that sink into the page on press (an inset shadow, keeping their colour); disabled is hatched, not faded.
- Operate surfaces (cart, checkout, dashboards) use a rationed version of the world.

## Colors

A small enamel palette: one ink, two neutrals, one graphite field, and three paints (marigold stays bright; rose and slate blue are muted), each with a fixed job.

### Primary
- **Rani Rose** (rani, muted): primary action buttons (Join, post), ornament band ground, the hero's painted frame, the stamp, and the default letter shade on sign-paint headings. Hover deepens to **Rani Deep** (rani-deep).

### Secondary
- **Graphite Field** (field): page-scale enamel field for the hero and the closing band, and the "For rent" badge. Text on it is **Field Ink** (field-ink).
- **Marigold** (marigold): the search button and other single most-wanted actions, accent words in headings, selection highlight, and the hazard tape.

### Tertiary
- **Slate Cobalt** (cobalt, muted): links on tin and plate, focus rings, the "Service" badge.

### Neutral
- **Lamp Black** (ink): text, every outline, the footer ground, the selected state.
- **Soft Ink** (ink-soft): secondary text, metadata, placeholder text.
- **Tin** (tin): the page ground and input wells.
- **Tin Deep** (tin-deep): dashed dividers inside plates, quiet fills.
- **White Enamel** (plate): plates, chips, secondary buttons.
- **Chrome** (chrome): the hood band only.
- **Danger** (danger): field errors, shown in a plate with an ink outline.

### Named Rules
**The Paint Where Action Lives Rule.** Rani, marigold and field fill only actions, state badges, fields and frames. Running text and plate interiors stay ink on white or tin.

**The Pattern Not Tint Rule.** Every state change swaps a pattern or material: tape for reserved, stamp for done, diagonal hatching for disabled, booked or taken. Color alone never carries state.

## Typography

**Display Font:** Bricolage Grotesque (with ui-sans-serif, system-ui)
**Body Font:** Bricolage Grotesque, same file, self-hosted variable 200–800

**Character:** One grotesque doing two jobs. At 800 weight in caps with an ink outline it reads as a painted sign; at 400–700 it is a plain, open text face.

### Hierarchy
- **Display** (800, 2.6rem phone / 3.75rem sm / 4.5rem lg, 0.98): sign-paint caps, the hero headline only.
- **Headline** (800, 2.25rem / 3rem md, 0.98): sign-paint section titles. Sub-heads use 1.875rem.
- **Title** (700, 1.125–1.25rem, snug): plate titles and item names, max two lines.
- **Price** (800, 1.25–2.25rem, 0.95, -0.035em, tabular): sign weight without outline or caps; prices, totals, codes.
- **Body** (400, 1rem; lead 1.125–1.25rem, relaxed): copy, kept to about 65ch.
- **Label** (600–700, 0.75–0.875rem): chips, badges, metadata rows, button text (700).

### Named Rules
**The Sign-Paint Is For Titles Rule.** Outlined, shaded caps are only for page and section titles. Prices, body copy, buttons and labels never use it.

**The Tabular Numerals Rule.** Any number a student compares or types (price, deposit, total, timer, handover code, date, page count) is set in tabular lining numerals.

## Layout

Content sits in a centered container (max 80rem) with 16px gutters on phones, 24px from 640px, 32px from 1024px. Sections breathe at 56px vertically on phones and 80px from 768px. Spacing uses Tailwind's 4px base, limited to the steps in the frontmatter (1 through 20).

Listing grids run two columns on phones, four from 1024px, with 12px gaps on phones and 20px above. Feature rows stack on phones and go three-up from 1024px. Category chips scroll horizontally on phones instead of wrapping. The hood is a 64px sticky band; on phones nav collapses into a menu button that opens a white plate panel.

On the hero, the painted frame appears as a full nine-slice border from 1024px; below that it becomes ornament bands top and bottom so the frame never squeezes phone content.

## Elevation & Depth

Depth is mostly paint and outline: a 2px ink line separates every surface. The only true shadow is a soft, low drop under plates so they read as tins lifted off the tin ground. The stepped shade under sign-paint lettering is a painted letter shade, part of the lettering, not elevation.

### Shadow Vocabulary
- **Plate lift** (`box-shadow: 0 6px 18px -8px rgb(22 18 15 / 0.35)`): every plate. Nothing else gets a box shadow.
- **Letter shade** (`text-shadow: 0.035em 0.035em 0 rani, 0.07em 0.07em 0 rani`): sign-paint headings only; ink shade on the graphite field.

### Named Rules
**The Outline Before Shadow Rule.** If a surface needs separating, give it a 2px ink outline. Do not add a heavier or harder box shadow.

## Shapes

One radius family. Plates are gently rounded (0.875rem); controls and inputs a step tighter (0.625rem), so a button sits visibly inside a plate. Chips, badges and slot pills are full pills. Inner segmented controls inside a plate use the plate radius minus 6px. The only deliberate exception is the stamp, a slightly rounded double-ruled rectangle set at -9°.

Small playful tilts (-6° to +2°) are allowed on demonstration objects (tape, code plate, stamp), never on working controls or listing plates.

## Components

### Buttons
Painted plates that press in.
- **Shape:** control radius (0.625rem), 2px ink outline, min height 44px, 10px × 20px padding, 700 weight.
- **Marigold:** the one most-wanted action per view (Search, Join free in the closing band).
- **Rani:** primary account actions (Join free, post); hover deepens to rani-deep.
- **Plate:** secondary actions and pagination. **Ghost on field:** field-ink outline and text, used only on the graphite field.
- **Hover / Press:** lift 1.5px on hover with a soft shadow and a glint sweep; on press drop 1px and sink in (inset shadow), keeping the colour. Icons turn and colour up: + turns into a check when an item is added (the button colours up from rose to marigold); Remove × spins a quarter turn as it reddens; the navbar cart icon turns marigold.
- **Disabled:** soft-ink text on a tin diagonal hatch; no opacity fade.

### Chips
- **Style:** white pill, 2px ink outline, 600 weight 0.875rem, min height 36px.
- **State:** the current chip inverts to ink with marigold text.

### Cards / Containers (Plates)
- **Corner Style:** plate radius (0.875rem).
- **Background:** white enamel on the tin ground.
- **Shadow Strategy:** plate lift only.
- **Border:** 2px ink. Internal dividers are 2px dashed tin-deep.
- **Internal Padding:** 12–16px for cards, 20px for large plates, 8px for the search plate.

### Inputs / Fields
- **Style:** borderless tin well inside a white plate, control radius, 48px tall, 500 weight, soft-ink placeholder, rani caret.
- **Focus:** 2px cobalt ring; globally a 3px cobalt outline with 2px offset (marigold on the graphite field).
- **Error:** a white plate with ink outline and danger text, placed directly under the field, role alert.

### Navigation
- **Hood:** graphite-to-ink vertical gradient with a faint marigold glow top-right, over a painted marigold/rose rule; the bottom edge stays pure ink so the dipped logo tab and its curved shoulders join without a seam. Sticky, 64px, white 600-weight links centred in the 57px band above the rule (`mb-[7px]`). Signed in, the account link is a dark pill with a thin white outline and a marigold initial circle, not a white button. The wordmark plate (Campus on rose, Trade on marigold, ink outline, graduation cap) sits at left in the tab.
- **Footer:** ink ground, a thin ornament band at its top edge, tin-deep text, marigold on hover.

### Listing Plate (signature)
A thin ornament band caps the plate; below it the picture well (square on phones, 4:3 above) over a 2px ink rule, a type badge top-left (For sale marigold, For rent field, Service cobalt) and condition pill top-right, then title, price in price type with its unit, and a dashed-rule metadata row (category, pickup spot, seller and trust score). Image wells load as tin hatching. Picture zoom on hover is 1.03 over 500ms.

### State Materials (signature)
- **Hazard tape:** marigold/ink diagonal stripe with ink edges, laid across a plate for Reserved, with the hold counter in a white tag.
- **Stamp:** rani double rule, 800 caps, tracked +0.06em, -9°; lands once (scale 1.6 to 1, 520ms ease-out-expo) for Handed over. Also used for moderation outcomes.
- **Hatching:** ink diagonal hatch over a picture when a panel sits on it; tin hatch for booked days and taken slots, plus a strike-through.

### Placeholder Art
When a listing has no photo, the seeded art is an enamel ground in one category color, a scalloped medallion, and the object drawn in white or marigold with ink outlines. New placeholder art follows the same recipe using palette colors only.

### Ornament Band
Repeating rosette-and-leaf tile (marigold, graphite, white, ink outline) on muted rose with 2px ink edges, used as a 12–32px band between fields and sections and on top of plates. On large screens the hero frame uses the same motifs as a nine-slice 32px border with corner rosettes.

### Operate Surfaces
Cart, checkout and dashboards use the world on a ration: plates, ink outlines, painted buttons, tabular numerals and state materials stay; ornament stays only on frames and plate caps; sign-paint appears once per page, on the page title. No graphite fields or painted frames around working forms.

## Do's and Don'ts

### Do:
- **Do** put every surface on the 2px ink outline and pick radius from the family: plate 0.875rem, control 0.625rem, pill.
- **Do** set every price, total, timer, code and date in tabular numerals.
- **Do** show state with a material (tape, stamp, hatching, strike-through) plus text, never color alone.
- **Do** make the selected chip invert to ink with marigold text, and pressed buttons sink in.
- **Do** keep ornament on bands, frames and plate caps, with copy on flat enamel or white.
- **Do** honor reduced motion: no autoplay demos, no stamp animation, no button transitions.

### Don't:
- **Don't** add a second font family or a dark theme.
- **Don't** use sign-paint caps on prices, buttons, labels or body copy, or more than once per operate page.
- **Don't** put ornament, hatch or pattern behind running text.
- **Don't** fade disabled controls with opacity; hatch them.
- **Don't** add hard offset box shadows to plates or buttons; plates get the soft plate lift only.
- **Don't** introduce colors outside the palette, including for placeholder art.
