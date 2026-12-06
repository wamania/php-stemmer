<?php
namespace Wamania\Snowball\Tests\Regression;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Finnish;

class FinnishStep4Test extends TestCase
{
    /**
     * @dataProvider provideWords
     */
    public function testStep4MatchesLongestSuffix($word, $stem)
    {
        $this->assertSame($stem, (new Finnish())->stem($word));
    }

    public function provideWords()
    {
        return array(
            array('arvokkaimmani', 'arvok'),
            array('aallonharjimman', 'aallonhar'),
            array('aacheneimma', 'aachen'),
            array('hyryläineneimma', 'hyryläinen'),
            array('kauneimman', 'kauneim'),
            array('parempi', 'paremp'),
            array('talo', 'talo'),
        );
    }
}
