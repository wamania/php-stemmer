<?php
namespace Wamania\Snowball\Tests\Regression;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\French;

class FrenchStep2bTest extends TestCase
{
    /**
     * @dataProvider provideWords
     */
    public function testAssiezIsMatchedBeforeIez($word, $stem)
    {
        $this->assertSame($stem, (new French())->stem($word));
    }

    public function provideWords()
    {
        return array(
            array('chantassiez', 'chant'),
            array('mangeassiez', 'mang'),
            array('donnassiez', 'don'),
            array('parlassiez', 'parl'),
            // unchanged
            array('chantiez', 'chant'),
            array('chantassions', 'chant'),
        );
    }
}
