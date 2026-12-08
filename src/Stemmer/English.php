<?php

namespace Wamania\Snowball\Stemmer;

/**
 * English stemmer.
 *
 * Port of the Snowball english stemming algorithm (Snowball 3.1.0,
 * https://snowballstem.org/).
 *
 * The Snowball algorithms are licensed under the BSD 3-Clause license, see NOTICE.
 */
class English extends Stem
{
    /**
     * All english vowels
     */
    protected static $vowels = array('a', 'e', 'i', 'o', 'u', 'y');

    protected static $doubles = array('bb', 'dd', 'ff', 'gg', 'mm', 'nn', 'pp', 'rr', 'tt');

    protected static $liEnding = array('c', 'd', 'e', 'g', 'h', 'k', 'm', 'n', 'r', 't');

    /**
     * Words stemmed by exception1 (an empty string leaves the word invariant)
     * @var array<string, string>
     */
    private static $exceptions1 = array(
        // special changes
        'skis'   => 'ski',
        'skies'  => 'sky',
        // special -LY cases
        'idly'   => 'idl',
        'gently' => 'gentl',
        'ugly'   => 'ugli',
        'early'  => 'earli',
        'only'   => 'onli',
        'singly' => 'singl',
        // invariant forms
        'sky'    => 'sky',
        'news'   => 'news',
        'howe'   => 'howe',
        // not plural forms
        'atlas'  => 'atlas',
        'cosmos' => 'cosmos',
        'bias'   => 'bias',
        'andes'  => 'andes',
    );

    /**
     * Prefixes after which R1 starts (instead of the usual R1 definition)
     * @var string[]
     */
    private static $regionPrefixes = array(
        'univers', 'commun', 'arsen', 'emerg', 'gener', 'inter', 'later', 'organ', 'past',
    );

    /**
     * Step 2: suffixes (longest first) and their replacement
     * @var array<string, string>
     */
    private static $step2Suffixes = array(
        'ational' => 'ate',
        'ization' => 'ize',
        'iveness' => 'ive',
        'fulness' => 'ful',
        'ousness' => 'ous',
        'tional'  => 'tion',
        'biliti'  => 'ble',
        'lessli'  => 'less',
        'entli'   => 'ent',
        'ation'   => 'ate',
        'alism'   => 'al',
        'aliti'   => 'al',
        'ousli'   => 'ous',
        'iviti'   => 'ive',
        'fulli'   => 'ful',
        'ogist'   => 'og',
        'enci'    => 'ence',
        'anci'    => 'ance',
        'abli'    => 'able',
        'izer'    => 'ize',
        'ator'    => 'ate',
        'alli'    => 'al',
        'bli'     => 'ble',
        'ogi'     => 'og',
        'li'      => '',
    );

    /**
     * Step 3: suffixes (longest first) and their replacement
     * @var array<string, string>
     */
    private static $step3Suffixes = array(
        'ational' => 'ate',
        'tional'  => 'tion',
        'alize'   => 'al',
        'icate'   => 'ic',
        'iciti'   => 'ic',
        'ative'   => '',
        'ical'    => 'ic',
        'ness'    => '',
        'ful'     => '',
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

        // exceptions
        if (isset(self::$exceptions1[$this->word])) {
            return self::$exceptions1[$this->word];
        }

        if (mb_strlen($this->word, 'UTF-8') < 3) {
            return $this->word;
        }

        $this->prelude();
        $this->markRegions();

        $this->step1a();
        $this->step1b();
        $this->step1c();
        $this->step2();
        $this->step3();
        $this->step4();
        $this->step5();
        $this->finish();

        return $this->word;
    }

    /**
     * Remove initial ', if present. Then set initial y, or y after a vowel, to Y
     */
    private function prelude()
    {
        if (str_starts_with($this->word, "'")) {
            $this->word = substr($this->word, 1);
        }

        $letters = $this->letters($this->word);
        $length = count($letters);

        if ($length > 0 && $letters[0] == 'y') {
            $letters[0] = 'Y';
        }
        for ($i = 1; $i < $length; $i++) {
            if ($letters[$i] == 'y' && isset($this->vowelSet[$letters[$i - 1]])) {
                $letters[$i] = 'Y';
            }
        }

        $this->word = implode('', $letters);
    }

    /**
     * R1 is the region after the first non-vowel following a vowel, or the end of the word.
     * If the word begins gener, commun, arsen, past, univers, later, emerg, organ or inter,
     * R1 is the region after it instead.
     * R2 is the region after the first non-vowel following a vowel in R1, or the end of the word.
     */
    private function markRegions()
    {
        $letters = $this->letters($this->word);
        $length = count($letters);

        $this->r1Index = $length;
        $this->r2Index = $length;

        $p1 = null;
        foreach (self::$regionPrefixes as $prefix) {
            if (str_starts_with($this->word, $prefix)) {
                $p1 = strlen($prefix);
                break;
            }
        }
        if ($p1 === null) {
            $p1 = $this->regionAfter($letters, 0);
            if ($p1 === null) {
                return;
            }
        }
        $this->r1Index = $p1;

        $p2 = $this->regionAfter($letters, $p1);
        if ($p2 !== null) {
            $this->r2Index = $p2;
        }
    }

    /**
     * Position after the first non-vowel following a vowel, starting at $start (null if there is none)
     *
     * @param string[] $letters
     * @param int $start
     *
     * @return int|null
     */
    private function regionAfter(array $letters, $start)
    {
        $length = count($letters);

        for ($i = $start; $i < $length; $i++) {
            if (isset($this->vowelSet[$letters[$i]])) {
                for ($j = $i + 1; $j < $length; $j++) {
                    if (!isset($this->vowelSet[$letters[$j]])) {
                        return $j + 1;
                    }
                }

                return null;
            }
        }

        return null;
    }

    /**
     * Step 1a
     * '   's   's'
     *      remove (if present)
     * Then search for the longest among the following suffixes, and perform the action indicated.
     * sses
     *      replace by ss
     * ied+   ies*
     *      replace by i if preceded by more than one letter, otherwise by ie (so ties -> tie, cries -> cri)
     * s
     *      delete if the preceding word part contains a vowel not immediately before the s
     *      (so gas and this retain the s, gaps and kiwis lose it)
     * us+   ss
     *      do nothing
     */
    private function step1a()
    {
        if (($position = $this->search(array("'s'", "'s", "'"))) !== false) {
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
        }

        if (($position = $this->search(array('sses', 'ied', 'ies', 'ss', 'us', 's'))) === false) {
            return;
        }
        $suffix = mb_substr($this->word, $position, null, 'UTF-8');
        $before = mb_substr($this->word, 0, $position, 'UTF-8');

        switch ($suffix) {
            case 'sses':
                $this->word = $before . 'ss';
                break;

            case 'ied':
            case 'ies':
                $this->word = $before . ($position > 1 ? 'i' : 'ie');
                break;

            case 's':
                if ($this->containsVowel(mb_substr($before, 0, -1, 'UTF-8'))) {
                    $this->word = $before;
                }
                break;
        }
    }

    /**
     * Step 1b
     * Search for the longest among the following suffixes, and perform the action indicated.
     * eed   eedly
     *      replace by ee if in R1 (but leave proceed, exceed and succeed (and -ly forms) unchanged)
     * ing
     *      if the word is a non-vowel followed by y and ing, replace ying by ie (dying -> die),
     *      if the word is inning, outing, canning, herring, earring or evening, leave it unchanged,
     *      otherwise handle it like ed
     * ed   edly   ingly   ing
     *      delete if the preceding word part contains a vowel, and after the deletion:
     *      if the word ends at, bl or iz add e (so luxuriat -> luxuriate), or
     *      if the word ends with a double (bb dd ff gg mm nn pp rr tt) remove the last letter
     *      (so hopp -> hop), unless the word is a, e or o followed by the double (so add, egg, off stay), or
     *      if the word is short (ends in a short syllable and R1 is empty), add e (so hop -> hope)
     */
    private function step1b()
    {
        if (($position = $this->search(array('eedly', 'ingly', 'edly', 'eed', 'ing', 'ed'))) === false) {
            return;
        }
        $suffix = mb_substr($this->word, $position, null, 'UTF-8');
        $before = mb_substr($this->word, 0, $position, 'UTF-8');

        if ($suffix == 'eed' || $suffix == 'eedly') {
            if ($this->inR1($position) && !in_array($before, array('proc', 'exc', 'succ'), true)) {
                $this->word = $before . 'ee';
            }
            return;
        }

        if ($suffix == 'ing') {
            // dying -> die, lying -> lie, tying -> tie, vying -> vie
            $letters = $this->letters($before);
            if (count($letters) == 2 && $letters[1] == 'y' && !isset($this->vowelSet[$letters[0]])) {
                $this->word = $letters[0] . 'ie';
                return;
            }

            // Leave inning, outing, etc alone.
            if (in_array($before, array('inn', 'out', 'cann', 'herr', 'earr', 'even'), true)) {
                return;
            }
        }

        if (!$this->containsVowel($before)) {
            return;
        }
        $this->word = $before;

        if ($this->search(array('at', 'bl', 'iz')) !== false) {
            $this->word .= 'e';

        } elseif (($position2 = $this->search(self::$doubles)) !== false) {
            $first = mb_substr($this->word, 0, 1, 'UTF-8');
            if ($position2 != 1 || !in_array($first, array('a', 'e', 'o'), true)) {
                $this->word = mb_substr($this->word, 0, ($position2 + 1), 'UTF-8');
            }

        } elseif ($this->isShort()) {
            $this->word .= 'e';
        }
    }

    /**
     * Step 1c
     * replace suffix y or Y by i if preceded by a non-vowel
     * which is not the first letter of the word (so cry -> cri, by -> by, say -> say)
     */
    private function step1c()
    {
        if (($position = $this->search(array('y', 'Y'))) === false || $position < 2) {
            return;
        }

        $letter = mb_substr($this->word, $position - 1, 1, 'UTF-8');
        if (!isset($this->vowelSet[$letter])) {
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8') . 'i';
        }
    }

    /**
     * Step 2
     * Search for the longest among the following suffixes, and, if found and in R1, perform the action indicated.
     * tional: replace by tion
     * enci: replace by ence
     * anci: replace by ance
     * abli: replace by able
     * entli: replace by ent
     * izer   ization: replace by ize
     * ational   ation   ator: replace by ate
     * alism   aliti   alli: replace by al
     * fulness: replace by ful
     * ousli   ousness: replace by ous
     * iveness   iviti: replace by ive
     * biliti   bli+: replace by ble
     * ogist: replace by og
     * ogi+: replace by og if preceded by l
     * fulli+: replace by ful
     * lessli+: replace by less
     * li+: delete if preceded by a valid li-ending
     */
    private function step2()
    {
        if (($position = $this->search(array_keys(self::$step2Suffixes))) === false || !$this->inR1($position)) {
            return;
        }
        $suffix = mb_substr($this->word, $position, null, 'UTF-8');
        $before = mb_substr($this->word, 0, $position, 'UTF-8');
        $letter = mb_substr($before, -1, 1, 'UTF-8');

        if ($suffix == 'ogi' && $letter != 'l') {
            return;
        }
        if ($suffix == 'li' && !in_array($letter, self::$liEnding, true)) {
            return;
        }

        $this->word = $before . self::$step2Suffixes[$suffix];
    }

    /**
     * Step 3
     * Search for the longest among the following suffixes, and, if found and in R1, perform the action indicated.
     * tional+: replace by tion
     * ational+: replace by ate
     * alize: replace by al
     * icate   iciti   ical: replace by ic
     * ful   ness: delete
     * ative*: delete if in R2
     */
    private function step3()
    {
        if (($position = $this->search(array_keys(self::$step3Suffixes))) === false || !$this->inR1($position)) {
            return;
        }
        $suffix = mb_substr($this->word, $position, null, 'UTF-8');

        if ($suffix == 'ative' && !$this->inR2($position)) {
            return;
        }

        $this->word = mb_substr($this->word, 0, $position, 'UTF-8') . self::$step3Suffixes[$suffix];
    }

    /**
     * Step 4
     * Search for the longest among the following suffixes, and, if found and in R2, perform the action indicated.
     * al   ance   ence   er   ic   able   ible   ant   ement   ment   ent   ism   ate   iti   ous   ive   ize
     *      delete
     * ion
     *      delete if preceded by s or t
     */
    private function step4()
    {
        $position = $this->search(array(
            'ement', 'ance', 'ence', 'able', 'ible', 'ment', 'ant', 'ent', 'ism',
            'ate', 'iti', 'ous', 'ive', 'ize', 'ion', 'al', 'er', 'ic'));

        if ($position === false || !$this->inR2($position)) {
            return;
        }

        if (str_ends_with($this->word, 'ion')) {
            $letter = mb_substr($this->word, $position - 1, 1, 'UTF-8');
            if ($letter != 's' && $letter != 't') {
                return;
            }
        }

        $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
    }

    /**
     * Step 5
     * Search for the following suffixes, and, if found, perform the action indicated.
     * e
     *      delete if in R2, or in R1 and not preceded by a short syllable
     * l
     *      delete if in R2 and preceded by l
     */
    private function step5()
    {
        if (($position = $this->search(array('e', 'l'))) === false) {
            return;
        }
        $before = mb_substr($this->word, 0, $position, 'UTF-8');

        if (str_ends_with($this->word, 'e')) {
            if ($this->inR2($position) || ($this->inR1($position) && !$this->endsWithShortSyllable($before))) {
                $this->word = $before;
            }
            return;
        }

        if ($this->inR2($position) && str_ends_with($before, 'l')) {
            $this->word = $before;
        }
    }

    /**
     * Finally, turn any remaining Y letters in the word back into lower case.
     */
    private function finish()
    {
        $this->word = str_replace('Y', 'y', $this->word);
    }

    /**
     * @param string $string
     *
     * @return bool
     */
    private function containsVowel($string)
    {
        foreach ($this->letters($string) as $letter) {
            if (isset($this->vowelSet[$letter])) {
                return true;
            }
        }

        return false;
    }

    /**
     * A word is called short if it ends in a short syllable, and if R1 is null.
     *
     * @return bool
     */
    private function isShort()
    {
        return mb_strlen($this->word, 'UTF-8') == $this->r1Index && $this->endsWithShortSyllable($this->word);
    }

    /**
     * Define a short syllable in a word as either (a) a vowel followed by a non-vowel other than w, x or Y
     * and preceded by a non-vowel, or (b) a vowel at the beginning of the word followed by a non-vowel,
     * or (c) past.
     *
     * So rap, trap, entrap end with a short syllable, and ow, on, at are classed as short syllables.
     * But uproot, bestow, disturb do not end with a short syllable.
     *
     * @param string $string
     *
     * @return bool
     */
    private function endsWithShortSyllable($string)
    {
        $letters = $this->letters($string);
        $length = count($letters);

        if ($length < 2 || isset($this->vowelSet[$letters[$length - 1]]) || !isset($this->vowelSet[$letters[$length - 2]])) {
            return str_ends_with($string, 'past');
        }

        // (b)
        if ($length == 2) {
            return true;
        }

        // (a)
        if (!isset($this->vowelSet[$letters[$length - 3]])
            && !in_array($letters[$length - 1], array('w', 'x', 'Y'), true)) {
            return true;
        }

        return str_ends_with($string, 'past');
    }
}
