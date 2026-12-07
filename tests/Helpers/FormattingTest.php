<?php

namespace Traq\Tests\Helpers;

use PHPUnit\Framework\TestCase;

/**
 * format_text() also runs ticket_links()/wiki_links(), which look up the
 * current project via the DB and the app singleton — not reachable from a
 * unit test. These only cover text with no `#id` or `[[page]]` patterns in
 * it, so that callback is never invoked.
 */
class FormattingTest extends TestCase
{
    public function testHtmlIsEscapedByDefault(): void
    {
        $this->assertSame(
            '&lt;script&gt;alert(1)&lt;/script&gt;',
            format_text('<script>alert(1)</script>')
        );
    }

    public function testHtmlIsLeftAloneWhenStripHtmlIsFalse(): void
    {
        $this->assertSame(
            '<b>bold</b>',
            format_text('<b>bold</b>', false)
        );
    }

    public function testPlainTextIsUnchanged(): void
    {
        $this->assertSame('just some plain text', format_text('just some plain text'));
    }
}
