<?php
namespace Wamania\Snowball\Tests;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Finnish;

class FinnishTest extends StemmingTest
{
    protected $class = Finnish::class;
    protected $file = 'fi';

    public function testStemReusedInstance()
    {
        $o = new Finnish();

        // "taloissa" removes a case ending in step 3; that must not change
        // how the next word is stemmed by the same instance.
        $this->assertEquals('talo', $o->stem('taloissa'));
        $this->assertEquals('aago', $o->stem('aagot'));
        $this->assertEquals('haalar', $o->stem('haalarit'));
    }

    /**
     * @dataProvider specialCasesProvider
     */
    public function testSpecialCases($word, $stem)
    {
        $o = new Finnish();

        $this->assertSame($stem, $o->stem($word));
    }

    public function specialCasesProvider()
    {
        return [
            // illative and genitive endings after an apostrophe, final apostrophe removed
            ["bordeaux'hon", 'bordeaux'],
            ["chamonix'n", 'chamonix'],
            ["talo'", 'talo'],
            // -hön after ø
            ['bodøhön', 'bodø'],
            // -hen not after e falls back to -n
            ['kirjahen', 'kirjah'],
            // superlative -imma is removed as a whole
            ['arvokkaimmani', 'arvok'],
            // -tta not after e removes nothing
            ['aagottta', 'aagott'],
            // only consonants are undoubled
            ['2000', '2000'],
            ['hal9000', 'hal9000'],
        ];
    }

    public function testInvalidUtf8IsReturnedUnchanged()
    {
        $o = new Finnish();

        foreach (array("ab\xffcd", "\xc3\x28", "ABC\xe2\x82", "caf\xe9s") as $word) {
            $this->assertSame($word, $o->stem($word));
        }
    }
}
