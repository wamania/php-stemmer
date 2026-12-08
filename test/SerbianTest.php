<?php
namespace Wamania\Snowball\Tests;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Serbian;

class SerbianTest extends StemmingTest
{
    protected $class = Serbian::class;
    protected $file = 'sr';

    /**
     * @dataProvider specialCasesProvider
     */
    public function testSpecialCases($word, $stem)
    {
        $o = new Serbian();

        $this->assertSame($stem, $o->stem($word));
    }

    public function specialCasesProvider()
    {
        return [
            // Cyrillic is transliterated to Latin (љ, њ become lj, nj)
            ["\u{043A}\u{045A}\u{0438}\u{0433}\u{0430}\u{043C}\u{0430}", 'knjig'],
            ["\u{0452}\u{0430}\u{0446}\u{0438}", "\u{0111}ac"],
            // uppercase Cyrillic is lowercased first
            ["\u{0411}\u{0435}\u{043E}\u{0433}\u{0440}\u{0430}\u{0434}\u{0443}", 'beograd'],
            // prelude: ije and je between consonants become e, dj becomes đ
            ['mlijeko', 'mlek'],
            ["rije\u{010D}ima", "re\u{010D}"],
            ['djak', "\u{0111}ak"],
            // Step_1 replacements
            ['pesima', 'peh'],
            ['ratnicima', 'ratnik'],
            // a no_diacritics suffix is only handled in words without č, ć, ž, š, đ
            ['radis', 'radi'],
            ["\u{010D}itas", "\u{010D}itas"],
            ["\u{010D}ita\u{0161}", "\u{010D}ita"],
            // syllabic r starts the region
            ['krvi', 'krv'],
        ];
    }

    public function testInvalidUtf8IsReturnedUnchanged()
    {
        $o = new Serbian();

        foreach (array("ab\xffcd", "\xc3\x28", "ABC\xe2\x82", "caf\xe9s") as $word) {
            $this->assertSame($word, $o->stem($word));
        }
    }
}
