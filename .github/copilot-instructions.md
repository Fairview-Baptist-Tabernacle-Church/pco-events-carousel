# PCO Events Carousel – Copilot Instructions

## What this plugin does

A WordPress plugin that fetches upcoming events from the [Planning Center Online Calendar API](https://developer.planning.center/docs/#/apps/calendar) (filtered to Church Center–visible events only) and renders them as an interactive image carousel via the `[pco_events_carousel]` shortcode.

## Architecture

```
pco-events-carousel.php      ← Plugin entry point: defines constants, requires classes, registers activation hooks
includes/
  class-pco-api.php          ← Singleton. Fetches & normalises PCO events; caches in a WP transient
  class-pco-admin.php        ← Singleton. Settings page (Settings → PCO Events Carousel), cache-flush handler
  class-pco-shortcode.php    ← Singleton. Registers [pco_events_carousel] shortcode; enqueues assets on demand
templates/
  carousel.php               ← Pure HTML/PHP template; receives scoped variables from PCO_Shortcode::render()
assets/
  css/pco-carousel.css       ← Vanilla CSS; all design tokens exposed as --pco-carousel-* custom properties
  js/pco-carousel.js         ← Vanilla JS IIFE; one initCarousel() call per .pco-carousel-wrapper on the page
```

**Data flow:**
1. `PCO_Shortcode::render()` calls `PCO_API::get_instance()->get_upcoming_events()`
2. `PCO_API` checks the `pco_carousel_events` transient; on miss, calls the PCO REST API at `/event_instances?filter=future&include=event&order=starts_at`
3. The response `data` array is `EventInstance` objects; `included` contains their parent `Event` objects. Instances are iterated; those whose parent event lacks `visible_in_church_center` are skipped. The first (earliest) instance per event is kept; `church_center_url` and `published_starts_at` come from the **instance**, while `name`, `image_url`, `summary`, and `description` come from the **included Event**.
4. The result is cached in the transient, then passed by variable scope into `templates/carousel.php` via `include`
5. JS reads `data-autoplay` and `data-autoplay-speed` from `.pco-carousel-wrapper` to configure each instance

## Key conventions

### Singletons
All three classes (`PCO_API`, `PCO_Admin`, `PCO_Shortcode`) are singletons accessed via `ClassName::get_instance()`. Constructors are `private`. New classes should follow the same pattern.

### Settings storage
All plugin options live in a single WordPress option row: `pco_carousel_options` (an associative array). The option name is defined as `PCO_Admin::OPTION_NAME`. Read options with `get_option( 'pco_carousel_options', [] )`. Never introduce separate option keys.

### Cache invalidation
The transient key is `PCO_API::TRANSIENT_KEY` (`pco_carousel_events`). The cache is flushed via `PCO_API::get_instance()->flush_cache()`. This is called automatically when settings are saved (`PCO_Admin::sanitize_options`) and on plugin deactivation. Any new code path that changes event display should also flush the cache.

### Template variable scope
`templates/carousel.php` is loaded via `include` inside `PCO_Shortcode::render()`. Variables are passed by PHP scope — no function arguments, no `extract()`. The available variables are documented in the template's docblock: `$carousel_id`, `$events`, `$autoplay`, `$autoplay_speed`.

### Asset enqueueing
CSS and JS are *registered* on `wp_enqueue_scripts` but only *enqueued* inside `PCO_Shortcode::render()` when the shortcode actually runs. Do not enqueue unconditionally.

### Shortcode attribute overrides
Per-shortcode attributes (`max_events`, `autoplay`, `autoplay_speed`) shadow global plugin settings. The global `max_events` is applied server-side in `PCO_API`; the shortcode can only request *fewer* events (not more) from the cached result via `array_slice`.

### Error handling
`PCO_API` returns `WP_Error` on failure. The shortcode renders the error message only to users with `manage_options`; public visitors see an empty string.

### CSS customisation
All visual tokens are CSS custom properties prefixed `--pco-carousel-*` on `:root`. Themes should override these rather than targeting internal selectors.

### i18n
All user-facing strings use the text domain `pco-events-carousel`. Translators' comments (`/* translators: … */`) are required for strings with placeholders.

### PHP compatibility
Minimum PHP 7.4, minimum WordPress 5.8. Use typed return types (`void`, `self`, `array`, `string`) and null coalescing (`??`) freely. Avoid PHP 8.0+ syntax (named arguments, match expressions, etc.).

### Plugin constants
Defined in the entry point and available everywhere:

| Constant | Value |
|---|---|
| `PCO_CAROUSEL_VERSION` | Plugin version string |
| `PCO_CAROUSEL_PLUGIN_FILE` | Absolute path to `pco-events-carousel.php` |
| `PCO_CAROUSEL_PLUGIN_DIR` | Absolute path to the plugin directory (trailing slash) |
| `PCO_CAROUSEL_PLUGIN_URL` | Public URL to the plugin directory (trailing slash) |

### Normalised event data shape
Each item in the `$events` array passed to the template has these keys:

```php
[
    'id'                 => string,  // PCO Event ID
    'name'               => string,
    'summary'            => string,
    'description'        => string,
    'image_url'          => string,  // may be empty
    'church_center_url'  => string,  // from the EventInstance, may be empty
    'next_start'         => string,  // ISO 8601, from published_starts_at ?? starts_at
    'next_start_display' => string,  // formatted via site date_format + time_format
]
```

### API fetch strategy
`PCO_API::fetch_events()` makes a **single** `wp_remote_get()` call with `per_page=100`. There is no pagination loop. The PCO API uses HTTP Basic Auth (`app_id:app_secret`, base64-encoded). A 401 response is caught and returned as a distinct `WP_Error` code (`pco_unauthorized`).

### Accessibility conventions
The template and JS follow a specific a11y pattern — preserve it when editing:
- `.pco-carousel-wrapper` carries `role="region"` and `aria-label`.
- The track is wrapped in `aria-live="polite"`.
- Slides use `aria-hidden="true/false"` toggled by JS on each `goTo()` call.
- Dot buttons use `role="tab"` / `aria-selected`.
- Keyboard navigation (← / →) is scoped to focus-inside the wrapper.
- Both CSS and JS respect `prefers-reduced-motion`: CSS disables transitions; JS skips the `isAnimating` guard so slides jump instantly.
