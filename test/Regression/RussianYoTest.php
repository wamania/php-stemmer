<?php
namespace Wamania\Snowball\Tests\Regression;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Russian;

class RussianYoTest extends TestCase
{
    /**
     * @dataProvider provideWords
     */
    public function testYoIsNormalisedToYe($word, $stem)
    {
        $this->assertSame($stem, (new Russian())->stem($word));
    }

    public function provideWords()
    {
        return array(
            array('зелёного', 'зелен'),
            array('ЗЕЛЁНОГО', 'зелен'),
            array('зелёный', 'зелен'),
            array('ёлка', 'елк'),
            array('Ёлка', 'елк'),
            array('всё', 'все'),
            array('зеленого', 'зелен'),
        );
    }
}
