<?php

/**
 * @package         Crumb
 * @copyright   (C) 2026 bmlt-enabled. All rights reserved.
 * @license         GNU General Public License version 2 or later
 */

namespace BmltEnabled\Plugin\Content\Crumb\Helper;

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\WebAsset\WebAssetManager;

/**
 * Builds the widget HTML for the Crumb content plugin and module.
 *
 * Rendering is intentionally string-based (no Joomla render arrays) so the
 * same helper can be reused by both the content plugin and the module without
 * coupling either to a specific document context.
 */
final class CrumbRenderer
{
    public const ALLOWED_VIEWS = ['list', 'map', 'both'];

    /** Languages the widget supports (mirrors src/stores/localization.ts). */
    public const SUPPORTED_LANGUAGES = [
        'en', 'es', 'fr', 'de', 'pt', 'it', 'sv', 'da', 'el', 'fa', 'pl', 'ru', 'ja', 'fi',
    ];

    /** Styles for the CSS Template setting, keyed by its saved value. */
    private const TEMPLATE_CSS = [
        'full_width'       => '.crumb-full-width { width: 100%; }',
        'full_width_force' => '.crumb-full-width-force { width: 100vw !important; position: relative !important; '
            . 'left: 50% !important; margin-left: -50vw !important; box-sizing: border-box !important; '
            . 'max-width: none !important; }',
    ];

    /**
     * Build the widget markup. Returns an empty string when no server is
     * configured, plus a visible error notice for editors.
     *
     * @param array<string,mixed> $settings  Resolved settings from plugin/module params.
     * @param array<string,mixed> $overrides Per-instance overrides (shortcode args).
     */
    public static function render(array $settings, array $overrides = []): string
    {
        $server = trim((string) ($overrides['server'] ?? $settings['server'] ?? ''));
        if ($server === '') {
            return '<p style="color:red"><strong>Crumb:</strong> a <code>server</code> URL is required.</p>';
        }

        $serviceBody   = $overrides['service_body'] ?? $settings['service_body'] ?? '';
        $formatIds     = $overrides['format_ids'] ?? $settings['format_ids'] ?? '';
        $viewRaw       = $overrides['view'] ?? $settings['view'] ?? '';
        $view          = \in_array($viewRaw, self::ALLOWED_VIEWS, true) ? $viewRaw : '';
        $basePath      = trim((string) ($settings['base_path'] ?? ''), '/');
        $template      = (string) ($settings['css_template'] ?? '');
        $updateUrl     = trim((string) ($overrides['update_url'] ?? $settings['update_url'] ?? ''));
        $columns       = trim((string) ($overrides['columns'] ?? $settings['columns'] ?? ''));
        $showFormats   = trim((string) ($overrides['show_formats'] ?? $settings['show_formats'] ?? ''));
        $inlineFormats = trim((string) ($overrides['inline_formats'] ?? $settings['inline_formats'] ?? ''));
        // Raw BMLT query — per-instance only (shortcode arg or module param). When set, the widget
        // routes through rawQuery(), disables geolocation, and ignores service_body/format_ids.
        $query         = trim((string) ($overrides['query'] ?? $settings['query'] ?? ''));
        $widgetConf    = trim((string) ($settings['widget_config'] ?? ''));

        $attrs = [
            'id'          => 'crumb-widget',
            'data-server' => $server,
        ];
        if ($serviceBody !== null && $serviceBody !== '') {
            $attrs['data-service-body'] = trim((string) $serviceBody);
        }
        if ($formatIds !== null && $formatIds !== '') {
            $attrs['data-format-ids'] = trim((string) $formatIds);
        }
        if ($view !== '') {
            $attrs['data-view'] = $view;
        }
        if ($basePath !== '') {
            $attrs['data-path'] = '/' . $basePath;
        }
        if ($updateUrl !== '') {
            $attrs['data-update-url'] = $updateUrl;
        }
        if ($columns !== '') {
            $attrs['data-columns'] = $columns;
        }
        // Blank means "not set": the widget default (or widget_config JSON) applies.
        if ($showFormats !== '') {
            $attrs['data-show-formats'] = filter_var($showFormats, FILTER_VALIDATE_BOOLEAN) ? '1' : '0';
        }
        if ($inlineFormats !== '') {
            $attrs['data-inline-formats'] = $inlineFormats;
        }
        if ($query !== '') {
            $attrs['data-query'] = $query;
        }
        if (isset($overrides['geolocation']) && $overrides['geolocation'] !== null) {
            $geo = filter_var($overrides['geolocation'], FILTER_VALIDATE_BOOLEAN);
            $attrs['data-geolocation'] = $geo ? 'true' : 'false';
        }

        // A blank override keeps the saved setting.
        $onLoadOverride = trim((string) ($overrides['geolocation_on_load'] ?? ''));
        if ($onLoadOverride !== '') {
            $onLoad = filter_var($onLoadOverride, FILTER_VALIDATE_BOOLEAN);
            $attrs['data-geolocation-on-load'] = $onLoad ? 'true' : 'false';
        }

        $attrString = '';
        foreach ($attrs as $k => $v) {
            $attrString .= ' ' . $k . '="' . htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8') . '"';
        }

        $widget = '<div' . $attrString . '></div>';

        // Build CrumbWidgetConfig array from widget_config JSON plus settings/overrides.
        $configArray = [];
        if ($widgetConf !== '') {
            $decoded = json_decode($widgetConf, true);
            if (\is_array($decoded)) {
                $configArray = $decoded;
            }
        }

        // Merge geolocation admin setting if not already set in widget_config JSON.
        // Per-shortcode geolocation arg is handled above via data-geolocation, which the
        // widget reads after CrumbWidgetConfig — so that override still wins.
        $geoSetting = (string) ($settings['geolocation'] ?? '');
        if ($geoSetting !== '' && !isset($configArray['geolocation'])) {
            $configArray['geolocation'] = ($geoSetting === '1');
        }

        // Merge geolocation_on_load and hide_header if not already set in widget_config JSON.
        $onLoadSetting = (string) ($settings['geolocation_on_load'] ?? '');
        if ($onLoadSetting !== '' && !isset($configArray['geolocationOnLoad'])) {
            $configArray['geolocationOnLoad'] = ($onLoadSetting === '1');
        }
        $hideHeaderSetting = (string) ($settings['hide_header'] ?? '');
        if ($hideHeaderSetting !== '' && !isset($configArray['hideHeader'])) {
            $configArray['hideHeader'] = ($hideHeaderSetting === '1');
        }

        // Merge geolocation_radius admin setting if not already set in widget_config JSON.
        $geoRadiusSetting = (string) ($settings['geolocation_radius'] ?? '');
        if ($geoRadiusSetting !== '' && !isset($configArray['geolocationRadius'])) {
            $radius = (int) $geoRadiusSetting;
            if ($radius !== 0) {
                $configArray['geolocationRadius'] = $radius;
            }
        }

        // Per-shortcode override takes precedence.
        $geoRadiusOverride = isset($overrides['geolocation_radius']) ? (string) $overrides['geolocation_radius'] : null;
        if ($geoRadiusOverride !== null && $geoRadiusOverride !== '') {
            $radius = (int) $geoRadiusOverride;
            if ($radius !== 0) {
                $configArray['geolocationRadius'] = $radius;
            }
        }

        // Language: per-shortcode override wins; else the saved plugin/module param
        // fills in unless widget_config JSON already set one. Unsupported codes
        // are silently dropped (widget then auto-detects from navigator.language).
        $langOverride = isset($overrides['language']) ? strtolower(trim((string) $overrides['language'])) : '';
        if ($langOverride !== '' && \in_array($langOverride, self::SUPPORTED_LANGUAGES, true)) {
            $configArray['language'] = $langOverride;
        } elseif (!isset($configArray['language'])) {
            $langSetting = strtolower(trim((string) ($settings['language'] ?? '')));
            if ($langSetting !== '' && \in_array($langSetting, self::SUPPORTED_LANGUAGES, true)) {
                $configArray['language'] = $langSetting;
            }
        }

        $configScript = '';
        if (!empty($configArray)) {
            $configScript = '<script>window.CrumbWidgetConfig = '
                . json_encode($configArray, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP)
                . ';</script>';
        }

        // Loader script (CDN). Pinned to a major-minor channel so cache stays warm
        // across patches; switch to a fully-pinned URL to lock the version.
        $loader = '<script src="https://cdn.aws.bmlt.app/crumb-widget.js" defer></script>';

        $output = $configScript . $widget . $loader;

        if (isset(self::TEMPLATE_CSS[$template])) {
            $class = 'crumb-' . str_replace('_', '-', $template);
            return '<style>' . self::TEMPLATE_CSS[$template] . '</style>'
                . '<div class="' . $class . '">' . $output . '</div>';
        }

        return $output;
    }
}
