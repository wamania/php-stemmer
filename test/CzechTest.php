<?php
namespace Wamania\Snowball\Tests;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Czech;

class CzechTest extends StemmingTest
{
    protected $class = Czech::class;
    protected $file = 'cs';

    /**
     * @dataProvider specialCasesProvider
     */
    public function testSpecialCases($word, $stem)
    {
        $o = new Czech();

        $this->assertSame($stem, $o->stem($word));
    }

    public function specialCasesProvider()
    {
        return [
            // fewer than 3 letters: unchanged
            ['ty', 'ty'],
            // syllabic consonant (r) counts as a vowel for R1
            ['krku', 'krk'],
            // input is lowercased
            ['Praha', 'prah'],
            // -e removed, then palatalise_e: -c becomes -k
            ['chlapce', 'chlapk'],
            // -ec becomes -c (and is palatalised), conflating with chlapce
            ['chlapec', 'chlapk'],
            // -i removed, then palatalise_i: -c becomes -k
            ['chlapci', 'chlapk'],
            // possessive -in removed, then palatalise_i: -št becomes -sk
            ['češtině', 'česk'],
            // -eb becomes -b, but not after tř
            ['skladeb', 'skladb'],
            ['potřeb', 'potřeb'],
            // -ť becomes -t
            ['oběťmi', 'obět'],
            // t-stem neuter nouns
            ['prasete', 'pras'],
            ['atlete', 'atlet'],
            // -něk becomes -ňk
            ['daněk', 'daňk'],
            // -eň becomes -n
            ['plzeň', 'plzn'],
            // possessive suffix in R1
            ['otcův', 'otc'],
        ];
    }

    public function testInvalidUtf8IsReturnedUnchanged()
    {
        $o = new Czech();

        foreach (array("ab\xffcd", "\xc3\x28", "ABC\xe2\x82", "caf\xe9s") as $word) {
            $this->assertSame($word, $o->stem($word));
        }
    }
}
