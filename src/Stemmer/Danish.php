<?php

namespace Wamania\Snowball\Stemmer;

/**
 * Danish stemmer.
 *
 * Port of the Snowball danish stemming algorithm (Snowball 3.1.0,
 * https://snowballstem.org/).
 *
 * The Snowball algorithms are licensed under the BSD 3-Clause license, see NOTICE.
 */
class Danish extends Stem
{
    /**
     * All danish vowels
     */
    protected static $vowels = array('a', 'e', 'i', 'o', 'u', 'y', 'æ', 'å', 'ø');

    /**
     * Consonants which get undoubled in step 4
     * @var array<string, int>
     */
    private static $undoubleConsonants = array(
        'b' => 1, 'd' => 1, 'f' => 1, 'g' => 1, 'k' => 1, 'l' => 1, 'm' => 1,
        'n' => 1, 'p' => 1, 'r' => 1, 's' => 1, 't' => 1,
    );

    /**
     * {@inheritdoc}
     */
    public function stem($word): string
    {
        if (preg_match('//u', $word) !== 1) {
            return $word;
        }

        $this->word = mb_strtolower($word, 'UTF-8');

        // R2 is not used: R1 is defined in the same way as in the German stemmer,
        // except that it starts after an apostrophe if there is one,
        // then R1 is adjusted so that the region before it contains at least 3 letters.
        // Words of less than 3 letters are left unchanged.
        if (!$this->markRegions()) {
            return $this->word;
        }

        // Do each of steps 1, 2 3 and 4.
        $this->step1();
        $this->step2();
        $this->step3();
        $this->step4();

        // Remove a trailing apostrophe.
        if (str_ends_with($this->word, "'")) {
            $this->word = mb_substr($this->word, 0, -1, 'UTF-8');
        }

        return $this->word;
    }

    /**
     * If there's an apostrophe, R1 starts after it (to handle acronym loanwords such as "pc'en" and "ep'en").
     * Otherwise R1 is the region after the first non-vowel following a vowel, or the end of the word.
     * Then R1 is adjusted so that the region before it contains at least 3 letters.
     *
     * @return bool false if the word has less than 3 letters (it is not stemmed at all)
     */
    private function markRegions()
    {
        $letters = $this->letters($this->word);
        $length = count($letters);
        if ($length < 3) {
            return false;
        }

        $index = $length;
        $apostrophe = array_search("'", $letters, true);
        if ($apostrophe !== false) {
            $index = $apostrophe + 1;
        } else {
            $vowelFound = false;
            for ($i = 0; $i < $length; $i++) {
                $isVowel = isset($this->vowelSet[$letters[$i]]);
                if ($isVowel) {
                    $vowelFound = true;
                } elseif ($vowelFound) {
                    $index = $i + 1;
                    break;
                }
            }
        }

        if ($index < 3) {
            $index = 3;
        }

        $this->r1Index = $index;
        $this->r1 = mb_substr($this->word, $index, null, 'UTF-8');

        return true;
    }

    /**
     * Define a valid s-ending as one of
     * a   b   c   d   f   g   h   j   k   l   m   n   o   p   r   t   v   y   z   å   '
     *
     * @param string $word
     * @return boolean
     */
    private function hasValidSEnding($word)
    {
        $lastLetter = mb_substr($word, -1, 1, 'UTF-8');
        return in_array($lastLetter, array('a', 'b', 'c', 'd', 'f', 'g', 'h', 'j', 'k', 'l', 'm', 'n', 'o', 'p', 'r', 't', 'v', 'y', 'z', 'å', "'"), true);
    }

    /**
     * Step 1
     * Search for the longest among the following suffixes in R1, and perform the action indicated.
     */
    private function step1()
    {
        // hed   ethed   ered   e   erede   ende   erende   ene   erne   ere   en   heden   eren   er   heder   erer
        // heds   es   endes   erendes   enes   ernes   eres   ens   hedens   erens   ers   ets   erets   et   eret
        //      delete
        if ( ($position = $this->searchIfInR1(array(
            'erendes', 'erende', 'hedens', 'erede', 'ethed', 'heden', 'endes', 'erets', 'heder', 'ernes',
            'erens', 'ered', 'ende', 'erne', 'eres', 'eren', 'eret', 'erer', 'enes', 'heds',
            'ens', 'ene', 'ere', 'ers', 'ets', 'hed', 'es', 'et', 'er', 'en', 'e'
        ))) !== false) {
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
            return true;
        }

        // s
        //      delete if preceded by a valid s-ending
        if ( ($position = $this->searchIfInR1(array('s'))) !== false) {
            $word = mb_substr($this->word, 0, $position, 'UTF-8');
            if ($this->hasValidSEnding($word)) {
                $this->word = $word;
            }
            return true;
        }
    }

    /**
     * Step 2
     * Search for one of the following suffixes in R1, and if found delete the last letter.
     *      gd   dt   gt   kt
     */
    private function step2()
    {
        if ($this->searchIfInR1(array('gd', 'dt', 'gt', 'kt')) !== false) {
            $this->word = mb_substr($this->word, 0, -1, 'UTF-8');
        }
    }

    /**
     * Step 3:
     */
    private function step3()
    {
        // If the word ends igst, remove the final st.
        if ($this->search(array('igst')) !== false) {
            $this->word = mb_substr($this->word, 0, -2, 'UTF-8');
        }

        // Search for the longest among the following suffixes in R1, and perform the action indicated.
        //  ig   lig   elig   els
        //      delete, and then repeat step 2
        if ( ($position = $this->searchIfInR1(array('elig', 'lig', 'ig', 'els'))) !== false) {
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
            $this->step2();
            return true;
        }

        //  løst
        //      replace with løs
        if ($this->searchIfInR1(array('løst')) !== false) {
            $this->word = mb_substr($this->word, 0, -1, 'UTF-8');
        }
    }

    /**
     * Step 4: undouble
     * If the word ends with a double consonant in R1, where the consonant is one of
     *      b   d   f   g   k   l   m   n   p   r   s   t
     * remove one of the consonants.
     */
    private function step4()
    {
        $length = mb_strlen($this->word, 'UTF-8');
        if (!$this->inR1(($length-1))) {
            return false;
        }

        $lastLetter = mb_substr($this->word, -1, 1, 'UTF-8');
        if (!isset(self::$undoubleConsonants[$lastLetter])) {
            return false;
        }
        $beforeLastLetter = mb_substr($this->word, -2, 1, 'UTF-8');

        if ($lastLetter == $beforeLastLetter) {
            $this->word = mb_substr($this->word, 0, -1, 'UTF-8');
        }
        return true;
    }
}
