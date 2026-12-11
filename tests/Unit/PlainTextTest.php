<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class PlainTextTest extends TestCase
{
    public function test_paragraphs_do_not_run_together_in_summaries(): void
    {
        $this->assertSame('Bir & iki. Üç satır', plain_text("<p>Bir &amp; iki.</p><p>Üç<br>satır</p>"));
        $this->assertSame('', plain_text(null));
    }
}
