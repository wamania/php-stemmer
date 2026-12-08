<?php
namespace Wamania\Snowball\Tests;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Dutch;

class DutchTest extends StemmingTest
{
    protected $class = Dutch::class;
    protected $file = 'nl';

    /**
     * @dataProvider specialCasesProvider
     */
    public function testSpecialCases($word, $stem)
    {
        $o = new Dutch();

        $this->assertSame($stem, $o->stem($word));
    }

    public function specialCasesProvider()
    {
        return [
            // apostrophe 's and diminutive -tje
            ["auto's", 'auto'],
            ['mannetje', 'man'],
            // -en is removed and the vowel lengthened
            ['lopen', 'loop'],
            ['lieven', 'lief'],
            // ge- prefix and infix
            ['gelopen', 'loop'],
            ['opgelost', 'oplos'],
            // exceptions: schilderij, geïnd/innen, geënt, gevallen, geeft
            ['schilderij', 'schilder'],
            ['geïnd', 'inn'],
            ['geënt', 'ent'],
            ['gevallen', 'geval'],
            ['geeft', 'geef'],
        ];
    }

    public function testInvalidUtf8IsReturnedUnchanged()
    {
        $o = new Dutch();

        foreach (array("ab\xffcd", "\xc3\x28", "ABC\xe2\x82", "caf\xe9s") as $word) {
            $this->assertSame($word, $o->stem($word));
        }
    }
}
