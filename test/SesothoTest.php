<?php
namespace Wamania\Snowball\Tests;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Sesotho;

class SesothoTest extends StemmingTest
{
    protected $class = Sesotho::class;
    protected $file = 'st';

    /**
     * @dataProvider specialCasesProvider
     */
    public function testSpecialCases($word, $stem)
    {
        $o = new Sesotho();

        $this->assertSame($stem, $o->stem($word));
    }

    public function specialCasesProvider()
    {
        return [
            // examples from the algorithm description
            ['baruti', 'rut'],
            ['moruti', 'rut'],
            ['rutile', 'rut'],
            // no vowel or shorter than 2 characters: unchanged
            ['a', 'a'],
            ['ntšh', 'ntšh'],
            // suffixes must lie after the first vowel and at least 2 characters into the word
            ['oa', 'oa'],
            ['ana', 'an'],
            // nominal suffix, then verb suffix
            ['ngwanana', 'ngwan'],
            // prefix kept if less than two characters or no vowel follow it
            ['mona', 'mon'],
            ['lentšh', 'lentšh'],
            // boi- is preferred over shorter prefixes
            ['boitšireletso', 'tšireletso'],
        ];
    }

    public function testInvalidUtf8IsReturnedUnchanged()
    {
        $o = new Sesotho();

        foreach (array("ab\xffcd", "\xc3\x28", "ABC\xe2\x82", "caf\xe9s") as $word) {
            $this->assertSame($word, $o->stem($word));
        }
    }
}
