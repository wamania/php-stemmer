<?php
namespace Wamania\Snowball\Tests;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Swedish;

class SwedishTest extends StemmingTest
{
    protected $class = Swedish::class;
    protected $file = 'sw';

    /**
     * @dataProvider specialCasesProvider
     */
    public function testSpecialCases($word, $stem)
    {
        $o = new Swedish();

        $this->assertSame($stem, $o->stem($word));
    }

    public function specialCasesProvider()
    {
        return [
            // -et is removed if the et-condition holds
            ['huset', 'hus'],
            ['smöret', 'smör'],
            // -ets is removed if the et-condition holds
            ['havets', 'hav'],
            ['husets', 'hus'],
            // -et is kept after the exceptions of the et-condition
            ['staket', 'staket'],
            ['kapacitet', 'kapacitet'],
            ['komet', 'komet'],
            // -öst becomes -ös after one of i k l n p r t u v
            ['skjortbröst', 'skjortbrös'],
            ['talrösten', 'talrös'],
            ['avlöste', 'avlös'],
        ];
    }

    public function testInvalidUtf8IsReturnedUnchanged()
    {
        $o = new Swedish();

        foreach (array("ab\xffcd", "\xc3\x28", "ABC\xe2\x82", "caf\xe9s") as $word) {
            $this->assertSame($word, $o->stem($word));
        }
    }
}
