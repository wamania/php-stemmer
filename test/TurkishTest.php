<?php
namespace Wamania\Snowball\Tests;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Turkish;

class TurkishTest extends StemmingTest
{
    protected $class = Turkish::class;
    protected $file = 'tr';

    /**
     * @dataProvider specialCasesProvider
     */
    public function testSpecialCases($word, $stem)
    {
        $o = new Turkish();

        $this->assertSame($stem, $o->stem($word));
    }

    public function specialCasesProvider()
    {
        return [
            // only one syllable: unchanged
            ['kim', 'kim'],
            // proper noun suffix after an apostrophe, leading apostrophes
            ["türkiye'dir", 'türki'],
            ["'ankara'da", 'ankar'],
            // nominal verb suffixes -sUnUz and -ymUş
            ['doktoruymuşsunuz', 'doktor'],
            // nominal verb suffix -lAr stops the stemming of noun suffixes
            ['evdekiler', 'evdeki'],
            // noun suffix chains
            ['evdeki', 'ev'],
            ['çocuklarımızdan', 'çocuk'],
            // final consonant change: b, c, d, ğ become p, ç, t, k
            ['kitabı', 'kitap'],
            ['ağacı', 'ağaç'],
            // U appended to stems ending with d or g, except for the reserved words ad and soyad
            ['kedim', 'kedi'],
            ['adı', 'ad'],
            ['soyadı', 'soyad'],
        ];
    }

    public function testInvalidUtf8IsReturnedUnchanged()
    {
        $o = new Turkish();

        foreach (array("ab\xffcd", "\xc3\x28", "ABC\xe2\x82", "caf\xe9s") as $word) {
            $this->assertSame($word, $o->stem($word));
        }
    }
}
