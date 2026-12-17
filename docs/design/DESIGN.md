---
name: "Jalan Tikus — Field Companion Design System"
description: "A tactile, daylight-legible editorial field journal and cartographic companion for independent Bali exploration."
---

## Overview

Jalan Tikus is a self-guided, story-led exploration kit for people who already know Bali—repeat visitors, long-stay residents, and independent riders. The digital companion is a quiet, considered field instrument that extends the physical kit (folded hand-drawn map, A5 story book, A6 field logbook, and A6 conversation companion) without competing with the island.

The visual language draws from **editorial field journals**, **hand-drawn cartography**, and **woodcut ink printmaking**: warm archival paper surfaces, deep forest ink, burnt sienna accents for discoveries and pins, and crisp serif/humanist-sans typography designed for high-contrast legibility in bright Balinese daylight.

**Do's and Don'ts:**
- **Do** keep interfaces calm, spacious, and legible outdoors with generous touch targets (44px+ minimum).
- **Do** use ink-like hairline borders (`outline-variant`), subtle paper tonal shifts, and hand-drawn SVG cartographic motifs.
- **Don't** use generic travel-app templates, palm trees, sunset gradients, batik wallpaper, Barong masks, or tropical script fonts.
- **Don't** use glassmorphism (`backdrop-blur`), neon glows, heavy drop shadows, gamification badges, points, or route-progress bars.

## Colors

The palette is anchored in the Jalan Tikus illustrated rat emblem: deep forest ink (`#1B2D1F`) for primary actions and inked map regions, warm archival parchment (`#FFF9EB` and `#F3EDDF`) for paper surfaces, field ochre (`#7F5612` / `#C5934B`) for secondary warmth, and burnt orange (`#DF6D19`) used sparingly for map pins, exclamation marks, and active discovery markers.

- **Primary (`#1B2D1F`):** Deep forest ink used for primary buttons, active navigation states, and inked-in visited regions.
- **Secondary (`#7F5612`):** Field ochre for subtle metadata, audio/logbook accents, and warm containers.
- **Tertiary / Accent (`#DF6D19` / `#9A4600`):** Burnt sienna for map markers, treasure highlights, and dead-end caution accents.
- **Surfaces (`#FFF9EB` → `#E8E2D4`):** Unbleached paper tones that step gently inward/outward without harsh pure white or drop shadows.

```yaml
colors:
  primary: "#1B2D1F"
  on-primary: "#FFF9EB"
  primary-container: "#D2E8D3"
  on-primary-container: "#0D1F12"
  secondary: "#7F5612"
  on-secondary: "#FFFFFF"
  secondary-container: "#FFEEDC"
  on-secondary-container: "#452B00"
  tertiary: "#9A4600"
  on-tertiary: "#FFFFFF"
  tertiary-container: "#FFDBC9"
  on-tertiary-container: "#532200"
  accent: "#DF6D19"
  on-accent: "#272727"
  error: "#BA1A1A"
  on-error: "#FFFFFF"
  error-container: "#FFDAD6"
  on-error-container: "#93000A"
  background: "#FFF9EB"
  on-background: "#1D1C13"
  surface: "#FFF9EB"
  surface-dim: "#DFDACC"
  surface-bright: "#FFF9EB"
  surface-container-lowest: "#FFFFFF"
  surface-container-low: "#F9F3E5"
  surface-container: "#F3EDDF"
  surface-container-high: "#EEE8DA"
  surface-container-highest: "#E8E2D4"
  on-surface: "#1D1C13"
  surface-variant: "#DFE4DC"
  on-surface-variant: "#434843"
  outline: "#737872"
  outline-variant: "#C3C8C0"
  inverse-surface: "#333027"
  inverse-on-surface: "#F6F0E2"
  inverse-primary: "#B7CCB7"
```

## Typography

A three-role editorial pairing balances literary storytelling with outdoor mobile clarity:
- **Crimson Pro** (`headline`, `display`): An Old Style Garalde serif for expedition titles, waypoint names, and editorial quotes.
- **Recursive** (`body`, `label`): A crisp humanist sans-serif with open counters for daylight legibility on mobile screens.
- **Source Code Pro** (`mono`): A clean monospace for coordinates, distances (`~45–50 km`), and last-checked dates.

```yaml
typography:
  display-lg:
    fontFamily: "Crimson Pro"
    fontSize: 40px
    fontWeight: 700
    lineHeight: 44px
    letterSpacing: -0.5px
  display-lg-mobile:
    fontFamily: "Crimson Pro"
    fontSize: 32px
    fontWeight: 700
    lineHeight: 36px
    letterSpacing: -0.25px
  headline-lg:
    fontFamily: "Crimson Pro"
    fontSize: 32px
    fontWeight: 600
    lineHeight: 38px
    letterSpacing: -0.25px
  headline-md:
    fontFamily: "Crimson Pro"
    fontSize: 24px
    fontWeight: 600
    lineHeight: 30px
    letterSpacing: 0px
  headline-sm:
    fontFamily: "Crimson Pro"
    fontSize: 20px
    fontWeight: 600
    lineHeight: 26px
    letterSpacing: 0px
  title-md:
    fontFamily: "Recursive"
    fontSize: 16px
    fontWeight: 600
    lineHeight: 22px
    letterSpacing: 0px
  body-lg:
    fontFamily: "Recursive"
    fontSize: 16px
    fontWeight: 400
    lineHeight: 24px
    letterSpacing: 0px
  body-md:
    fontFamily: "Recursive"
    fontSize: 14px
    fontWeight: 400
    lineHeight: 21px
    letterSpacing: 0px
  body-sm:
    fontFamily: "Recursive"
    fontSize: 12px
    fontWeight: 400
    lineHeight: 18px
    letterSpacing: 0.1px
  label-lg:
    fontFamily: "Recursive"
    fontSize: 14px
    fontWeight: 600
    lineHeight: 20px
    letterSpacing: 0.1px
  label-md:
    fontFamily: "Recursive"
    fontSize: 12px
    fontWeight: 600
    lineHeight: 16px
    letterSpacing: 0.2px
  label-sm:
    fontFamily: "Recursive"
    fontSize: 11px
    fontWeight: 600
    lineHeight: 14px
    letterSpacing: 0.3px
  mono-sm:
    fontFamily: "Source Code Pro"
    fontSize: 12px
    fontWeight: 500
    lineHeight: 16px
    letterSpacing: 0px
```

## Layout & Spacing

Mobile-first (`390px` viewport) with comfortable one-handed reachability when stationary, adapting cleanly to tablet and desktop (`max-w-3xl` centered editorial column on larger screens). Built on a strict 4px/8px grid with generous outer page margins (`20px`) and breathing room between journal sections.

```yaml
spacing:
  gutter-xs: 4px
  gutter-sm: 8px
  gutter-md: 16px
  gutter-lg: 24px
  gutter-xl: 32px
  section: 40px
  page-margin: 20px
```

## Elevation & Depth

Depth is conveyed through **tonal paper layering** (`surface` → `surface-container-low` → `surface-container`) and **crisp 1px ink-like borders** (`outline-variant`), rather than drop shadows or blur. Floating map controls or bottom navigation bars use `surface-container-lowest` with a clean `1px` `outline-variant` border so they stay crisp in bright sunlight.

## Shapes

Cards, field notes, and buttons use understated, tactile corners—neither pill-heavy nor brutally sharp—reminiscent of trimmed paper stock and A6 spiral notebooks.

```yaml
rounded:
  sm: 4px
  DEFAULT: 8px
  md: 12px
  lg: 16px
  xl: 20px
  full: 9999px
```

## Motion & Micro-interaction

Motion is deliberate, calm, and minimal—never distracting or decorative. Interactive taps respond within `100ms`, and drawers or story panels settle smoothly over `220ms`. No pulsing dots, no looping animations, and no auto-playing media.

```yaml
motion:
  state-change:
    duration: 100ms
    delay: 0ms
    timingFunction: ease-out
  surface-enter:
    duration: 220ms
    delay: 0ms
    timingFunction: cubic-bezier(0.2, 0, 0, 1)
  surface-exit:
    duration: 150ms
    delay: 0ms
    timingFunction: cubic-bezier(0.3, 0, 1, 1)
```

## Voice & Content Strategy

- **Tone of voice:** Curious, observant, understated, and respectful. Sounds like a thoughtful friend who knows Bali's back lanes—never like a tour guide, salesperson, or gamified app.
- **Capitalisation:** Sentence case for headings, buttons, and navigation labels; proper nouns for Balinese places and terms.
- **Terminology:** Always use *expedition* (not tour or route), *waypoint* (not stop or checkpoint), *treasure* (for map discoveries: postcard, voice memo, practical tip), and *field logbook* / *journal*.
- **Button labels:** Clear verb phrases (`Open in Google Maps`, `Play local voice`, `Write a postcard`), never generic `OK` or `Submit`.
- **Warnings & empty states:** Calm and informative—dead-end warnings explain the time cost without forbidding exploration; empty states invite observation without pressuring completion.

## Components

Component implementations live as individual HTML sticker sheet files in
`components/`. Each file contains the canonical, styled HTML components with
`<!-- COMPONENT: name -->` comment markers. Read each file before use.

- **Button** → `@components/button.html` — `button-primary`, `button-icon`, `button-with-icon`
- **Card** → `@components/card.html` — `card-elevated`, `card-action`, `card-interactive`, `card-interactive-2`
- **Chip** → `@components/chip.html` — `chip-action`, `chip-input`, `chip-with-icon`
- **Tabs** → `@components/tabs.html` — `tabs-horizontal`, `tabs-with-icon`
- **Typography** → `@components/typography.html` — `typography-display`, `typography-body`, `typography-label`
