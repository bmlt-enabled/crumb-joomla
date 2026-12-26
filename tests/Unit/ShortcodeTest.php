<?php

declare(strict_types=1);

namespace Tests\Unit;

use BmltEnabled\Plugin\Content\Crumb\Extension\Crumb;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ShortcodeTest extends TestCase
{
    /** @param array<string,string> $params */
    private function process(string $text, array $params = []): string
    {
        $plugin         = new Crumb();
        $plugin->params = new class ($params + ['server' => 'https://x/main_server']) {
            /** @param array<string,string> $values */
            public function __construct(private array $values)
            {
            }

            public function get(string $key, mixed $default = null): mixed
            {
                return $this->values[$key] ?? $default;
            }
        };
        $article = (object) ['text' => $text];
        $plugin->onContentPrepare('com_content.article', $article);
        return $article->text;
    }

    /** @return array<string,array{string,string}> */
    public static function shortcodes(): array
    {
        return [
            'double quotes'    => ['{crumb view="map"}', 'data-view="map"'],
            'single quotes'    => ["{crumb view='map'}", 'data-view="map"'],
            'unquoted'         => ['{crumb view=map}', 'data-view="map"'],
            'unquoted boolean' => ['{crumb geolocation=true}', 'data-geolocation="true"'],
            'map and list'     => ['{crumb view="both"}', 'data-view="both"'],
            'show formats'     => ['{crumb show_formats="true"}', 'data-show-formats="1"'],
            'inline formats'   => ['{crumb inline_formats="M,W"}', 'data-inline-formats="M,W"'],
            'location on load' => ['{crumb geolocation_on_load="false"}', 'data-geolocation-on-load="false"'],
            'encoded &'        => ['{crumb query="a=1&amp;b=2"}', 'data-query="a=1&amp;b=2"'],
            'raw &'            => ['{crumb query="a=1&b=2"}', 'data-query="a=1&amp;b=2"'],
            'token'            => [
                '{crumb update_url="https://x/?i={meeting_id}"}',
                'data-update-url="https://x/?i={meeting_id}"',
            ],
        ];
    }

    #[DataProvider('shortcodes')]
    public function testShortcodeIsRenderedAndFullyConsumed(string $shortcode, string $expected): void
    {
        $output = $this->process("<p>before</p>{$shortcode}<p>after</p>");
        $this->assertStringContainsString($expected, $output);
        $this->assertStringStartsWith('<p>before</p><div', $output);
        $this->assertStringEndsWith('</script><p>after</p>', $output);
    }

    public function testExplicitEmptyValueClearsSavedSetting(): void
    {
        $output = $this->process('{crumb service_body=""}', ['service_body' => '42']);
        $this->assertStringNotContainsString('data-service-body', $output);
    }

    public function testUnbalancedQuoteStillRenders(): void
    {
        $output = $this->process('{crumb view="map} text');
        $this->assertStringContainsString('id="crumb-widget"', $output);
        $this->assertStringEndsWith('</script> text', $output);
    }

    public function testMultipleShortcodesAreMatchedSeparately(): void
    {
        $output = $this->process('{crumb view="map"} mid {crumb view="list"}');
        $this->assertSame(2, substr_count($output, 'id="crumb-widget"'));
        $this->assertStringContainsString(' mid ', $output);
    }

    public function testOtherTagsAreLeftAlone(): void
    {
        $this->assertSame('{crumbs} {crumbly a="b"}', $this->process('{crumbs} {crumbly a="b"}'));
    }

    public function testDecodedMarkupIsEscapedInOutput(): void
    {
        $output = $this->process("{crumb query='&quot;&gt;&lt;script&gt;'}");
        $this->assertStringContainsString('data-query="&quot;&gt;&lt;script&gt;"', $output);
    }

    public function testNewPluginParamsReachTheWidget(): void
    {
        $output = $this->process('{crumb}', [
            'show_formats'        => '1',
            'inline_formats'      => 'M,W',
            'hide_header'         => '1',
            'geolocation_on_load' => '0',
        ]);
        $this->assertStringContainsString('data-show-formats="1"', $output);
        $this->assertStringContainsString('data-inline-formats="M,W"', $output);
        $this->assertStringContainsString('"hideHeader":true', $output);
        $this->assertStringContainsString('"geolocationOnLoad":false', $output);
    }
}
