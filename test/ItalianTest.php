<?php
namespace Wamania\Snowball\Tests;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Italian;

class ItalianTest extends StemmingTest
{
    protected $class = Italian::class;
    protected $file = 'it';

    /**
     * @dataProvider specialCasesProvider
     */
    public function testSpecialCases($word, $stem)
    {
        $o = new Italian();

        $this->assertSame($stem, $o->stem($word));
    }

    public function specialCasesProvider()
    {
        return [
            // elisions at the start of the word are removed
            ["l'anno", 'anno'],
            ["dell'anno", 'anno'],
            ["gl'inglesi", 'ingles'],
            ["v'adoro", 'ador'],
            // but not if the elision is the whole word
            ["l'", "l'"],
            // divano does not collide with diva
            ['divano', 'divan'],
            ['diva', 'div'],
            // u and i between vowels are marked in one pass from left to right
            ['cuoiaio', 'cuoiai'],
            ['abbaiaia', 'abbaiai'],
        ];
    }

    public function testInvalidUtf8IsReturnedUnchanged()
    {
        $o = new Italian();

        foreach (array("ab\xffcd", "\xc3\x28", "ABC\xe2\x82", "caf\xe9s") as $word) {
            $this->assertSame($word, $o->stem($word));
        }
    }
}
