<?php

namespace Wamania\Snowball\Stemmer;

/**
 * German stemmer.
 *
 * Port of the Snowball german stemming algorithm (Snowball 3.1.0,
 * https://snowballstem.org/).
 *
 * The Snowball algorithms are licensed under the BSD 3-Clause license, see NOTICE.
 */
class German extends Stem
{
    /**
     * All German vowels
     */
    protected static $vowels = array('a', 'e', 'i', 'o', 'u', 'y', 'ä', 'ö', 'ü');

    protected static $sEndings = array('b', 'd', 'f', 'g', 'h', 'k', 'l', 'm', 'n', 'r' ,'t');

    protected static $stEndings = array('b', 'd', 'f', 'g', 'h', 'k', 'l', 'm', 'n', 't');

    protected static $etEndings = array('d', 'f', 'g', 'k', 'l', 'm', 'n', 'r', 's', 't', 'U', 'z', 'ä');

    /**
     * Endings before which -et is not removed
     */
    protected static $etExceptions = array('geordn', 'intern', 'plan', 'tick', 'tr');

    protected static $umlauts = array('ae' => 'ä', 'oe' => 'ö', 'ue' => 'ü');

    /**
     * {@inheritdoc}
     */
    public function stem($word)
    {
        if (preg_match('//u', $word) !== 1) {
            return $word;
        }

        $this->word = mb_strtolower($word, 'UTF-8');

        $this->prelude();

        //  R1 and R2 are first set up in the standard way
        $this->r1();
        $this->r2();

        // but then R1 is adjusted so that the region before it contains at least 3 letters.
        if ($this->r1Index < 3) {
            $this->r1Index = 3;
            $this->r1 = mb_substr($this->word, 3, null, 'UTF-8');
        }

        $this->step1();
        $this->step2();
        $this->step3();
        $this->step4();
        $this->finish();

        return $this->word;
    }

    /**
     * Prelude
     */
    private function prelude()
    {
        $letters = $this->letters($this->word);
        $length = count($letters);

        // put u and y between vowels into upper case (in one left-to-right pass)
        for ($i = 1; $i + 1 < $length; $i++) {
            if (($letters[$i] === 'u' || $letters[$i] === 'y')
                && isset($this->vowelSet[$letters[$i - 1]])
                && isset($this->vowelSet[$letters[$i + 1]])
            ) {
                $letters[$i] = strtoupper($letters[$i]);
            }
        }

        // then replace ß by ss, and ae, oe, ue by ä, ö, ü, but not the ue of que
        $word = '';
        for ($i = 0; $i < $length; $i++) {
            $letter = $letters[$i];
            $pair = $letter . (isset($letters[$i + 1]) ? $letters[$i + 1] : '');

            if ($letter === 'ß') {
                $word .= 'ss';
            } elseif (isset(self::$umlauts[$pair])) {
                $word .= self::$umlauts[$pair];
                $i++;
            } elseif ($pair === 'qu') {
                $word .= $pair;
                $i++;
            } else {
                $word .= $letter;
            }
        }

        $this->word = $word;
    }

    /**
     * Step 1
     */
    private function step1()
    {
        // Search for the longest among the following suffixes,
        //  (a) em   ern   er   erin   erinnen
        //  (b) e   en   es
        //  (c) s (preceded by a valid s-ending)
        //  (d) ln   lns
        $position = $this->search(array('erinnen', 'erin', 'ern', 'lns', 'em', 'en', 'er', 'es', 'ln', 'e', 's'));
        if ($position === false || !$this->inR1($position)) {
            return false;
        }

        $suffix = mb_substr($this->word, $position, null, 'UTF-8');
        $before = mb_substr($this->word, 0, $position, 'UTF-8');

        switch ($suffix) {
            // (a) delete if in R1 (but not the -em of -system)
            case 'em':
                if (!str_ends_with($before, 'syst')) {
                    $this->word = $before;
                }
                break;

            // (b) delete if in R1; if the ending is preceded by niss, delete the final s
            case 'e':
            case 'en':
            case 'es':
                $this->word = $before;
                if (str_ends_with($this->word, 'niss')) {
                    $this->word = mb_substr($this->word, 0, -1, 'UTF-8');
                }
                break;

            // (c) delete if in R1 and preceded by a valid s-ending
            case 's':
                if ($position > 0 && in_array(mb_substr($before, -1, 1, 'UTF-8'), self::$sEndings, true)) {
                    $this->word = $before;
                }
                break;

            // (d) replace with l if in R1
            case 'ln':
            case 'lns':
                $this->word = $before . 'l';
                break;

            default:
                $this->word = $before;
        }

        return true;
    }

    /**
     * Step 2
     */
    private function step2()
    {
        // Search for the longest among the following suffixes,
        //  (a) en   er   est
        //  (b) st (preceded by a valid st-ending, itself preceded by at least 3 letters)
        //  (c) et (preceded by a valid et-ending, not preceded by geordn, intern, plan, tick, tr)
        // and delete if in R1
        $position = $this->search(array('est', 'en', 'er', 'et', 'st'));
        if ($position === false || !$this->inR1($position)) {
            return false;
        }

        $suffix = mb_substr($this->word, $position, null, 'UTF-8');
        $before = mb_substr($this->word, 0, $position, 'UTF-8');
        $letter = $position > 0 ? mb_substr($before, -1, 1, 'UTF-8') : '';

        switch ($suffix) {
            case 'st':
                if (($position - 1) >= 3 && in_array($letter, self::$stEndings, true)) {
                    $this->word = $before;
                }
                break;

            case 'et':
                if (!in_array($letter, self::$etEndings, true)) {
                    break;
                }
                foreach (self::$etExceptions as $exception) {
                    if (str_ends_with($before, $exception)) {
                        break 2;
                    }
                }
                $this->word = $before;
                break;

            default:
                $this->word = $before;
        }

        return true;
    }

    /**
     * Step 3: d-suffixes
     */
    private function step3()
    {
        $position = $this->search(array('isch', 'lich', 'heit', 'keit', 'end', 'ung', 'ig', 'ik'));
        if ($position === false || !$this->inR2($position)) {
            return false;
        }

        $suffix = mb_substr($this->word, $position, null, 'UTF-8');
        $before = mb_substr($this->word, 0, $position, 'UTF-8');

        switch ($suffix) {
            // end   ung
            //      delete if in R2
            //      if preceded by ig, delete if in R2 and not preceded by e
            case 'end':
            case 'ung':
                $this->word = $before;
                if (($position2 = $this->search(array('ig'))) !== false
                    && $this->inR2($position2)
                    && !str_ends_with(mb_substr($this->word, 0, $position2, 'UTF-8'), 'e')
                ) {
                    $this->word = mb_substr($this->word, 0, $position2, 'UTF-8');
                }
                break;

            // ig   ik   isch
            //      delete if in R2 and not preceded by e
            case 'ig':
            case 'ik':
            case 'isch':
                if (!str_ends_with($before, 'e')) {
                    $this->word = $before;
                }
                break;

            // lich   heit
            //      delete if in R2
            //      if preceded by er or en, delete if in R1
            case 'lich':
            case 'heit':
                $this->word = $before;
                if (($position2 = $this->search(array('er', 'en'))) !== false && $this->inR1($position2)) {
                    $this->word = mb_substr($this->word, 0, $position2, 'UTF-8');
                }
                break;

            // keit
            //      delete if in R2
            //      if preceded by lich or ig, delete if in R2
            default:
                $this->word = $before;
                if (($position2 = $this->search(array('lich', 'ig'))) !== false && $this->inR2($position2)) {
                    $this->word = mb_substr($this->word, 0, $position2, 'UTF-8');
                }
        }

        return true;
    }

    /**
     * Step 4: apostrophes
     */
    private function step4()
    {
        // Search for the longest among the following suffixes,
        //      '   's   'sch
        // and delete if preceded by at least 2 letters
        $position = $this->search(array("'sch", "'s", "'"));
        if ($position !== false && $position >= 2) {
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
        }
    }

    /**
     * Finally
     */
    private function finish()
    {
        // turn U and Y back into lower case, and remove the umlaut accent from a, o and u.
        $this->word = str_replace(array('U', 'Y', 'ä', 'ü', 'ö'), array('u', 'y', 'a', 'u', 'o'), $this->word);
    }
}
