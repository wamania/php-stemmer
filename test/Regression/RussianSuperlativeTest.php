<?php
namespace Wamania\Snowball\Tests\Regression;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Russian;

class RussianSuperlativeTest extends TestCase
{
    /**
     * @dataProvider provideWords
     */
    public function testSoftSignIsKeptAfterSuperlative($word, $stem)
    {
        $this->assertSame($stem, (new Russian())->stem($word));
    }

    public function provideWords()
    {
        return array(
            array('красивьейший', 'красивь'),
            array('барышеньейшая', 'барышень'),
            array('беспокоитьейше', 'беспокоить'),
            array('красивейший', 'красив'),
            array('длиннейший', 'длин'),
            array('конь', 'кон'),
            array('стенной', 'стен'),
        );
    }
}
