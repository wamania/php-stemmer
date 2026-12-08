<?php
namespace Wamania\Snowball\Tests;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Greek;

class GreekTest extends StemmingTest
{
    protected $class = Greek::class;
    protected $file = 'el';

    /**
     * @dataProvider specialCasesProvider
     */
    public function testSpecialCases($word, $stem)
    {
        $o = new Greek();

        $this->assertSame($stem, $o->stem($word));
    }

    public function specialCasesProvider()
    {
        return [
            // tolower: uppercase letters, tonos and final sigma are normalised
            ["\u{0386}\u{039D}\u{0398}\u{03A1}\u{03A9}\u{03A0}\u{039F}\u{03A3}", 'ανθρωπ'],
            ["\u{03BB}\u{03CC}\u{03B3}\u{03BF}\u{03C2}", 'λογ'],
            // words shorter than three letters are only normalised
            ["\u{03A0}\u{03AC}", 'πα'],
            // step_1: irregular nouns
            ["\u{03BA}\u{03C1}\u{03AD}\u{03B1}\u{03C4}\u{03B1}", 'κρε'],
            // step_s6: -ισμος, except after 'δανε'
            ["\u{03B4}\u{03B1}\u{03BD}\u{03B5}\u{03B9}\u{03C3}\u{03BC}\u{03CC}\u{03C2}", 'δανει'],
            // step_4: after 'ικ' is added behind a vowel, the exception list is still checked
            // on the word before that vowel (Snowball operator precedence)
            ['αλαικα', 'αλικ'],
            // step_5d: 'αρχ' + -οντας keeps 'οντ'
            ['αρχοντας', 'αρχοντ'],
            // step_5i: -αγα is kept after 'κολλ', removed after 'ψοφ'
            ['κολλαγα', 'κολλαγ'],
            ['ψοφαγα', 'ψοφ'],
            // step_6: -ματα becomes -μα, then the inflectional ending is removed
            ['μαθηματα', 'μαθημ'],
            // step_7: comparative
            ["\u{03C8}\u{03B7}\u{03BB}\u{03CC}\u{03C4}\u{03B5}\u{03C1}\u{03BF}\u{03C2}", 'ψηλ'],
            // the whole word can be removed
            ['ιδια', ''],
        ];
    }

    public function testInvalidUtf8IsReturnedUnchanged()
    {
        $o = new Greek();

        foreach (array("ab\xffcd", "\xc3\x28", "ABC\xe2\x82", "caf\xe9s") as $word) {
            $this->assertSame($word, $o->stem($word));
        }
    }
}
