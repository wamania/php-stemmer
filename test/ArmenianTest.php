<?php
namespace Wamania\Snowball\Tests;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Armenian;

class ArmenianTest extends StemmingTest
{
    protected $class = Armenian::class;
    protected $file = 'hy';

    /**
     * @dataProvider specialCasesProvider
     */
    public function testSpecialCases($word, $stem)
    {
        $o = new Armenian();

        $this->assertSame($stem, $o->stem($word));
    }

    public function specialCasesProvider()
    {
        return [
            // no vowel: no region, unchanged
            ['բզզ', 'բզզ'],
            // suffixes are only removed after the first vowel
            ['գրքերը', 'գրքերը'],
            // ending in RV but not in R2: kept
            ['թաթը', 'թաթը'],
            // longest ending ներ is not in R2, the shorter եր is not tried
            ['բանաներ', 'բանաներ'],
            // ending
            ['ուսանողության', 'ուսանող'],
            // noun
            ['գիրք', 'գիր'],
            // verb
            ['աշխատել', 'աշխ'],
            // ending, then verb
            ['միացրեցին', 'մի'],
            // uppercase input is lowercased
            ['ՕՃԱՌՆԵՐ', 'օճառ'],
        ];
    }

    public function testInvalidUtf8IsReturnedUnchanged()
    {
        $o = new Armenian();

        foreach (array("ab\xffcd", "\xc3\x28", "ABC\xe2\x82", "caf\xe9s") as $word) {
            $this->assertSame($word, $o->stem($word));
        }
    }
}
