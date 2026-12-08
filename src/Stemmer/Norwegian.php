<?php

namespace Wamania\Snowball\Stemmer;

/**
 * Norwegian stemmer.
 *
 * Port of the Snowball norwegian stemming algorithm (Snowball 3.1.0,
 * https://snowballstem.org/).
 *
 * The Snowball algorithms are licensed under the BSD 3-Clause license, see NOTICE.
 */
class Norwegian extends Stem
{
    /**
     * All norwegian vowels
     */
    protected static $vowels = array('a', 'e', 'ê', 'i', 'o', 'ò', 'ó', 'ô', 'u', 'y', 'æ', 'å', 'ø');

    /**
     * {@inheritdoc}
     */
    public function stem($word)
    {
        if (preg_match('//u', $word) !== 1) {
            return $word;
        }

        $this->word = mb_strtolower($word, 'UTF-8');

        // Words shorter than 3 letters are left unchanged.
        if (mb_strlen($this->word, 'UTF-8') < 3) {
            return $this->word;
        }

        $this->markRegions();

        $this->step1();
        $this->step2();
        $this->step3();

        // Remove trailing apostrophe.
        if (str_ends_with($this->word, "'")) {
            $this->word = mb_substr($this->word, 0, -1, 'UTF-8');
        }

        return $this->word;
    }

    /**
     * If there's an apostrophe, R1 starts after it (to handle acronym loanwords
     * such as "pc'en" and "ep'en"), otherwise R1 is defined in the same way as
     * in the German stemmer. Then R1 is adjusted so that the region before it
     * contains at least 3 letters.
     */
    private function markRegions()
    {
        $apostrophe = mb_strpos($this->word, "'", 0, 'UTF-8');
        if ($apostrophe !== false) {
            $this->r1Index = $apostrophe + 1;
        } else {
            $this->r1();
        }

        if ($this->r1Index < 3) {
            $this->r1Index = 3;
        }
        $this->r1 = mb_substr($this->word, $this->r1Index, null, 'UTF-8');
    }

    /**
     * Define a valid s-ending as one of
     * b   c   d   f   g   h   j   l   m   n   o   p   t   v   y   z,
     * or r not preceded by e,
     * or k not preceded by a vowel
     *
     * @param string $word the word without the final s
     * @return boolean
     */
    private function hasValidSEnding($word)
    {
        $lastLetter = mb_substr($word, -1, 1, 'UTF-8');
        if (in_array($lastLetter, array('b', 'c', 'd', 'f', 'g', 'h', 'j', 'l', 'm', 'n', 'o', 'p', 't', 'v', 'y', 'z'), true)) {
            return true;
        }

        $beforeLetter = mb_substr($word, -2, 1, 'UTF-8');
        if ($lastLetter === 'r') {
            return $beforeLetter !== 'e';
        }
        if ($lastLetter === 'k') {
            return $beforeLetter !== '' && !isset($this->vowelSet[$beforeLetter]);
        }

        return false;
    }

    /**
     * Step 1
     * Search for the longest among the following suffixes in R1, and perform the action indicated.
     */
    private function step1()
    {
        // a   e   ede   ande   ende   ane   ene   hetene   en   heten   ar   er   heter   as   es   edes   endes   enes   hetenes   ens   hetens   ets   et   het   ast
        //      delete
        // ers
        //      delete if not preceded by amm ast ind kap kk lt nk omm pp v øst
        //      (but do delete after giv hav skap)
        // s
        //      delete if preceded by a valid s-ending
        // erte   ert
        //      replace with er
        $position = $this->searchIfInR1(array(
            'hetenes', 'hetene', 'hetens', 'heten', 'heter', 'endes', 'ande', 'ende', 'enes', 'edes', 'erte',
            'ede', 'ane', 'ene', 'het', 'ers', 'ets', 'ast', 'ens', 'ert', 'en', 'ar', 'er', 'as', 'es', 'et',
            'a', 'e', 's'
        ));
        if ($position === false) {
            return false;
        }

        $suffix = mb_substr($this->word, $position, null, 'UTF-8');
        $stem = mb_substr($this->word, 0, $position, 'UTF-8');

        if ($suffix === 'erte' || $suffix === 'ert') {
            $this->word = $stem . 'er';
            return true;
        }

        if ($suffix === 'ers') {
            if (str_ends_with($stem, 'giv') || str_ends_with($stem, 'hav') || str_ends_with($stem, 'skap')) {
                $this->word = $stem;
                return true;
            }
            foreach (array('amm', 'ast', 'ind', 'kap', 'kk', 'lt', 'nk', 'omm', 'pp', 'v', 'øst') as $ending) {
                if (str_ends_with($stem, $ending)) {
                    return true;
                }
            }
            $this->word = $stem;
            return true;
        }

        if ($suffix === 's') {
            if ($this->hasValidSEnding($stem)) {
                $this->word = $stem;
            }
            return true;
        }

        $this->word = $stem;
        return true;
    }

    /**
     * Step 2
     * If the word ends dt or vt in R1, delete the t.
     */
    private function step2()
    {
        if ($this->searchIfInR1(array('dt', 'vt')) !== false) {
            $this->word = mb_substr($this->word, 0, -1, 'UTF-8');
        }
    }

    /**
     * Step 3:
     * Search for the longest among the following suffixes in R1, and if found, delete.
     */
    private function step3()
    {
        // leg   eleg   ig   eig   lig   elig   els   lov   elov   slov   hetslov
        if ( ($position = $this->searchIfInR1(array(
            'hetslov', 'eleg', 'elov', 'slov', 'elig', 'eig', 'lig', 'els', 'lov', 'leg', 'ig'
        ))) !== false) {
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
        }
    }
}
