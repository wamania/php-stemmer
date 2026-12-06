<?php
namespace Wamania\Snowball\Tests\Regression;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Danish;

class DanishNumbersTest extends TestCase
{
    /**
     * @dataProvider provideWords
     */
    public function testOnlyConsonantsAreUndoubled($word, $stem)
    {
        $this->assertSame($stem, (new Danish())->stem($word));
    }

    public function provideWords()
    {
        return array(
            array('hal9000', 'hal9000'),
            array('0x0e00', '0x0e00'),
            array('space1999', 'space1999'),
            array('2000', '2000'),
            array('hall', 'hal'),
            array('kaffe', 'kaf'),
            array('blødt', 'blødt'),
        );
    }
}
