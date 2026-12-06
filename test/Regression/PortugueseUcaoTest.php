<?php

namespace Wamania\Snowball\Tests\Regression;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Portuguese;

/**
 * Step 1 uses the Portuguese suffixes ução/uções (-> u) and logia/logias (-> log).
 */
class PortugueseUcaoTest extends TestCase
{
    /**
     * @dataProvider provideWords
     */
    public function testStem($word, $stem)
    {
        $this->assertSame($stem, (new Portuguese())->stem($word));
    }

    public function provideWords()
    {
        return [
            ['evolução', 'evolu'],
            ['revoluções', 'revolu'],
            ['execuções', 'execu'],
            ['introdução', 'introdu'],
            ['tecnologias', 'tecnolog'],
            // ução not in R2: unchanged
            ['solução', 'soluçã'],
        ];
    }
}
