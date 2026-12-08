<?php
namespace Wamania\Snowball\Tests;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Esperanto;

class EsperantoTest extends StemmingTest
{
    protected $class = Esperanto::class;
    protected $file = 'eo';

    /**
     * @dataProvider specialCasesProvider
     */
    public function testSpecialCases($word, $stem)
    {
        $o = new Esperanto();

        $this->assertSame($stem, $o->stem($word));
    }

    public function specialCasesProvider()
    {
        return [
            // x-system spelling is converted to the accented letters
            ['cxirkauxe', 'ĉirkaŭ'],
            ['Sxipojn', 'ŝip'],
            // foreign words (accented vowels, q, w, x, y) are only canonicalised
            ['café', 'cafe'],
            ['yorkshire', 'yorkshire'],
            // elided articles and endings
            ["l'", 'la'],
            ["dom'", 'dom'],
            ["hodi'", 'hodiaŭ'],
            ["'stas", 'est'],
            // pronouns and correlatives only lose -n / -j
            ['min', 'mi'],
            ['kiujn', 'kiu'],
            // uninflected words and merged numerals are kept
            ['tamen', 'tamen'],
            ['dekunu', 'dekunu'],
            // short words are kept, -n after a digit is removed
            ['kun', 'kun'],
            ['3-an', '3'],
        ];
    }

    public function testInvalidUtf8IsReturnedUnchanged()
    {
        $o = new Esperanto();

        foreach (array("ab\xffcd", "\xc3\x28", "ABC\xe2\x82", "caf\xe9s") as $word) {
            $this->assertSame($word, $o->stem($word));
        }
    }
}
