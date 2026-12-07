<?php
namespace Wamania\Snowball\Tests;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Persian;

class PersianTest extends StemmingTest
{
    protected $class = Persian::class;
    protected $file = 'fa';

    /**
     * @dataProvider specialCasesProvider
     */
    public function testSpecialCases($word, $stem)
    {
        $o = new Persian();

        $this->assertSame($stem, $o->stem($word));
    }

    public function specialCasesProvider()
    {
        return [
            // ZWNJ (U+200C) between stem and suffix is removed, ZWJ (U+200D) is deleted
            ["کتاب\u{200C}ها", 'کتاب'],
            ["کتاب\u{200D}ها", 'کتاب'],
            // Arabic variants are normalised to Persian forms (Arabic kaf, vav with hamza)
            ["\u{0643}تاب", "\u{06A9}تاب"],
            ['سؤال', 'سوال'],
            // mi- + ZWNJ is stripped and enables verb person endings, but not without the ZWNJ
            ["می\u{200C}خوانیم", 'خوان'],
            ['میخوانیم', 'میخوان'],
            // nemi- + ZWNJ is kept, but still enables verb person endings
            ["نمی\u{200C}خوانند", 'نمیخوانن'],
            // irregular noun
            ['اخبار', 'خبر'],
            // lexical -AN is protected
            ['سازمانها', 'سازمان'],
            // past participle -deh
            ['زده', 'زد'],
        ];
    }

    public function testInvalidUtf8IsReturnedUnchanged()
    {
        $o = new Persian();

        foreach (array("ab\xffcd", "\xc3\x28", "ABC\xe2\x82", "caf\xe9s") as $word) {
            $this->assertSame($word, $o->stem($word));
        }
    }
}
