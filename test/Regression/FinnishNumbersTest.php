<?php
namespace Wamania\Snowball\Tests\Regression;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Finnish;

class FinnishNumbersTest extends TestCase
{
    /**
     * @dataProvider provideWords
     */
    public function testOnlyConsonantsAreUndoubled($word, $stem)
    {
        $this->assertSame($stem, (new Finnish())->stem($word));
    }

    public function provideWords()
    {
        return array(
            array('2000', '2000'),
            array('1999', '1999'),
            array('0x0e00', '0x0e00'),
            array('space1999', 'space1999'),
            array('eläkk', 'eläk'),
            array('aatonaatto', 'aatonaato'),
            array('kissa', 'kis'),
        );
    }
}
