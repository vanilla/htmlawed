<?php
/**
 * @copyright 2009-2026 Vanilla Forums Inc.
 * @license LGPL-3.0
 */

namespace Htmlawed\Tests;

use Htmlawed;
use PHPUnit\Framework\TestCase;

/**
 * Tests for `<style>` elements when they are allowed.
 */
class StyleElementTest extends TestCase {
    private const CSS = <<<'CSS'
/* comment & <notes> <!-- --> */
.x > a + b ~ i, [data-x="a&b"], a[href^='https://'] { color: #f00 !important; }
.quote::before { content: "\201C <&> &amp; 'quoted'"; }
.bg { background: url("img.png?a=1&b=2"); }
@media (min-width: 600px) and (max-width: 900px) { .y:not(.z) { width: calc(100% - 2px); } }
CSS;

    /**
     * Filter with `<style>` allowed and Vanilla-like settings.
     */
    private function filter(string $html): string {
        return Htmlawed::filter($html, [
            'elements' => '*-script',
            'deny_attribute' => 'on*',
            'comment' => 1,
            'cdata' => 0,
            'keep_bad' => 0,
        ]);
    }

    /**
     * Style contents are raw text, so they are kept exactly as written.
     */
    public function testStyleContentIsNotEncoded() {
        $html = '<style>'.self::CSS.'</style><p>a &amp; b > c</p>';
        $this->assertSame('<style>'.self::CSS.'</style><p>a &amp; b &gt; c</p>', $this->filter($html));
    }

    /**
     * Style contents are kept without any comment or CDATA settings.
     */
    public function testStyleContentWithoutCommentHandling() {
        $html = '<style>.x > a {}</style>';
        $this->assertSame($html, Htmlawed::filter($html, ['elements' => '*-script', 'comment' => 0, 'cdata' => 0]));
    }

    /**
     * The obsolete `scoped` attribute is not added.
     */
    public function testScopedIsNotAdded() {
        $this->assertSame('<style>.x {}</style>', $this->filter('<style>.x {}</style>'));
    }

    /**
     * Markup can't escape a style element.
     *
     * @param string $html
     * @dataProvider provideBreakouts
     */
    public function testBreakoutIsFiltered(string $html) {
        $filtered = $this->filter($html);
        $this->assertDoesNotMatchRegularExpression('`<script|<[^>]+\sonerror`i', $filtered);
    }

    /**
     * Attempts to break out of a style element.
     */
    public function provideBreakouts(): array {
        return [
            'close tag' => ['<style>a{}</style><script>alert(1)</script>'],
            'uppercase close tag' => ['<style>a{}</STYLE><img src=x onerror=alert(1)>'],
            'close tag with space' => ['<style>a{}</style ><script>alert(1)</script>'],
            'entity close tag' => ['<style>&lt;/style&gt;&lt;script&gt;alert(1)&lt;/script&gt;</style>'],
            'unclosed' => ['<style>a{}<script>alert(1)</script>'],
            'comment wrapped' => ['<!--<style>--><img src=x onerror=alert(1)><!--</style>-->'],
            'style dropped in span' => ['<span><style><img src=x onerror=alert(1)></style></span>'],
            'style dropped in ul' => ['<ul><style><img src=x onerror=alert(1)></style></ul>'],
            'style dropped in table' => ['<table><style><script>alert(1)</script></style></table>'],
        ];
    }

    /**
     * Content of a style element dropped by balancing is encoded like normal text.
     */
    public function testDroppedStyleContentIsEncoded() {
        $this->assertSame('<span>a &gt; b &amp; c</span>', $this->filter('<span><style>a > b & c</style></span>'));
    }

    /**
     * Content of a style element dropped by the parent setting is encoded like normal text.
     */
    public function testStyleContentEncodedWhenParentDisallowsStyle() {
        $filtered = Htmlawed::filter('<style><img onerror=1></style>', ['elements' => '*-script', 'parent' => 'span']);
        $this->assertSame('&lt;img onerror=1&gt;', $filtered);
    }

    /**
     * Style elements are still removed when they are not allowed.
     */
    public function testStyleStillDenied() {
        $filtered = Htmlawed::filter('<style>.x > a {}</style><p>x</p>');
        $this->assertStringNotContainsString('<style', $filtered);
        $this->assertStringContainsString('&gt;', $filtered);
    }
}
