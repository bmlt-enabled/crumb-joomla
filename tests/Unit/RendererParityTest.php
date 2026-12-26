<?php

declare(strict_types=1);

namespace Tests\Unit;

use BmltEnabled\Module\Crumb\Site\Helper\CrumbHelper;
use BmltEnabled\Plugin\Content\Crumb\Helper\CrumbRenderer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The module duplicates the plugin's renderer. These cases run against both so
 * the two copies can't drift apart.
 */
final class RendererParityTest extends TestCase
{
    /** @return array<string,array{array<string,string>,string}> */
    public static function settings(): array
    {
        return [
            'view both'            => [['view' => 'both'], 'data-view="both"'],
            'formats shown'        => [['show_formats' => '1'], 'data-show-formats="1"'],
            'formats hidden'       => [['show_formats' => '0'], 'data-show-formats="0"'],
            'inline formats'       => [['inline_formats' => ' M,W '], 'data-inline-formats="M,W"'],
            'header hidden'        => [['hide_header' => '1'], '"hideHeader":true'],
            'header visible'       => [['hide_header' => '0'], '"hideHeader":false'],
            'ask on load'          => [['geolocation_on_load' => '1'], '"geolocationOnLoad":true'],
            'do not ask on load'   => [['geolocation_on_load' => '0'], '"geolocationOnLoad":false'],
            'json beats header'    => [
                ['hide_header' => '1', 'widget_config' => '{"hideHeader":false}'],
                '"hideHeader":false',
            ],
            'json beats on load'   => [
                ['geolocation_on_load' => '0', 'widget_config' => '{"geolocationOnLoad":true}'],
                '"geolocationOnLoad":true',
            ],
            'full width css'       => [['css_template' => 'full_width'], '.crumb-full-width { width: 100%; }'],
            'force viewport css'   => [['css_template' => 'full_width_force'], '-force { width: 100vw !important;'],
            'force viewport class' => [['css_template' => 'full_width_force'], '<div class="crumb-full-width-force">'],
        ];
    }

    /** @param array<string,string> $settings */
    #[DataProvider('settings')]
    public function testPluginAndModuleRenderTheSame(array $settings, string $expected): void
    {
        $settings += ['server' => 'https://x/main_server'];
        $output = CrumbRenderer::render($settings);
        $this->assertStringContainsString($expected, $output);
        $this->assertSame($output, (new CrumbHelper())->render($settings));
    }

    public function testBlankSettingsEmitNothingExtra(): void
    {
        $settings = ['server' => 'https://x/main_server'];
        $blank    = $settings + [
            'show_formats' => '', 'inline_formats' => '', 'hide_header' => '',
            'geolocation_on_load' => '', 'css_template' => '',
        ];
        $this->assertSame(CrumbRenderer::render($settings), CrumbRenderer::render($blank));
        $this->assertSame(CrumbRenderer::render($settings), (new CrumbHelper())->render($blank));
    }
}
