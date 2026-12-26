# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/).

## [Unreleased]

## 0.10.0 (December 26, 2026)

### Added
- **Both** option for Default View and `view="both"` — shows the map above the meeting list.
- **Header** field — show or hide the widget's header bar. A `hideHeader` key in Widget Configuration wins over it.
- **Show Formats** and **Inline Formats** fields, plus `show_formats` and `inline_formats` shortcode attributes.
- **Ask for Location on Page Load** field and `geolocation_on_load` shortcode attribute — choose No to keep Near Me available without a location prompt when the page opens. Requires Crumb Widget 1.7.0 (loaded from the CDN).

### Fixed
- The **Crumb site module** rendered nothing because it had no dispatcher class and its namespace was registered incorrectly. It now shows the widget in its module position. If you published the module before, it will appear after updating.
- Single-quoted and unquoted shortcode values (`view='map'`, `geolocation=true`) were read as empty. In particular, `geolocation=true` turned geolocation off.
- Shortcode values containing `}` (e.g. `update_url="https://example.org/?id={meeting_id}"`) ended the shortcode early.
- `&amp;` in shortcode values, as saved by Joomla's editors, was escaped twice, which broke queries with more than one parameter.
- The **CSS Template** setting added a class but no styles, so Full Width (Force Viewport) had no effect. **Check your site after updating if you have Force Viewport selected:** it now takes effect, and on pages with a sidebar the widget is shifted or cut off. Choose None or Full Width there.

### Changed
- **PHP 8.3 is now the minimum supported version.** PHP 8.2 security support ends on December 31, 2026. CI now runs PHPUnit on PHP 8.3, 8.4 and 8.5.
- Updated development dependencies: PHPUnit 12.5 and PHP_CodeSniffer 4. Removed PHPCompatibility, which no lint rule used.
- The Docker dev stack now runs Joomla 6 by default. Joomla 4 and 5 are still supported; use the `JOOMLA_TAG` build arg to test against 5.
- Updated GitHub Actions: `actions/checkout` v7 and `actions/upload-artifact` v7.

## 0.9.0 (October 8, 2026)

### Added
- **Finnish** (`fi`) in the Language field on the content plugin and site module, and the `language` shortcode attribute. Requires the Crumb Widget release that ships Finnish (loaded from the CDN).

## 0.8.0 (May 17, 2026)

### Added
- **Geolocation** field on the content plugin and site module — dropdown (Widget Default / On / Off) to enable or disable location-based search (the Near Me button and typed-location search). On the content plugin, can be overridden per shortcode via `geolocation="true"` / `geolocation="false"` (already supported). `widget_config` JSON `geolocation` key still wins over the admin setting.

## 0.7.0 (May 12, 2026)

### Added
- **Raw BMLT query** — new `query` shortcode argument on the content plugin (`{crumb query="…"}`) and matching **Raw BMLT Query** field on the site module. Passes through to the Crumb widget's `data-query`, which routes through `bmlt-query-client`'s `rawQuery()` for filters the structured options can't express (e.g. multi-value `meeting_key_value[]`). When set, it replaces the default load entirely — Service Body and Format IDs are ignored — and forces geolocation off. Per-instance only; no global plugin setting. Joomla's `{…}` shortcode closer doesn't conflict with `[`/`]`, so brackets can be used verbatim in shortcode args. Requires Crumb Widget 1.5.0+.

## 0.6.0 (May 11, 2026)

### Added
- **Language** field on the content plugin and site module — forces the widget UI language for the rendered widget. Leave empty to auto-detect from the visitor's browser. Supported codes: `en`, `es`, `fr`, `de`, `pt`, `it`, `sv`, `da`, `el`, `fa`, `pl`, `ru`, `ja`. Per-shortcode override on the content plugin via `language="…"`. `widget_config` JSON `language` key still wins over both. Unsupported codes are silently dropped.

## 0.5.0 (May 11, 2026)

### Added
- **Columns** field on the content plugin and site module — comma-separated list of columns to show in list view (e.g. `time,name,location,address,service_body`). Omit a name to hide that column. Can be overridden per shortcode on the content plugin via `columns="…"`.

## 0.4.0 (May 10, 2026)

### Added
- **Update Meeting URL** setting on both the content plugin and site module, plus matching `update_url` shortcode override (`{crumb update_url="…"}`). Powers the "Update Meeting Info" link on the meeting detail panel. Supports tokens `{meeting_id}`, `{meeting_name}`, `{server_url}`, and `{return_url}` (URL-encoded on substitution). Works with [bmlt-workflow](https://github.com/bmlt-enabled/bmlt-workflow), arbitrary hosted forms, or `mailto:` URLs. Leave empty to hide the link.

## 0.3.0 (May 6, 2026)

### Added
- **Geolocation Radius** setting on both the content plugin and site module — dedicated field for geolocation search radius. Positive integer = fixed radius in miles (or km per server settings). Negative integer = BMLT auto-radius (e.g. `-50` finds ~50 nearby meetings).
- `geolocation_radius` shortcode attribute on the content plugin to override the radius per article (`{crumb geolocation_radius="-50"}`).

## 0.2.0 (May 5, 2026)

### Added
- **Format IDs** field on the content plugin and site module — single ID or comma-separated list of BMLT format IDs to lock the widget to. Can be overridden per shortcode via `format_ids="17,54"`.

## 0.1.0 (April 29, 2026)

Initial release. Embed the [Crumb](https://crumb.bmlt.app/) BMLT meeting-finder widget in Joomla 4, 5, or 6 sites.

### Added
- **Content plugin** (`plg_content_crumb`) — replaces `{crumb …}` shortcodes in articles. Per-shortcode args (`server`, `service_body`, `view`, `geolocation`) override the plugin's saved params.
- **Site module** (`mod_crumb`) — renders the widget in any Joomla module position.
- **Package** (`pkg_crumb`) — single-zip install bundling both extensions.
- **Settings** on plugin and module: BMLT server URL, service body IDs, default view (list/map), CSS template (full-width / full-width-force), base path for History API pretty URLs, and a JSON `widget_config` for advanced `CrumbWidgetConfig` options (dark mode, geolocation, columns, etc.).
- **Docker Compose dev harness** (Joomla 5 LTS by default; Joomla 6 via `JOOMLA_TAG` build arg) with a `Makefile` covering build / install / lint / test / shell / nuke.
- **PHPUnit unit tests** for the renderer (server-required guard, attribute escaping, view validation, base-path normalization, JSON widget-config emission, override precedence).
- **GitHub Actions CI**: lint, multi-version PHPUnit (8.2 / 8.3 / 8.4), XML manifest validation, package build on PR (artifact uploaded), GitHub release with attached zip on tag push.
