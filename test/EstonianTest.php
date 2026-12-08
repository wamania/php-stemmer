<?php
namespace Wamania\Snowball\Tests;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Estonian;

class EstonianTest extends StemmingTest
{
    protected $class = Estonian::class;
    protected $file = 'et';

    /**
     * @dataProvider specialCasesProvider
     */
    public function testSpecialCases($word, $stem)
    {
        $o = new Estonian();

        $this->assertSame($stem, $o->stem($word));
    }

    public function specialCasesProvider()
    {
        return [
            // irregular verb forms are replaced and not stemmed any further
            ['joon', 'joo'],
            ['jäi', 'jääma'],
            ['JOON', 'joo'],
            // emphasis -ki / -gi
            ['kookki', 'kook'],
            ['jooksemegi', 'jookse'],
            ['bioloogi', 'bioloogi'],
            // special noun endings
            ['teadlane', 'teadlase'],
            ['oluliste', 'olulise'],
            // -te is replaced with -t in short words
            ['torte', 'tort'],
            // impersonal -akse becomes -a
            ['tullakse', 'tulla'],
            // undoubling of kk, pp and tt
            ['hakkan', 'haka'],
            // plural -sid is kept after a long vowel
            ['gaasid', 'gaasi'],
            // an apostrophe marks R1 and a final one is removed
            ["mcdonald's", 'mcdonald'],
        ];
    }

    public function testInvalidUtf8IsReturnedUnchanged()
    {
        $o = new Estonian();

        foreach (array("ab\xffcd", "\xc3\x28", "ABC\xe2\x82", "caf\xe9s") as $word) {
            $this->assertSame($word, $o->stem($word));
        }
    }
}
