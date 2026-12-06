<?php

namespace Wamania\Snowball\Tests\Regression;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\German;

class GermanPreludeTest extends TestCase
{
    /**
     * @dataProvider provideWords
     */
    public function testUAndYBetweenVowelsAreMarkedInOnePass($word, $stem)
    {
        $this->assertSame($stem, (new German())->stem($word));
    }

    public function provideWords()
    {
        return [
            ['auauisch', 'auau'],
            ['ayayisch', 'ayay'],
            ['nuuyuik', 'nuuyu'],
            ['bauen', 'bau'],
            ['treuen', 'treu'],
            ['bayern', 'bay'],
        ];
    }
}
