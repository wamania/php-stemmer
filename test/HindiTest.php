<?php
namespace Wamania\Snowball\Tests;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Hindi;

class HindiTest extends StemmingTest
{
    protected $class = Hindi::class;
    protected $file = 'hi';

    /**
     * @dataProvider specialCasesProvider
     */
    public function testSpecialCases($word, $stem)
    {
        $o = new Hindi();

        $this->assertSame($stem, $o->stem($word));
    }

    public function specialCasesProvider()
    {
        return [
            // the longest suffix is removed
            ['किताबें', 'किताब'],
            ['घरों', 'घर'],
            ['खाना', 'ख'],
            ['जाकर', 'ज'],
            // suffixes with an implicit leading 'a' need a preceding consonant
            ['करता', 'कर'],
            ['चलकर', 'चल'],
            // ... which is not the first letter: fall back to the shorter suffix
            ['कता', 'कत'],
            // the virama is removed
            ['राम्', 'राम'],
            // at least one letter is kept
            ['आ', 'आ'],
            ['ता', 'त'],
        ];
    }

    public function testInvalidUtf8IsReturnedUnchanged()
    {
        $o = new Hindi();

        foreach (array("ab\xffcd", "\xc3\x28", "ABC\xe2\x82", "caf\xe9s") as $word) {
            $this->assertSame($word, $o->stem($word));
        }
    }
}
