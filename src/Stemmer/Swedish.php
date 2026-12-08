<?php

namespace Wamania\Snowball\Stemmer;

/**
 * Swedish stemmer.
 *
 * Port of the Snowball swedish stemming algorithm (Snowball 3.1.0,
 * https://snowballstem.org/).
 *
 * The Snowball algorithms are licensed under the BSD 3-Clause license, see NOTICE.
 */
class Swedish extends Stem
{
    /**
     * All swedish vowels
     */
    protected static $vowels = array('a', 'e', 'i', 'o', 'u', 'y', 'ä', 'å', 'ö');

    /**
     * {@inheritdoc}
     */
    public function stem($word)
    {
        if (preg_match('//u', $word) !== 1) {
            return $word;
        }

        $this->word = mb_strtolower($word, 'UTF-8');

        // R2 is not used: R1 is defined in the same way as in the German stemmer
        $this->r1();

        // then R1 is adjusted so that the region before it contains at least 3 letters.
        if ($this->r1Index < 3) {
            $this->r1Index = 3;
            $this->r1 = mb_substr($this->word, 3, null, 'UTF-8');
        }

        // Do each of steps 1, 2 and 3.
        $this->step1();
        $this->step2();
        $this->step3();

        return $this->word;
    }

    /**
     * Define a valid s-ending as one of
     * b   c   d   f   g   h   j   k   l   m   n   o   p   r   t   v   y
     *
     * @param string $word
     * @return boolean
     */
    private function hasValidSEnding($word)
    {
        $lastLetter = mb_substr($word, -1, 1, 'UTF-8');
        return in_array($lastLetter, array('b', 'c', 'd', 'f', 'g', 'h', 'j', 'k', 'l', 'm', 'n', 'o', 'p', 'r', 't', 'v', 'y'), true);
    }

    /**
     * The et-condition, for an "et" ending right before $position:
     * the "et" is preceded by a non-vowel, which is preceded by a vowel, which is not
     * the first letter of the word,
     * and the part of the word before "et" does not end with one of
     * h   iet   uit   fab   cit   dit   alit   ilit   mit   nit   pit   rit   sit   tit   ivit   kvit
     * xit   kom   rak   pak   stak
     *
     * @param int $position
     * @return boolean
     */
    private function etCondition($position)
    {
        if ($position < 3) {
            return false;
        }

        $letters = $this->letters(mb_substr($this->word, $position - 2, 2, 'UTF-8'));
        if (isset($this->vowelSet[$letters[1]]) || !isset($this->vowelSet[$letters[0]])) {
            return false;
        }

        $before = mb_substr($this->word, 0, $position, 'UTF-8');
        foreach (array(
            'h', 'iet', 'uit', 'fab', 'cit', 'dit', 'alit', 'ilit', 'mit', 'nit', 'pit', 'rit', 'sit', 'tit',
            'ivit', 'kvit', 'xit', 'kom', 'rak', 'pak', 'stak'
        ) as $exception) {
            if (str_ends_with($before, $exception)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Step 1
     * Search for the longest among the following suffixes in R1, and perform the action indicated.
     */
    private function step1()
    {
        $position = $this->searchIfInR1(array(
            'heterna', 'hetens', 'ornas', 'andes', 'arnas', 'heter', 'ernas', 'anden', 'heten', 'andet', 'arens',
            'orna', 'arna', 'erna', 'aren', 'ande', 'ades', 'arne', 'erns', 'aste', 'ade', 'ern', 'het',
            'ast', 'are', 'ens', 'or', 'es', 'ad', 'en', 'at', 'ar', 'as', 'er', 'et', 'a', 'e', 's'
        ));
        if ($position === false) {
            return;
        }
        $suffix = mb_substr($this->word, $position, null, 'UTF-8');

        // s
        //      delete if preceded by et and the et-condition holds (also delete the et),
        //      or else delete if preceded by a valid s-ending
        if ($suffix === 's') {
            $before = mb_substr($this->word, 0, $position, 'UTF-8');
            if (str_ends_with($before, 'et') && $this->etCondition($position - 2)) {
                $this->word = mb_substr($this->word, 0, $position - 2, 'UTF-8');
            } elseif ($this->hasValidSEnding($before)) {
                $this->word = $before;
            }
            return;
        }

        // et
        //      delete if the et-condition holds
        if ($suffix === 'et') {
            if ($this->etCondition($position)) {
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
            }
            return;
        }

        // a   arna   erna   heterna   orna   ad   e   ade   ande   arne   are   aste   en   anden   aren   heten
        // ern   ar   er   heter   or   as   arnas   ernas   ornas   es   ades   andes   ens   arens   hetens
        // erns   at   andet   het   ast
        //      delete
        $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
    }

    /**
     * Step 2
     * Search for one of the following suffixes in R1, and if found delete the last letter.
     */
    private function step2()
    {
        // dd   gd   nn   dt   gt   kt   tt
        if ($this->searchIfInR1(array('dd', 'gd', 'nn', 'dt', 'gt', 'kt', 'tt')) !== false) {
            $this->word = mb_substr($this->word, 0, -1, 'UTF-8');
        }
    }

    /**
     * Step 3:
     * Search for the longest among the following suffixes in R1, and perform the action indicated.
     */
    private function step3()
    {
        $position = $this->searchIfInR1(array('fullt', 'lig', 'öst', 'els', 'ig'));
        if ($position === false) {
            return;
        }

        // öst
        //      replace with ös if preceded by one of  i   k   l   n   p   r   t   u   v
        if (str_ends_with($this->word, 'öst')) {
            if ($position > 0
                && in_array(mb_substr($this->word, $position - 1, 1, 'UTF-8'), array('i', 'k', 'l', 'n', 'p', 'r', 't', 'u', 'v'), true)
            ) {
                $this->word = mb_substr($this->word, 0, -1, 'UTF-8');
            }
            return;
        }

        // fullt
        //      replace with full
        if (str_ends_with($this->word, 'fullt')) {
            $this->word = mb_substr($this->word, 0, -1, 'UTF-8');
            return;
        }

        // lig   ig   els
        //      delete
        $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
    }
}
