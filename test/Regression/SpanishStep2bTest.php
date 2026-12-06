<?php

namespace Wamania\Snowball\Tests\Regression;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Spanish;

/**
 * Step 2b must delete abais, arais, aseis, ieses and íamos.
 */
class SpanishStep2bTest extends TestCase
{
    /**
     * @dataProvider provideWords
     */
    public function testStem($word, $stem)
    {
        $this->assertSame($stem, (new Spanish())->stem($word));
    }

    public function provideWords()
    {
        return [
            ['cantabais', 'cant'],
            ['tomarais', 'tom'],
            ['cantaseis', 'cant'],
            ['comieses', 'com'],
            ['poseíamos', 'pos'],
            ['comíamos', 'com'],
            // unchanged
            ['cantaban', 'cant'],
        ];
    }
}
