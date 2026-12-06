<?php

namespace Wamania\Snowball\Tests\Regression;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Dutch;

class DutchPreludeTest extends TestCase
{
    /**
     * @dataProvider provideWords
     */
    public function testYAndIAreMarkedInOnePass($word, $stem)
    {
        $this->assertSame($stem, (new Dutch())->stem($word));
    }

    public function provideWords()
    {
        return [
            ['koeiye', 'koeiye'],
            ['fraaiye', 'fraaiye'],
            ['aiyen', 'aiyen'],
            ['daieiigend', 'daiei'],
            ['mooie', 'mooi'],
            ['haaien', 'haai'],
            ['royaal', 'royal'],
        ];
    }
}
