<?php
namespace Wamania\Snowball\Tests;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\French;

class FrenchTest extends StemmingTest
{
    protected $class = French::class;
    protected $file = 'fr';

    /**
     * @dataProvider specialCasesProvider
     */
    public function testSpecialCases($word, $stem)
    {
        $o = new French();

        $this->assertSame($stem, $o->stem($word));
    }

    public function specialCasesProvider()
    {
        return [
            // elisions are removed
            ["l'amour", 'amour'],
            ["qu'il", 'il'],
            // ë is marked with H, so -e is removed and ë restored afterwards
            ['aiguë', 'aigu'],
            // ais, aise, aises are kept after auv, épl and a single letter + al
            ['palais', 'palais'],
            ['mauvais', 'mauvais'],
            ['déplais', 'déplais'],
            // -aises is removed
            ['françaises', 'franc'],
            // ni followed by a vowel defines RV
            ['nierais', 'nier'],
            // -oux becomes -ou after b, h, j, l, n or p
            ['jaloux', 'jalou'],
        ];
    }

    public function testInvalidUtf8IsReturnedUnchanged()
    {
        $o = new French();

        foreach (array("ab\xffcd", "\xc3\x28", "ABC\xe2\x82", "caf\xe9s") as $word) {
            $this->assertSame($word, $o->stem($word));
        }
    }
}
