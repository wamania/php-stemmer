<?php
namespace Wamania\Snowball\Tests;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Lithuanian;

class LithuanianTest extends StemmingTest
{
    protected $class = Lithuanian::class;
    protected $file = 'lt';

    /**
     * @dataProvider specialCasesProvider
     */
    public function testSpecialCases($word, $stem)
    {
        $o = new Lithuanian();

        $this->assertSame($stem, $o->stem($word));
    }

    public function specialCasesProvider()
    {
        return [
            // the ending must lie in R1 (here R1 is empty)
            ['as', 'as'],
            // initial 'a' of words longer than 6 letters is skipped when marking R1
            ['akmenims', 'akmen'],
            // but not in words of 6 letters or less
            ['akmens', 'akm'],
            // fix_conflicts replaces the ending before step1
            ['lietuvaitės', 'lietuvait'],
            ['žvilgesiu', 'žvilges'],
            // step2 removes derivational suffixes repeatedly
            ['tvarkingas', 'tvark'],
            // fix_chdz: č -> t, dž -> d
            ['skaičiaus', 'skait'],
            ['medžio', 'med'],
            // fix_gd: gd -> g
            ['vagdama', 'vag'],
            // a final apostrophe is deleted
            ["george's", 'george'],
        ];
    }

    public function testInvalidUtf8IsReturnedUnchanged()
    {
        $o = new Lithuanian();

        foreach (array("ab\xffcd", "\xc3\x28", "ABC\xe2\x82", "caf\xe9s") as $word) {
            $this->assertSame($word, $o->stem($word));
        }
    }
}
