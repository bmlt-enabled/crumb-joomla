<?php

/**
 * @package         Crumb
 * @copyright   (C) 2026 bmlt-enabled. All rights reserved.
 * @license         GNU General Public License version 2 or later
 */

namespace BmltEnabled\Module\Crumb\Site\Helper;

\defined('_JEXEC') or die;

use Joomla\Registry\Registry;

/**
 * Resolves module params into the settings array consumed by CrumbRenderer.
 *
 * Kept tiny on purpose — the actual HTML construction lives in the renderer
 * so the plugin and module render identically.
 */
class CrumbHelper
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
     * @return array<string,string>
     */
    public function getSettings(Registry $params): array
    {
        return [
            'server'              => trim((string) $params->get('server', '')),
            'service_body'        => (string) $params->get('service_body', ''),
            'format_ids'          => (string) $params->get('format_ids', ''),
            'view'                => (string) $params->get('view', ''),
            'language'            => (string) $params->get('language', ''),
            'css_template'        => (string) $params->get('css_template', ''),
            'base_path'           => (string) $params->get('base_path', ''),
            'geolocation'         => (string) $params->get('geolocation', ''),
            'geolocation_radius'  => (string) $params->get('geolocation_radius', ''),
            'update_url'          => (string) $params->get('update_url', ''),
            'columns'             => (string) $params->get('columns', ''),
            'show_formats'        => (string) $params->get('show_formats', ''),
            'inline_formats'      => (string) $params->get('inline_formats', ''),
            'hide_header'         => (string) $params->get('hide_header', ''),
            'geolocation_on_load' => (string) $params->get('geolocation_on_load', ''),
            'query'               => (string) $params->get('query', ''),
            'widget_config'       => (string) $params->get('widget_config', ''),
        ];
    }

    /**
     * Build the widget HTML. Duplicates the plugin's renderer to keep both
     * extensions independently installable; ~30 lines is cheaper than a
     * shared library dependency.
     *
     * @param array<string,string> $settings
     */
    public function render(array $settings): string
    {
        $server = $settings['server'] ?? '';
        if ($server === '') {
            return '<p style="color:red"><strong>Crumb:</strong> a <code>server</code> URL is required.</p>';
        }

        $serviceBody   = $settings['service_body'] ?? '';
        $formatIds     = $settings['format_ids'] ?? '';
        $viewRaw       = $settings['view'] ?? '';
        $view          = \in_array($viewRaw, self::ALLOWED_VIEWS, true) ? $viewRaw : '';
        $basePath      = trim((string) ($settings['base_path'] ?? ''), '/');
        $template      = (string) ($settings['css_template'] ?? '');
        $updateUrl     = trim((string) ($settings['update_url'] ?? ''));
        $columns       = trim((string) ($settings['columns'] ?? ''));
        $showFormats   = trim((string) ($settings['show_formats'] ?? ''));
        $inlineFormats = trim((string) ($settings['inline_formats'] ?? ''));
        $query         = trim((string) ($settings['query'] ?? ''));
        $widgetConf    = trim((string) ($settings['widget_config'] ?? ''));

        $attrs = [
            'id'          => 'crumb-widget',
            'data-server' => $server,
        ];
        if ($serviceBody !== '') {
            $attrs['data-service-body'] = trim((string) $serviceBody);
        }
        if ($formatIds !== '') {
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

        $attrString = '';
        foreach ($attrs as $k => $v) {
            $attrString .= ' ' . $k . '="' . htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8') . '"';
        }

        $widget = '<div' . $attrString . '></div>';

        // Build CrumbWidgetConfig array from widget_config JSON plus settings.
        $configArray = [];
        if ($widgetConf !== '') {
            $decoded = json_decode($widgetConf, true);
            if (\is_array($decoded)) {
                $configArray = $decoded;
            }
        }

        // Merge geolocation admin setting if not already set in widget_config JSON.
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

        // Language: saved module param fills in if widget_config JSON didn't set one.
        // Unsupported codes are silently dropped (widget auto-detects from navigator.language).
        if (!isset($configArray['language'])) {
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
