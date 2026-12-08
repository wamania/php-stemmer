<?php
/**
 * Finnish Snowball Stemmer.
 *
 * @author msaari <mikko@mikkosaari.fi>
 */
namespace Wamania\Snowball\Stemmer;

/**
 * Finnish stemmer.
 *
 * Port of the Snowball finnish stemming algorithm (Snowball 3.1.0,
 * https://snowballstem.org/).
 *
 * The Snowball algorithms are licensed under the BSD 3-Clause license, see NOTICE.
 */
class Finnish extends Stem
{
    /**
     * All finnish vowels
     */
    protected static $vowels = array('a', 'e', 'i', 'o', 'u', 'y', 'ä', 'ö');

    protected static $consonants = array('b', 'c', 'd', 'f', 'g', 'h', 'j',
    'k', 'l', 'm', 'n', 'p', 'q', 'r', 's', 't', 'v', 'w', 'x', 'z');

    /**
     * Long vowels (LV), ie. doubled vowels.
     */
    protected static $longVowels = array('aa', 'ee', 'ii', 'oo', 'uu', 'ää', 'öö');

    /**
     * VI: a vowel followed by i, or an apostrophe.
     */
    protected static $vowelI = array('ai', 'ei', 'ii', 'oi', 'ui', 'äi', 'öi', "'");

    /**
     * Case endings of step 3, longest first.
     */
    protected static $caseEndings = array(
        'siin', 'seen', 'tten',
        'hän', 'hön', 'han', 'hen', 'hin', 'hon', 'hun', 'den',
        'tta', 'ttä', 'ssa', 'ssä', 'sta', 'stä', 'lla', 'llä', 'lta', 'ltä', 'lle', 'ksi', 'ine',
        'ta', 'tä', 'na', 'nä',
        'a', 'ä', 'n',
    );

    /**
     * {@inheritdoc}
     */
    public function stem($word)
    {
        if (preg_match('//u', $word) !== 1) {
            return $word;
        }

        $this->word = mb_strtolower($word, 'UTF-8');

        // R1 and R2 are defined in the usual way; they are not recomputed
        // when endings are removed.
        $this->r1();
        $this->r2();

        // Do each of steps 1, 2 3, 4, 5 and 6.
        $this->step1();
        $this->step2();
        $endingRemoved = $this->step3();
        $this->step4();
        $this->step5($endingRemoved);
        $this->step6();

        return $this->word;
    }

    /**
     * Step 1: particles etc.
     *
     * Search for the longest among the following suffixes in R1, and perform
     * the action indicated.
     */
    private function step1()
    {
        $position = $this->searchIfInR1(array('kaan', 'kään', 'kin', 'han', 'hän', 'sti', 'ko', 'kö', 'pa', 'pä'));
        if ($position === false) {
            return;
        }

        if (mb_substr($this->word, $position, null, 'UTF-8') === 'sti') {
            //  sti
            //  delete if in R2
            if (!$this->inR2($position)) {
                return;
            }
        } else {
            // (a) kin   kaan   kään   ko   kö   han   hän   pa   pä
            //      delete if preceded by n, t or a vowel
            $lastLetter = mb_substr($this->word, ($position-1), 1, 'UTF-8');
            if (!isset($this->vowelSet[$lastLetter]) && $lastLetter !== 't' && $lastLetter !== 'n') {
                return;
            }
        }

        $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
    }

    /**
     * Step 2: possessives.
     *
     * Search for the longest among the following suffixes in R1, and perform
     * the action indicated.
     */
    private function step2()
    {
        $position = $this->searchIfInR1(array('nsa', 'nsä', 'mme', 'nne', 'si', 'ni', 'an', 'än', 'en'));
        if ($position === false) {
            return;
        }

        switch (mb_substr($this->word, $position, null, 'UTF-8')) {
            case 'si':
                // si
                //  delete if not preceded by k
                if ($this->precededBy($position, array('k')) !== false) {
                    return;
                }
                break;

            case 'ni':
                // ni
                //  delete, and if preceded by kse, replace with ksi
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
                if (str_ends_with($this->word, 'kse')) {
                    $this->word = substr($this->word, 0, -1) . 'i';
                }
                return;

            case 'an':
                // an
                //  delete if preceded by one of   ta   ssa   sta   lla   lta   na
                if ($this->precededBy($position, array('ssa', 'sta', 'lla', 'lta', 'ta', 'na')) === false) {
                    return;
                }
                break;

            case 'än':
                // än
                //  delete if preceded by one of   tä   ssä   stä   llä   ltä   nä
                if ($this->precededBy($position, array('ssä', 'stä', 'llä', 'ltä', 'tä', 'nä')) === false) {
                    return;
                }
                break;

            case 'en':
                // en
                //  delete if preceded by one of   lle   ine
                if ($this->precededBy($position, array('lle', 'ine')) === false) {
                    return;
                }
                break;

            default:
                // nsa   nsä   mme   nne
                //  delete
                break;
        }

        $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
    }

    /**
     * Step 3: cases
     *
     * Search for the longest among the following suffixes in R1, and perform
     * the action indicated.
     *
     * @return boolean True when an ending was removed.
     */
    private function step3()
    {
        $position = false;
        $suffix = '';
        $length = mb_strlen($this->word, 'UTF-8');
        foreach (self::$caseEndings as $ending) {
            if (!str_ends_with($this->word, $ending)) {
                continue;
            }
            $start = $length - mb_strlen($ending, 'UTF-8');
            if ($start < $this->r1Index) {
                continue;
            }
            // The conditions of the illative and genitive plural endings must
            // hold inside R1; otherwise the ending falls back to n.
            $condition = $this->caseEndingCondition($ending);
            if ($condition !== null && $this->precededBy($start, $condition, $this->r1Index) === false) {
                continue;
            }
            $position = $start;
            $suffix = $ending;
            break;
        }

        if ($position === false) {
            return false;
        }

        switch ($suffix) {
            case 'n':
                // n
                // delete, and if preceded by LV or ie, delete the last vowel
                if ($this->precededBy($position, array_merge(self::$longVowels, array('ie'))) !== false) {
                    $position--;
                }
                break;

            case 'a':
            case 'ä':
                // a    ä
                // delete if preceded by cv
                $lastLetter = mb_substr($this->word, ($position-1), 1, 'UTF-8');
                $nextLastLetter = mb_substr($this->word, ($position-2), 1, 'UTF-8');
                if (!isset($this->vowelSet[$lastLetter]) || !in_array($nextLastLetter, self::$consonants, true)) {
                    return false;
                }
                break;

            case 'tta':
            case 'ttä':
                // tta    ttä
                // delete if preceded by e
                if ($this->precededBy($position, array('e')) === false) {
                    return false;
                }
                break;

            default:
                // hän (after ä or '), hön (after ö, ø or '), han (after a or '),
                // hen (after e or '), hin (after i or '), hon (after o or '),
                // hun (after u or '), siin, den, tten (after VI), seen (after LV)
                // ta  tä  ssa  ssä  sta  stä  lla  llä  lta  ltä  lle  na  nä  ksi  ine
                // delete
                break;
        }

        $this->word = mb_substr($this->word, 0, $position, 'UTF-8');

        return true;
    }

    /**
     * The letters one of which must precede a case ending of step 3,
     * or null when the ending has no such condition.
     *
     * @param string $ending
     *
     * @return string[]|null
     */
    private function caseEndingCondition($ending)
    {
        switch ($ending) {
            case 'hän':
                return array('ä', "'");
            case 'hön':
                return array('ö', 'ø', "'");
            case 'han':
                return array('a', "'");
            case 'hen':
                return array('e', "'");
            case 'hin':
                return array('i', "'");
            case 'hon':
                return array('o', "'");
            case 'hun':
                return array('u', "'");
            case 'siin':
            case 'den':
            case 'tten':
                return self::$vowelI;
            case 'seen':
                return self::$longVowels;
        }

        return null;
    }

    /**
     * Step 4: other endings
     *
     * Search for the longest among the following suffixes in R2, and perform
     * the action indicated
     */
    private function step4()
    {
        $position = $this->searchIfInR2(array('impi', 'impa', 'impä', 'immi', 'imma', 'immä', 'mpi', 'mpa', 'mpä', 'mmi', 'mma', 'mmä', 'eja', 'ejä'));
        if ($position === false) {
            return;
        }

        // mpi   mpa   mpä   mmi   mma   mmä
        // delete if not preceded by po
        if (mb_substr($this->word, $position, 1, 'UTF-8') === 'm' && $this->precededBy($position, array('po')) !== false) {
            return;
        }

        // impi   impa   impä   immi   imma   immä   eja   ejä
        // delete
        $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
    }

    /**
     * Step 5: plurals
     * If an ending was removed in step 3, delete a final i or j if in R1;
     * otherwise,
     * if an ending was not removed in step 3, delete a final t in R1 if it
     * follows a vowel in R1, and, if a t is removed, delete a final mma or
     * imma in R2, unless the mma is preceded by po.
     *
     * @param boolean $endingRemoved
     */
    private function step5($endingRemoved)
    {
        if ($endingRemoved) {
            if (($position = $this->searchIfInR1(array('i', 'j'))) !== false) {
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
            }

            return;
        }

        if (($position = $this->searchIfInR1(array('t'))) === false) {
            return;
        }
        $lastLetter = mb_substr($this->word, ($position-1), 1, 'UTF-8');
        if (!$this->inR1($position-1) || !isset($this->vowelSet[$lastLetter])) {
            return;
        }
        $this->word = mb_substr($this->word, 0, $position, 'UTF-8');

        if (($position = $this->searchIfInR2(array('imma', 'mma'))) === false) {
            return;
        }
        if (mb_substr($this->word, $position, 1, 'UTF-8') === 'm' && $this->precededBy($position, array('po')) !== false) {
            return;
        }
        $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
    }

    /**
     * Step 6: tidying up
     *
     * Do in turn steps (a), (b), (c), (d), restricting all tests to the
     * region R1, then steps (e) and (f).
     */
    private function step6()
    {
        // a) If R1 ends LV
        // delete the last letter
        if ($this->searchIfInR1(self::$longVowels) !== false) {
            $this->word = mb_substr($this->word, 0, -1, 'UTF-8');
        }

        // b) If R1 ends cX, c a consonant and X one of   a   ä   e   i,
        // delete the last letter
        if (($position = $this->searchIfInR1(array('a', 'ä', 'e', 'i'))) !== false
            && $this->inR1($position-1)
            && in_array(mb_substr($this->word, ($position-1), 1, 'UTF-8'), self::$consonants, true)) {
            $this->word = mb_substr($this->word, 0, -1, 'UTF-8');
        }

        // c) If R1 ends oj or uj
        // delete the last letter
        if ($this->searchIfInR1(array('oj', 'uj')) !== false) {
            $this->word = mb_substr($this->word, 0, -1, 'UTF-8');
        }

        // d) If R1 ends jo
        // delete the last letter
        if ($this->searchIfInR1(array('jo')) !== false) {
            $this->word = mb_substr($this->word, 0, -1, 'UTF-8');
        }

        // e) If the word ends with a double consonant followed by zero or more
        // vowels, remove the last consonant (so eläkk -> eläk,
        // aatonaatto -> aatonaato)
        $letters = $this->letters($this->word);
        for ($i = count($letters) - 1; $i > 0; $i--) {
            if (isset($this->vowelSet[$letters[$i]])) {
                continue;
            }
            if (in_array($letters[$i], self::$consonants, true) && $letters[$i-1] === $letters[$i]) {
                unset($letters[$i]);
                $this->word = implode('', $letters);
            }
            break;
        }

        // f) If the word ends with an apostrophe
        // delete it
        if (str_ends_with($this->word, "'")) {
            $this->word = substr($this->word, 0, -1);
        }
    }

    /**
     * Checks whether the letters directly before $position end with one of
     * $strings, which must not start before $limit.
     *
     * @param int $position
     * @param string[] $strings
     * @param int $limit
     *
     * @return string|false The matching string.
     */
    private function precededBy($position, $strings, $limit = 0)
    {
        foreach ($strings as $string) {
            $length = mb_strlen($string, 'UTF-8');
            if ($position - $length < $limit) {
                continue;
            }
            if (mb_substr($this->word, ($position-$length), $length, 'UTF-8') === $string) {
                return $string;
            }
        }

        return false;
    }
}
