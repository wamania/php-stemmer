<?php
namespace Wamania\Snowball\Tests;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Indonesian;

class IndonesianTest extends StemmingTest
{
    protected $class = Indonesian::class;
    protected $file = 'id';

    /**
     * @dataProvider specialCasesProvider
     */
    public function testSpecialCases($word, $stem)
    {
        $o = new Indonesian();

        $this->assertSame($stem, $o->stem($word));
    }

    public function specialCasesProvider()
    {
        return [
            // measure (number of vowels) of 2 or less: unchanged
            ['sapu', 'sapu'],
            // particle and possessive pronoun
            ['bajumulah', 'baju'],
            ['bukunya', 'buku'],
            // meny- + vowel becomes s-, mem- + vowel becomes p-
            ['menyapu', 'sapu'],
            ['memukul', 'pukul'],
            // first and second order prefix with suffix
            ['memperbaiki', 'baik'],
            ['mempermainkan', 'main'],
            // pel- before -ajar, be- + consonant + -er
            ['pelajaran', 'ajar'],
            ['bekerja', 'kerja'],
            // -kan after pe- (handled as per-) only removes -an
            ['peledakan', 'ledak'],
            // -i is not removed after s
            ['televisi', 'televisi'],
        ];
    }

    public function testInvalidUtf8IsReturnedUnchanged()
    {
        $o = new Indonesian();

        foreach (array("ab\xffcd", "\xc3\x28", "ABC\xe2\x82", "caf\xe9s") as $word) {
            $this->assertSame($word, $o->stem($word));
        }
    }
}
