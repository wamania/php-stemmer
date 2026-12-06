<?php
namespace Wamania\Snowball\Tests\Regression;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\French;

class FrenchPreludeTest extends TestCase
{
    /**
     * @dataProvider provideWords
     */
    public function testVowelsAreMarkedInOnePass($word, $stem)
    {
        $this->assertSame($stem, (new French())->stem($word));
    }

    public function provideWords()
    {
        return array(
            array('ennuiaient', 'ennui'),
            array('aboiaient', 'aboi'),
            array('envoiaient', 'envoi'),
            // unchanged
            array('jouer', 'jou'),
            array('ennuie', 'ennui'),
            array('yeux', 'yeux'),
            array('quand', 'quand'),
        );
    }
}
