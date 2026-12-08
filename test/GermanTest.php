<?php
namespace Wamania\Snowball\Tests;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\German;

class GermanTest extends StemmingTest
{
    protected $class = German::class;
    protected $file = 'de';

    /**
     * @dataProvider specialCasesProvider
     */
    public function testSpecialCases($word, $stem)
    {
        $o = new German();

        $this->assertSame($stem, $o->stem($word));
    }

    public function specialCasesProvider()
    {
        return [
            // ae, oe, ue are treated as ä, ö, ü, but not the ue of qu
            ['schoen', 'schon'],
            ['quelle', 'quell'],
            // female forms -erin and -erinnen
            ['lehrerinnen', 'lehr'],
            // -ln and -lns become -l
            ['wanderlns', 'wanderl'],
            // -em is not removed from -system
            ['system', 'system'],
            // -et is removed after a valid et-ending, but not after plan
            ['geredet', 'gered'],
            ['planet', 'planet'],
            // apostrophe endings
            ['einstein\'sche', 'einstein'],
            ['andrea\'s', 'andrea'],
        ];
    }

    public function testInvalidUtf8IsReturnedUnchanged()
    {
        $o = new German();

        foreach (array("ab\xffcd", "\xc3\x28", "ABC\xe2\x82", "caf\xe9s") as $word) {
            $this->assertSame($word, $o->stem($word));
        }
    }
}
