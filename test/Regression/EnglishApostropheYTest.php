<?php

namespace Wamania\Snowball\Tests\Regression;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\English;

class EnglishApostropheYTest extends TestCase
{
    /**
     * @dataProvider provideWords
     */
    public function testInitialYAfterApostropheIsConsonant($word, $stem)
    {
        $this->assertSame($stem, (new English())->stem($word));
    }

    public function provideWords()
    {
        return [
            ["'yes", 'yes'],
            ["'yed", 'yed'],
            ["'y've", "y've"],
            ["'yields", 'yield'],
            ['yes', 'yes'],
            ['yed', 'yed'],
        ];
    }
}
