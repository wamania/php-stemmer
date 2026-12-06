<?php
namespace Wamania\Snowball\Tests\Regression;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Italian;

class ItalianPreludeTest extends TestCase
{
    /**
     * @dataProvider provideWords
     */
    public function testVowelsAreMarkedInOnePass($word, $stem)
    {
        $this->assertSame($stem, (new Italian())->stem($word));
    }

    public function provideWords()
    {
        return array(
            array('cuoiaio', 'cuoiai'),
            array('abbaiaia', 'abbaiai'),
            array('stuoiaio', 'stuoiai'),
            // unchanged
            array('gioia', 'gioi'),
            array('acquaio', 'acquai'),
            array('quando', 'quand'),
        );
    }
}
