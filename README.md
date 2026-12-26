<p align="center">
  <img src="crumb-logo.svg" alt="Crumb Widget logo" width="128" height="128">
</p>

# Crumb for Joomla

Joomla extension package that embeds the [Crumb](https://crumb.bmlt.app/) BMLT meeting-finder widget in your site. Bundles a content plugin (for the `{crumb …}` shortcode in articles) and a site module (for module positions). Supports **Joomla 4, 5, and 6**.

Sister projects:
- [crumb](https://github.com/bmlt-enabled/crumb) — WordPress plugin
- [crumb-drupal](https://github.com/bmlt-enabled/crumb-drupal) — Drupal module
- [crumb-widget](https://github.com/bmlt-enabled/crumb-widget) — the underlying JS widget

## Requirements

- Joomla 4.0+, 5.x, or 6.x
- PHP 8.3+

## Install

1. Download `pkg_crumb.zip` from the [Releases page](https://github.com/bmlt-enabled/crumb-joomla/releases).
2. In Joomla admin: **System → Install → Extensions → Upload Package File**, drop the zip.
3. Enable the **Content - Crumb** plugin under **System → Plugins** (it ships disabled by default, like all Joomla content plugins).
4. Optionally publish the **Crumb** module to a position under **Content → Site Modules**.

## Usage

### In articles (content plugin)

After enabling **Content - Crumb**, drop a shortcode anywhere in an article:

```
{crumb}
```

By default, the plugin reads its settings (server URL, service body IDs, etc.) from the plugin's params. Override per-shortcode:

```
{crumb server="https://bmlt.example.org/main_server" service_body="42" view="map"}
```

Recognized shortcode args: `server`, `service_body`, `format_ids`, `view` (`list`/`map`/`both`), `language` (e.g. `es`), `geolocation` (`true`/`false`), `geolocation_on_load` (`true`/`false`), `geolocation_radius`, `update_url`, `columns`, `show_formats` (`true`/`false`), `inline_formats` (e.g. `M,W`), `query`.

Quote any value that contains spaces or `}`, such as an `update_url` with `{meeting_id}`.

### In a module position (module)

Publish the **Crumb** module to any module position (sidebar, footer, etc.). Configure server URL and other options on the module's edit screen.

A newly installed module is assigned to **No pages**, so also choose where it appears on the **Menu Assignment** tab. Wide positions such as `main-top` or `main-bottom` work best; the widget's filters don't fit in a narrow sidebar.

### One widget per page

Only one Crumb widget works on a page. If an article with `{crumb}` and the module appear together, or an article has two shortcodes, only the first one loads and the others stay empty. Use **Menu Assignment** to keep the module off pages that already have a `{crumb}` article.

## Settings

Both the plugin and the module expose the same fields:

| Field                           | Description                                                                                                                                                           |
|---------------------------------|-----------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| **BMLT Server URL**             | Required. Full URL to your BMLT server (e.g. `https://your-server/main_server`).                                                                                      |
| **Service Body IDs**            | Optional. Single ID or comma-separated list. Empty = all meetings. Child service bodies are always included.                                                          |
| **Default View**                | `list`, `map`, or `both` (map above list). Overridable per shortcode and via `?view=` query param.                                                                                              |
| **Language**                    | Optional. Forces the widget UI language (`en`, `es`, `fr`, `de`, `pt`, `it`, `sv`, `da`, `el`, `fa`, `pl`, `ru`, `ja`, `fi`). Empty = auto-detect from browser. Overridable per shortcode on the content plugin. |
| **Header**                      | Show or hide the widget's header bar (title, counts, search/filter controls). |
| **CSS Template**                | `Full Width` or `Full Width (Force Viewport)` for breaking out of narrow content areas. Use Force Viewport only on pages without a sidebar; otherwise the widget is shifted or cut off.                                                                               |
| **Geolocation**                 | Turn location-based search on or off. Overridable per shortcode. |
| **Ask for Location on Page Load** | `No` keeps **Near Me** available without a location prompt when the page opens. Overridable per shortcode. |
| **Geolocation Radius**          | Positive = fixed radius; negative = auto-radius (e.g. `-50` finds ~50 nearby meetings). Overridable per shortcode. |
| **Base Path for Pretty URLs**   | e.g. `meetings` → `/meetings/monday-night-meeting-42` (History API routing). Empty = hash-based routing.                                                              |
| **Update Meeting URL**          | Optional. URL template for the "Update Meeting Info" link on the meeting detail panel. Tokens: `{meeting_id}`, `{meeting_name}`, `{server_url}`, `{return_url}`. Works with bmlt-workflow, hosted forms, or `mailto:` URLs. |
| **Columns**                     | Optional. Comma-separated list of columns to show in list view (e.g. `time,name,location,address,service_body`). Also available: `distance`, `formats`. Omit a name to hide that column. Empty = widget default. |
| **Show Formats**                | Show format codes (e.g. `C, O, BT`) beneath each meeting name. Overridable per shortcode. |
| **Inline Formats**              | Comma-separated format keys (e.g. `M,W`) highlighted next to each meeting name. Overridable per shortcode. |
| **Widget Configuration (JSON)** | Advanced. JSON for `CrumbWidgetConfig`. See the [widget docs](https://crumb.bmlt.app/) for the full schema (`darkMode`, `geolocation`, `nowOffset`, `columns`, etc.). |

## Local development

```bash
make dev          # starts Joomla + MariaDB on http://localhost:8080
make install      # builds pkg_crumb.zip and installs it into the running container
make logs         # tail Joomla logs
make shell        # bash inside the container
make down         # stop the stack
make nuke         # stop and wipe volumes (fresh DB next start)
```

Joomla admin defaults: `admin` / `adminadminadmin`.

The dev stack runs Joomla 6 by default. To target Joomla 5 instead:

```bash
docker compose build --build-arg JOOMLA_TAG=5-php8.3-apache
docker compose up
```

Existing dev volumes keep the Joomla version they were created with. To switch versions, run `make nuke` first; this **deletes the dev site and its database**.

### Build the installable zip

```bash
make build       # → build/pkg_crumb.zip
```

### Lint and tests

```bash
make lint        # phpcs (PSR-12)
make fmt         # phpcbf auto-fix
make test        # phpunit
```

## CI / Release

- PRs run lint + PHPUnit on PHP 8.3/8.4/8.5 + a package build (artifact uploaded).
- Pushing a tag (`v0.1.0`, etc.) builds the package and creates a GitHub release with the zip attached.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
