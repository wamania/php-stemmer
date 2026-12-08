<?php

namespace Wamania\Snowball\Stemmer;

/**
 * Sesotho stemmer.
 *
 * Port of the Snowball sesotho stemming algorithm (Snowball 3.1.0,
 * https://snowballstem.org/), by Kamohelo Lebjane.
 *
 * The Snowball algorithms are licensed under the BSD 3-Clause license, see NOTICE.
 */
class Sesotho extends Stem
{
    /**
     * All sesotho vowels
     */
    protected static $vowels = array('a', 'e', 'i', 'o', 'u');

    /**
     * {@inheritdoc}
     */
    public function stem($word)
    {
        if (preg_match('//u', $word) !== 1) {
            return $word;
        }

        $this->word = mb_strtolower($word, 'UTF-8');

        // The word is not stemmed if it contains no vowel or is shorter than 2 characters.
        $pV = $this->markRegions();
        if ($pV === false) {
            return $this->word;
        }

        $this->removeNominalSuffixes($pV);
        $this->removeVerbSuffixes($pV);
        $this->removeNounPrefixes();

        return $this->word;
    }

    /**
     * pV is the position after the first vowel, but at least 2 characters into the word.
     *
     * @return int|false pV, or false if the word contains no vowel or is shorter than 2 characters
     */
    private function markRegions()
    {
        $letters = $this->letters($this->word);
        $length = count($letters);

        for ($i = 0; $i < $length; $i++) {
            if (isset($this->vowelSet[$letters[$i]])) {
                if ($length < 2) {
                    return false;
                }

                return max($i + 1, 2);
            }
        }

        return false;
    }

    /**
     * Nominal suffixes, searched in the region after pV
     * nyana   ana   ano   oa   i
     *      delete
     *
     * @param int $pV
     */
    private function removeNominalSuffixes($pV)
    {
        if (($position = $this->search(array('nyana', 'ana', 'ano', 'oa', 'i'), $pV)) !== false) {
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
        }
    }

    /**
     * Verb suffixes, searched in the region after pV
     * ile   isa   etse   ela   ang   ong   eng   wa   a
     *      delete
     *
     * @param int $pV
     */
    private function removeVerbSuffixes($pV)
    {
        if (($position = $this->search(array('etse', 'ile', 'isa', 'ela', 'ang', 'ong', 'eng', 'wa', 'a'), $pV)) !== false) {
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
        }
    }

    /**
     * Noun class prefixes, at the beginning of the word
     * mo   ba   me   le   ma   se   boi   li
     *      delete if at least two characters follow and one of them is a vowel
     */
    private function removeNounPrefixes()
    {
        foreach (array('boi', 'mo', 'ba', 'me', 'le', 'ma', 'se', 'li') as $prefix) {
            if (str_starts_with($this->word, $prefix)) {
                $rest = substr($this->word, strlen($prefix));
                if (mb_strlen($rest, 'UTF-8') >= 2 && strpbrk($rest, $this->plainVowels) !== false) {
                    $this->word = $rest;
                }

                return;
            }
        }
    }
}
