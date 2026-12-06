<?php

namespace Wamania\Snowball\Tests\Regression;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Catalan;

/**
 * Step 1a: quíssim, quíssima, quíssims, quíssimes are replaced with c if in R1
 * and are not shadowed by the shorter íssim... suffixes.
 */
class CatalanQuissimTest extends TestCase
{
    /**
     * @dataProvider provideWords
     */
    public function testStem($word, $stem)
    {
        $this->assertSame($stem, (new Catalan())->stem($word));
    }

    public function provideWords()
    {
        return [
            ['blanquíssim', 'blanc'],
            ['blanquíssima', 'blanc'],
            ['blanquíssimes', 'blanc'],
            ['antiquíssim', 'antic'],
            // quíssim not in R1: falls through to the verb suffixes
            ['riquíssima', 'riquissim'],
            ['poquíssims', 'poquissim'],
            // unchanged
            ['bellíssima', 'bell'],
        ];
    }
}
