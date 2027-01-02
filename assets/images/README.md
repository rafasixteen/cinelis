# CineLis identity

The CineLis identity pairs a continuous C-shaped ring with a rounded play button. The outlined wordmark sits close to the mark as one compact lockup. Its restrained shapes and ocean colors follow the supplied Laje brandbook's approach to solid, calm branding while keeping CineLis's own cinema symbol.

## Assets

| Asset                                              | Use                                                                          |
| -------------------------------------------------- | ---------------------------------------------------------------------------- |
| `logo-with-wordmark-light.svg`                    | Full logo on light surfaces                                                  |
| `logo-with-wordmark-dark.svg`                     | Full logo on dark surfaces, including the backoffice sidebar in either theme |
| `logo-with-wordmark-light.png` / `logo-with-wordmark-dark.png` | Matching 1184 × 288 transparent PNG exports                   |
| `logo-light.svg` / `logo-dark.svg`                | Standalone 72 × 72 symbol                                                    |
| `logo-preview.html`                                | Open locally to compare both variants and header-size usage                  |

Both full SVGs use the same 296 × 72 view box and identical geometry. The mark is built from concentric circles with 32 px and 20 px radii, a symmetrical 80° opening, and an equilateral play triangle with gently rounded corners. All lettering is outlined, so no external fonts are required. Backgrounds and negative spaces are transparent. Use SVG for the application UI. Recommended full-logo height is 36–40 px; use the symbol alone when space is tighter. Preserve the aspect ratio and allow at least half a symbol's width around the lockup.

## Colors and theme tokens

| Role                                         | Light surface | Dark surface |
| -------------------------------------------- | ------------- | ------------ |
| Background                                   | `#EEF1F7`     | `#05080F`    |
| Symbol                                      | `#1D4766`     | `#EEF1F7`    |
| `--primary`                                 | `#1D4766`     | `#B7C9DC`    |
| Wordmark                                     | `#05080F`     | `#EEF1F7`    |
| Primary action text / `--primary-foreground` | `#EEF1F7`     | `#05080F`    |

`common/assets/css/layouts/base.css` and Android color resources use the same light and dark palette. The dark sidebar uses `#0B1A2B` with `#EEF1F7` text. Semantic status colors remain distinct for their meaning.

Existing Excalidraw mockups may show older embedded logo artwork. The application uses the SVG assets here.

## Creation

The logo uses SVG geometry and outlined lettering, with transparent PNG exports for Android. The two variants share the same paths and differ only in fill colors.

Inter's license is included in `INTER-LICENSE.txt`.
