<?php
namespace Wamania\Snowball\Tests;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Hungarian;

class HungarianTest extends StemmingTest
{
    protected $class = Hungarian::class;
    protected $file = 'hu';

    /**
     * @dataProvider specialCasesProvider
     */
    public function testSpecialCases($word, $stem)
    {
        $o = new Hungarian();

        $this->assertSame($stem, $o->stem($word));
    }

    public function specialCasesProvider()
    {
        return [
            // instrumental -al/-el after a double consonant: the consonant is undoubled
            ['kézzel', 'kéz'],
            ['hajjal', 'haj'],
            // the doubled digraph ssz is undoubled to sz
            ['résszel', 'rész'],
            // factive -á after a double consonant, then the owner suffix -unk
            ['barátunkká', 'barát'],
            // case ending -ban, v_ending turns á into a, which sing_owner then deletes
            ['almában', 'alm'],
            // case ending -ként, then case_special replaces -án by a
            ['városánként', 'város'],
            // plural -ák becomes a
            ['almák', 'alma'],
            // possessive -jeink and case ending -ben
            ['kertjeinkben', 'kert'],
            // R1 starts after the first non-vowel of a vowel-initial word: -k is not in R1
            ['ok', 'ok'],
            // input is lowercased
            ['HÁZAKBAN', 'ház'],
        ];
    }

    public function testInvalidUtf8IsReturnedUnchanged()
    {
        $o = new Hungarian();

        foreach (array("ab\xffcd", "\xc3\x28", "ABC\xe2\x82", "caf\xe9s") as $word) {
            $this->assertSame($word, $o->stem($word));
        }
    }
}
