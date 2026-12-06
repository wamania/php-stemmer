<?php

namespace Wamania\Snowball\Tests\Regression;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Romanian;

/**
 * u and i between vowels are marked in one left-to-right pass.
 */
class RomanianPreludeTest extends TestCase
{
    /**
     * @dataProvider provideWords
     */
    public function testStem($word, $stem)
    {
        $this->assertSame($stem, (new Romanian())->stem($word));
    }

    public function provideWords()
    {
        return [
            // overlap: V-u-V-u-V marks both u
            ['iauaua', 'iauau'],
            // order: V-i-u-V marks the i
            ['odaiui', 'odai'],
            ['uşaieiea', 'uşaiei'],
            // unchanged
            ['băiat', 'băiat'],
            ['cheia', 'chei'],
        ];
    }
}
