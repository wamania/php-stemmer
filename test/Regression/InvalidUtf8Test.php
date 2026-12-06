<?php
namespace Wamania\Snowball\Tests\Regression;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Catalan;
use Wamania\Snowball\Stemmer\Danish;
use Wamania\Snowball\Stemmer\Dutch;
use Wamania\Snowball\Stemmer\English;
use Wamania\Snowball\Stemmer\Finnish;
use Wamania\Snowball\Stemmer\French;
use Wamania\Snowball\Stemmer\German;
use Wamania\Snowball\Stemmer\Italian;
use Wamania\Snowball\Stemmer\Norwegian;
use Wamania\Snowball\Stemmer\Portuguese;
use Wamania\Snowball\Stemmer\Romanian;
use Wamania\Snowball\Stemmer\Russian;
use Wamania\Snowball\Stemmer\Spanish;
use Wamania\Snowball\Stemmer\Swedish;

class InvalidUtf8Test extends TestCase
{
    /**
     * @dataProvider load
     */
    public function testInvalidUtf8IsReturnedUnchanged($class, $validWord, $validStem)
    {
        $stemmer = new $class();

        foreach (array("ab\xffcd", "\xc3\x28", "ABC\xe2\x82", "caf\xe9s") as $word) {
            $this->assertSame($word, $stemmer->stem($word));
        }
    }

    /**
     * @dataProvider load
     */
    public function testValidWordStillStems($class, $validWord, $validStem)
    {
        $this->assertSame($validStem, (new $class())->stem($validWord));
    }

    public function load()
    {
        return array(
            array(Catalan::class, 'gats', 'gat'),
            array(Danish::class, 'hestene', 'hest'),
            array(Dutch::class, 'katten', 'kat'),
            array(English::class, 'running', 'run'),
            array(Finnish::class, 'taloissa', 'talo'),
            array(French::class, 'continuellement', 'continuel'),
            array(German::class, 'häuser', 'haus'),
            array(Italian::class, 'abbandonata', 'abbandon'),
            array(Norwegian::class, 'hestene', 'hest'),
            array(Portuguese::class, 'gatos', 'gat'),
            array(Romanian::class, 'oamenilor', 'oamen'),
            array(Russian::class, 'кошками', 'кошк'),
            array(Spanish::class, 'gatos', 'gat'),
            array(Swedish::class, 'hästarna', 'häst'),
        );
    }
}
