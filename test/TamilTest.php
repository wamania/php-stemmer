<?php
namespace Wamania\Snowball\Tests;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Tamil;

class TamilTest extends StemmingTest
{
    protected $class = Tamil::class;
    protected $file = 'ta';

    /**
     * @dataProvider specialCasesProvider
     */
    public function testSpecialCases($word, $stem)
    {
        $o = new Tamil();

        $this->assertSame($stem, $o->stem($word));
    }

    public function specialCasesProvider()
    {
        return [
            // words of 4 letters or less are only fixed at the end
            ['அது', 'அது'],
            // pronoun prefix a + va + pulli, then va + vs_u at the start becomes u
            ['அவ்வுலகம்', 'உலகம்'],
            // question prefix e + va + pulli
            ['எவ்வளவு', 'வளவு'],
            // plural -kal, then the ending -ng becomes -m
            ['புத்தகங்கள்', 'புத்தகம்'],
            // case suffix -il, then the ending -tt becomes -ttu
            ['வீட்டில்', 'வீடு'],
            // -ku after pulli, then the ending -uk becomes pulli
            ['ஊருக்கு', 'ஊர்'],
            // common word ending -utaiya
            ['அவனுடைய', 'அவன்'],
            // -um
            ['நானும்', 'நான்'],
            // suffix -aan, then the present tense marker -kiR
            ['செய்கிறான்', 'செய்'],
            // plural -kal, suffix -aar and the present tense marker -kiR
            ['வருகிறார்கள்', 'வரு'],
            // the whole word can be removed
            ['உங்களால்', ''],
        ];
    }

    public function testInvalidUtf8IsReturnedUnchanged()
    {
        $o = new Tamil();

        foreach (array("ab\xffcd", "\xc3\x28", "ABC\xe2\x82", "caf\xe9s") as $word) {
            $this->assertSame($word, $o->stem($word));
        }
    }
}
