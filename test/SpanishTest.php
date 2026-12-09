<?php
namespace Wamania\Snowball\Tests;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Spanish;

class SpanishTest extends StemmingTest
{
    protected $class = Spanish::class;
    protected $file = 'es';

    /**
     * @dataProvider specialCasesProvider
     */
    public function testSpecialCases($word, $stem)
    {
        $o = new Spanish();

        $this->assertSame($stem, $o->stem($word));
    }

    public function specialCasesProvider()
    {
        return [
            // -acion (misspelling of -ación) is handled like -ación
            ['educacion', 'educ'],
            ['organizacion', 'organiz'],
            // -ucion (misspelling of -ución) is replaced with u like -ución
            ['revolucion', 'revolu'],
            ['contribucion', 'contribu'],
            // verb suffixes -abais, -arais, -aseis and -ieses
            ['cantabais', 'cant'],
            ['hablarais', 'habl'],
            ['cantaseis', 'cant'],
            ['comieses', 'com'],
        ];
    }

    public function testInvalidUtf8IsReturnedUnchanged()
    {
        $o = new Spanish();

        foreach (array("ab\xffcd", "\xc3\x28", "ABC\xe2\x82", "caf\xe9s") as $word) {
            $this->assertSame($word, $o->stem($word));
        }
    }
}
