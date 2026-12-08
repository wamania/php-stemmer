<?php
namespace Wamania\Snowball\Tests;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Nepali;

class NepaliTest extends StemmingTest
{
    protected $class = Nepali::class;
    protected $file = 'ne';

    /**
     * @dataProvider specialCasesProvider
     */
    public function testSpecialCases($word, $stem)
    {
        $o = new Nepali();

        $this->assertSame($stem, $o->stem($word));
    }

    public function specialCasesProvider()
    {
        return [
            // category 1: postpositions are removed
            ['घरमा', 'घर'],
            ['नेपालद्वारा', 'नेपाल'],
            // category 1: -को is removed, but kept after ए or े (then category 3 removes -एको)
            ['रामको', 'राम'],
            ['गएको', 'ग'],
            // category 3: the longest verb ending is removed
            ['गर्नेछ', 'गर्'],
            // postposition लाई (category 1), then plural हरू (category 3)
            ['केटाहरूलाई', 'केटा'],
            // category 2: candrabindu is removed after यौ, then category 3 removes यौ
            ['गर्यौँ', 'गर्'],
            // category 2: ै is only removed after त्र
            ['मित्रै', 'मित्र'],
            // no suffix: unchanged
            ['नेपाल', 'नेपाल'],
        ];
    }

    public function testInvalidUtf8IsReturnedUnchanged()
    {
        $o = new Nepali();

        foreach (array("ab\xffcd", "\xc3\x28", "ABC\xe2\x82", "caf\xe9s") as $word) {
            $this->assertSame($word, $o->stem($word));
        }
    }
}
