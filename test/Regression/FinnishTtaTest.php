<?php
namespace Wamania\Snowball\Tests\Regression;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Finnish;

class FinnishTtaTest extends TestCase
{
    /**
     * @dataProvider provideWords
     */
    public function testTtaNotPrecededByEIsKept($word, $stem)
    {
        $this->assertSame($stem, (new Finnish())->stem($word));
    }

    public function provideWords()
    {
        return array(
            array('aagottta', 'aagott'),
            array('ammattta', 'ammatt'),
            array('aapisettta', 'aapisett'),
            array('huonetta', 'huone'),
            array('kuudetta', 'kuude'),
            array('talotta', 'talot'),
        );
    }
}
