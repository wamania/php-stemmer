<?php
namespace Wamania\Snowball\Tests;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\English;

class EnglishTest extends StemmingTest
{
    protected $class = English::class;
    protected $file = 'en';

    /**
     * @dataProvider specialCasesProvider
     */
    public function testSpecialCases($word, $stem)
    {
        $o = new English();

        $this->assertSame($stem, $o->stem($word));
    }

    public function specialCasesProvider()
    {
        return [
            // initial y is marked as Y after removing a leading apostrophe
            ["'yes", 'yes'],
            // new R1 prefixes: past, univers, later, emerg, organ, inter
            ['pasted', 'paste'],
            ['universal', 'universal'],
            ['emergency', 'emergenc'],
            ['organization', 'organiz'],
            ['international', 'internat'],
            // -ogist
            ['biologist', 'biolog'],
            // non-vowel + ying becomes ie, evening is left alone
            ['vying', 'vie'],
            ['evening', 'evening'],
            // a, e or o followed by a double is not undoubled
            ['adding', 'add'],
            // -ly forms of proceed, exceed and succeed
            ['proceedly', 'proceed'],
        ];
    }

    public function testInvalidUtf8IsReturnedUnchanged()
    {
        $o = new English();

        foreach (array("ab\xffcd", "\xc3\x28", "ABC\xe2\x82", "caf\xe9s") as $word) {
            $this->assertSame($word, $o->stem($word));
        }
    }
}
