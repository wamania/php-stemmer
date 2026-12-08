<?php
namespace Wamania\Snowball\Tests;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Irish;

class IrishTest extends StemmingTest
{
    protected $class = Irish::class;
    protected $file = 'ga';

    /**
     * @dataProvider specialCasesProvider
     */
    public function testSpecialCases($word, $stem)
    {
        $o = new Irish();

        $this->assertSame($stem, $o->stem($word));
    }

    public function specialCasesProvider()
    {
        return [
            // initial mutations: eclipsis, lenition, prefixed h-/n-/t- and contractions
            ['bhfear', 'fear'],
            ['mbád', 'bád'],
            ['n-athair', 'athair'],
            ["d'fhág", 'fág'],
            ['shráid', 'sráid'],
            // noun suffix in R1, then derivational suffix in R2
            ['siopadóireacht', 'siopadóir'],
            // derivational -acht is only removed in R2
            ['poblacht', 'poblacht'],
            // derivational suffixes replaced regardless of the regions
            ['monarcacht', 'monarc'],
            ['grafaíochta', 'graf'],
            // verb suffix in RV
            ['molaimid', 'mol'],
        ];
    }

    public function testInvalidUtf8IsReturnedUnchanged()
    {
        $o = new Irish();

        foreach (array("ab\xffcd", "\xc3\x28", "ABC\xe2\x82", "caf\xe9s") as $word) {
            $this->assertSame($word, $o->stem($word));
        }
    }
}
