<?php
namespace Wamania\Snowball\Tests\Regression;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Stem;

class RegionIndexTest extends TestCase
{
    /**
     * @dataProvider load
     */
    public function testRegions($word, $r1Index, $r1, $r2Index, $r2)
    {
        $stem = new class extends Stem {
            public function stem($word)
            {
                return $word;
            }

            public function regions($word)
            {
                $this->word = $word;
                $this->r1();
                $this->r2();

                return array($this->r1Index, $this->r1, $this->r2Index, $this->r2);
            }
        };

        $this->assertSame(array($r1Index, $r1, $r2Index, $r2), $stem->regions($word));
    }

    public function load()
    {
        return array(
            // word ends in a run of vowels without a following non-vowel: R1 and R2 are the end of the word
            array('beau', 4, '', 4, ''),
            array('tree', 4, '', 4, ''),
            array('aaa', 3, '', 3, ''),
            // R2 inherits the end of the word from a vowel-only R1
            array('beauty', 5, 'y', 6, ''),
            // unchanged
            array('beautiful', 5, 'iful', 7, 'ul'),
            array('xyz', 3, '', 3, ''),
        );
    }
}
