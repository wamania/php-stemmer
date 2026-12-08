<?php
namespace Wamania\Snowball\Tests;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Yiddish;

class YiddishTest extends StemmingTest
{
    protected $class = Yiddish::class;
    protected $file = 'yi';

    /**
     * @dataProvider specialCasesProvider
     */
    public function testSpecialCases($word, $stem)
    {
        $o = new Yiddish();

        $this->assertSame($stem, $o->stem($word));
    }

    public function specialCasesProvider()
    {
        return [
            // vov vov, yud yud and the final forms are normalised, niked are removed
            ["\u{05D5}\u{05D5}\u{05D0}\u{05E8}\u{05D8}", "\u{05F0}\u{05D0}\u{05E8}"],
            ["\u{05D1}\u{05D9}\u{05D9}\u{05B8}\u{05DD}", "\u{05D1}\u{05F2}\u{05DE}"],
            // a niked between the two yuds prevents the ligature
            ["\u{05D1}\u{05D9}\u{05B8}\u{05D9}\u{05DD}", "\u{05D1}\u{05D9}\u{05D9}\u{05DE}"],
            // the past participle prefix ge- is removed, but not in gelt-
            ["\u{05D2}\u{05E2}\u{05DE}\u{05D0}\u{05DB}\u{05D8}", "\u{05DE}\u{05D0}\u{05DB}"],
            ["\u{05D2}\u{05E2}\u{05DC}\u{05D8}", "\u{05D2}\u{05E2}\u{05DC}"],
            // ge- after a verbal prefix is removed
            ["\u{05D0}\u{05E8}\u{05F1}\u{05E1}\u{05D2}\u{05E2}\u{05D2}\u{05D0}\u{05E0}\u{05D2}\u{05E2}\u{05E0}", "\u{05D0}\u{05E8}\u{05F1}\u{05E1}\u{05D2}\u{05F2}"],
            // tsu- after a verbal prefix is removed
            ["\u{05D0}\u{05E8}\u{05F1}\u{05E1}\u{05E6}\u{05D5}\u{05E9}\u{05E8}\u{05F2}\u{05D1}\u{05DF}", "\u{05D0}\u{05E8}\u{05F1}\u{05E1}\u{05E9}\u{05E8}\u{05F2}\u{05D1}"],
            // irregular past participle: -geshribn => -shrayb
            ["\u{05D2}\u{05E2}\u{05E9}\u{05E8}\u{05D9}\u{05D1}\u{05DF}", "\u{05E9}\u{05E8}\u{05F2}\u{05D1}"],
            // -ie is kept, -os is replaced with -h
            ["\u{05D0}\u{05D2}\u{05D9}\u{05D8}\u{05D0}\u{05E6}\u{05D9}\u{05E2}", "\u{05D0}\u{05D2}\u{05D9}\u{05D8}\u{05D0}\u{05E6}\u{05D9}\u{05E2}"],
            ["\u{05DE}\u{05E9}\u{05E4}\u{05D7}\u{05D5}\u{05EA}", "\u{05DE}\u{05E9}\u{05E4}\u{05D7}\u{05D4}"],
            // adjective ending -ik
            ["\u{05D4}\u{05D9}\u{05D9}\u{05E0}\u{05D8}\u{05D9}\u{05E7}", "\u{05D4}\u{05F2}\u{05E0}\u{05D8}"],
            // -(ge)brakht => -breng
            ["\u{05D2}\u{05E2}\u{05D1}\u{05E8}\u{05D0}\u{05DB}\u{05D8}", "\u{05D1}\u{05E8}\u{05E2}\u{05E0}\u{05D2}"],
            // diminutive ending -elekh
            ["\u{05E7}\u{05D9}\u{05E0}\u{05D3}\u{05E2}\u{05DC}\u{05E2}\u{05DA}", "\u{05E7}\u{05D9}\u{05E0}\u{05D3}"],
        ];
    }

    public function testInvalidUtf8IsReturnedUnchanged()
    {
        $o = new Yiddish();

        foreach (array("ab\xffcd", "\xc3\x28", "ABC\xe2\x82", "caf\xe9s") as $word) {
            $this->assertSame($word, $o->stem($word));
        }
    }
}
