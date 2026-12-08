<?php
namespace Wamania\Snowball\Tests;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Norwegian;

class NorwegianTest extends StemmingTest
{
    protected $class = Norwegian::class;
    protected $file = 'no';

    /**
     * @dataProvider specialCasesProvider
     */
    public function testSpecialCases($word, $stem)
    {
        $o = new Norwegian();

        $this->assertSame($stem, $o->stem($word));
    }

    public function specialCasesProvider()
    {
        return [
            // -ers is kept after amm ast ind kap kk lt nk omm pp v øst ...
            ['asters', 'asters'],
            ['kapers', 'kapers'],
            ['bunkers', 'bunkers'],
            // ... but removed after giv hav skap
            ['selskapers', 'selskap'],
            // R1 starts after an apostrophe, a trailing apostrophe is removed
            ["cd'en", 'cd'],
            ["11'er", '11'],
            ["abc'", 'abc'],
            // ê ò ó ô are vowels
            ['kjêlen', 'kjêl'],
            ['hóvane', 'hóv'],
            ['knòdene', 'knòd'],
        ];
    }

    public function testInvalidUtf8IsReturnedUnchanged()
    {
        $o = new Norwegian();

        foreach (array("ab\xffcd", "\xc3\x28", "ABC\xe2\x82", "caf\xe9s") as $word) {
            $this->assertSame($word, $o->stem($word));
        }
    }
}
