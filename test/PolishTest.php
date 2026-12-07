<?php
namespace Wamania\Snowball\Tests;

use Wamania\Snowball\Stemmer\Polish;

class PolishTest extends StemmingTest
{
    protected $class = Polish::class;
    protected $file = 'pl';

    /**
     * @dataProvider specialCaseProvider
     */
    public function testSpecialCases($word, $stem)
    {
        $o = new Polish();

        $this->assertSame($stem, $o->stem($word));
    }

    public function specialCaseProvider()
    {
        return [
            // conditional ending removed in R1, then the verb ending
            ['czytalibyśmy', 'czyt'],
            // short verbs: past tense forms merged to "był"
            ['byłyśmy', 'był'],
            // -szą: deleted in R1, otherwise replaced with s
            ['lepszą', 'lep'],
            ['noszą', 'nos'],
            // adjective ending followed by a participle suffix
            ['noszący', 'nos'],
            // R1 ending outside R1 falls back to nothing, kreska is normalised
            ['miłość', 'miłośc'],
            ['słoń', 'słon'],
            // single characters are not mutated
            ['ś', 'ś'],
            // apostrophe left at the end after removing an ending
            ["bush'a", 'bush'],
            // ... also when it is in front of a replaced ending
            ["bush'szę", 'bushs'],
            // uppercase input is lowercased
            ['Książkami', 'książk'],
        ];
    }

    public function testInvalidUtf8IsReturnedUnchanged()
    {
        $o = new Polish();

        foreach (array("ab\xffcd", "\xc3\x28", "ABC\xe2\x82", "caf\xe9s") as $word) {
            $this->assertSame($word, $o->stem($word));
        }
    }
}
