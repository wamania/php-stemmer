<?php
namespace Wamania\Snowball\Tests;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Romanian;

class RomanianTest extends StemmingTest
{
    protected $class = Romanian::class;
    protected $file = 'ro';

    /**
     * @dataProvider icatorProvider
     */
    public function testIcatorSuffix($word, $stem)
    {
        $o = new Romanian();

        $this->assertEquals($stem, $o->stem($word));
    }

    public function icatorProvider()
    {
        return [
            ['duplicator', 'duplic'],
            ['indicator', 'indic'],
            ['indicatorul', 'indic'],
        ];
    }

    /**
     * @dataProvider specialCasesProvider
     */
    public function testSpecialCases($word, $stem)
    {
        $o = new Romanian();

        $this->assertSame($stem, $o->stem($word));
    }

    public function specialCasesProvider()
    {
        return [
            // suffixes with comma-below ș and ț
            ['învârtește', 'învârt'],
            ['școliți', 'școl'],
            ['țărăniștilor', 'țărănist'],
            // old cedilla forms ş and ţ are normalized to ș and ț
            ['naţiunea', 'națiun'],
            ['ştiinţific', 'științif'],
            ['naţionalişti', 'naționalist'],
            // i and u between vowels: one left-to-right pass, the leftmost candidate wins
            ['iauaua', 'iauau'],
            ['odaiui', 'odai'],
            ['uşaieiea', 'ușaiei'],
        ];
    }

    public function testInvalidUtf8IsReturnedUnchanged()
    {
        $o = new Romanian();

        foreach (array("ab\xffcd", "\xc3\x28", "ABC\xe2\x82", "caf\xe9s") as $word) {
            $this->assertSame($word, $o->stem($word));
        }
    }
}
