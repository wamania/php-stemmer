<?php
namespace Wamania\Snowball\Tests;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Danish;

class DanishTest extends StemmingTest
{
    protected $class = Danish::class;
    protected $file = 'dk';

    /**
     * @dataProvider specialCasesProvider
     */
    public function testSpecialCases($word, $stem)
    {
        $o = new Danish();

        $this->assertSame($stem, $o->stem($word));
    }

    public function specialCasesProvider()
    {
        return [
            // R1 starts after an apostrophe (acronym loanwords)
            ["pc'en", 'pc'],
            ["cd'erne", 'cd'],
            ["tv'et", 'tv'],
            // an apostrophe is a valid s-ending
            ["cd's", 'cd'],
            // a trailing apostrophe is removed
            ["hus'", 'hus'],
            // words of less than 3 letters are left unchanged
            ["a'", "a'"],
            // only b d f g k l m n p r s t are undoubled
            ['jazz', 'jazz'],
            ['boxx', 'boxx'],
            ['abc1000', 'abc1000'],
            ['watt', 'wat'],
        ];
    }

    public function testInvalidUtf8IsReturnedUnchanged()
    {
        $o = new Danish();

        foreach (array("ab\xffcd", "\xc3\x28", "ABC\xe2\x82", "caf\xe9s") as $word) {
            $this->assertSame($word, $o->stem($word));
        }
    }
}
