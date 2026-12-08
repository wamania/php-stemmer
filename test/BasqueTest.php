<?php
namespace Wamania\Snowball\Tests;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Basque;

class BasqueTest extends StemmingTest
{
    protected $class = Basque::class;
    protected $file = 'eu';

    /**
     * @dataProvider specialCasesProvider
     */
    public function testSpecialCases($word, $stem)
    {
        $o = new Basque();

        $this->assertSame($stem, $o->stem($word));
    }

    public function specialCasesProvider()
    {
        return [
            // repeated removal of suffixes in RV
            ['euskaldunak', 'euskal'],
            ['etxeetan', 'etxe'],
            // uppercase input is lowercased first
            ['ETXEETAN', 'etxe'],
            // replacements: joka -> jok, trako -> tra, minutuko -> minutu, zlea -> z
            ['joka', 'jok'],
            ['trako', 'tra'],
            ['minutuko', 'minutu'],
            ['ezlea', 'ez'],
            // kept suffixes (atseden, zehar) are protected from further removal
            ['atsedenaldia', 'atseden'],
            ['zehartzen', 'zehar'],
            // garri is only removed in R2
            ['garriak', 'garri'],
        ];
    }

    public function testInvalidUtf8IsReturnedUnchanged()
    {
        $o = new Basque();

        foreach (array("ab\xffcd", "\xc3\x28", "ABC\xe2\x82", "caf\xe9s") as $word) {
            $this->assertSame($word, $o->stem($word));
        }
    }
}
