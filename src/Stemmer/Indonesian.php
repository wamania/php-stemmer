<?php

namespace Wamania\Snowball\Stemmer;

/**
 * Indonesian stemmer.
 *
 * Port of the Snowball indonesian stemming algorithm (Snowball 3.1.0,
 * https://snowballstem.org/), an implementation of the "Porter Stemmer for
 * Bahasa Indonesia" from
 * http://www.illc.uva.nl/Research/Publications/Reports/MoL-2003-02.text.pdf
 *
 * The Snowball algorithms are licensed under the BSD 3-Clause license, see NOTICE.
 */
class Indonesian extends Stem
{
    /**
     * All indonesian vowels
     */
    protected static $vowels = array('a', 'e', 'i', 'o', 'u');

    /**
     * Type of the prefix removed:
     * 0 other/none, 1 'di', 'meng' or 'ter', 2 'per', 3 'ke' or 'peng', 4 'ber'
     * @var int
     */
    private $prefix;

    /**
     * {@inheritdoc}
     */
    public function stem($word)
    {
        if (preg_match('//u', $word) !== 1) {
            return $word;
        }

        $this->word = mb_strtolower($word, 'UTF-8');

        // The measure is the number of vowels in the word. It is counted initially and
        // decremented each time a prefix or suffix (all containing exactly one vowel) is removed.
        $measure = $this->countVowels();
        if ($measure <= 2) {
            return $this->word;
        }
        $this->prefix = 0;

        if ($this->removeParticle()) {
            $measure--;
        }
        if ($measure <= 2) {
            return $this->word;
        }
        if ($this->removePossessivePronoun()) {
            $measure--;
        }
        if ($measure <= 2) {
            return $this->word;
        }

        // test (
        //     remove_first_order_prefix
        //     do (
        //         test ($measure > 2 backwards remove_suffix)
        //         $measure > 2 remove_second_order_prefix
        //     )
        // ) or (
        //     do remove_second_order_prefix
        //     do ($measure > 2 backwards remove_suffix)
        // )
        $cursor = $this->removeFirstOrderPrefix();
        if ($cursor !== false) {
            $measure--;
            if ($measure > 2 && $this->removeSuffix($cursor)) {
                $measure--;
                if ($measure > 2) {
                    $this->removeSecondOrderPrefix($cursor);
                }
            }
        } else {
            if ($this->removeSecondOrderPrefix(0)) {
                $measure--;
            }
            if ($measure > 2) {
                $this->removeSuffix(0);
            }
        }

        return $this->word;
    }

    /**
     * The paper defines measure as the number of vowels in the word.
     *
     * @return int
     */
    private function countVowels()
    {
        $measure = 0;
        foreach ($this->letters($this->word) as $letter) {
            if (isset($this->vowelSet[$letter])) {
                $measure++;
            }
        }

        return $measure;
    }

    /**
     * Particles
     * kah   lah   pun
     *      delete
     *
     * @return bool
     */
    private function removeParticle()
    {
        if (($position = $this->search(array('kah', 'lah', 'pun'))) === false) {
            return false;
        }
        $this->word = mb_substr($this->word, 0, $position, 'UTF-8');

        return true;
    }

    /**
     * Possessive pronouns
     * nya   ku   mu
     *      delete
     *
     * @return bool
     */
    private function removePossessivePronoun()
    {
        if (($position = $this->search(array('nya', 'ku', 'mu'))) === false) {
            return false;
        }
        $this->word = mb_substr($this->word, 0, $position, 'UTF-8');

        return true;
    }

    /**
     * Derivational suffixes, searched after $offset (the end of the removed first order prefix)
     * an
     *      delete 'kan' if the prefix is not 'ke', 'peng' or 'per',
     *      otherwise delete 'an' if the prefix is not 'di', 'meng' or 'ter'
     * i
     *      delete if the prefix is not 'ke', 'peng' or 'ber' and not preceded by 's'
     *
     * @param int $offset
     * @return bool
     */
    private function removeSuffix($offset)
    {
        if (($position = $this->search(array('an'), $offset)) !== false) {
            if ($this->prefix !== 3 && $this->prefix !== 2 && $this->precededBy($position, 'k', $offset)) {
                $position--;
            } elseif ($this->prefix === 1) {
                return false;
            }
        } elseif (($position = $this->search(array('i'), $offset)) !== false) {
            if ($this->prefix > 2 || $this->precededBy($position, 's', $offset)) {
                return false;
            }
        } else {
            return false;
        }

        $this->word = mb_substr($this->word, 0, $position, 'UTF-8');

        return true;
    }

    /**
     * First order prefixes
     * di   meng   me   ter
     *      delete, prefix = 1
     * men
     *      replace 'meny' with 's' if followed by a vowel, else delete 'men', prefix = 1
     * ke   peng
     *      delete, prefix = 3
     * pen
     *      replace 'peny' with 's' if followed by a vowel, else delete 'pen', prefix = 3
     * mem
     *      replace with 'p' if followed by a vowel, else delete, prefix = 1
     * pem
     *      replace with 'p' if followed by a vowel, else delete, prefix = 3
     *
     * @return int|false the position where the second order prefix is searched, false if no prefix found
     */
    private function removeFirstOrderPrefix()
    {
        $prefix = null;
        foreach (array('meng', 'peng', 'mem', 'men', 'pem', 'pen', 'ter', 'di', 'ke', 'me') as $candidate) {
            if (str_starts_with($this->word, $candidate)) {
                $prefix = $candidate;
                break;
            }
        }
        if ($prefix === null) {
            return false;
        }

        $this->prefix = in_array($prefix, array('ke', 'peng', 'pen', 'pem'), true) ? 3 : 1;

        $rest = mb_substr($this->word, mb_strlen($prefix, 'UTF-8'), null, 'UTF-8');
        $next = mb_substr($rest, 0, 1, 'UTF-8');

        if ($prefix === 'men' || $prefix === 'pen') {
            if ($next === 'y' && isset($this->vowelSet[mb_substr($rest, 1, 1, 'UTF-8')])) {
                $this->word = 's'.mb_substr($rest, 1, null, 'UTF-8');
                return 1;
            }
        } elseif ($prefix === 'mem' || $prefix === 'pem') {
            if (isset($this->vowelSet[$next])) {
                $this->word = 'p'.$rest;
                return 1;
            }
        }

        $this->word = $rest;

        return 0;
    }

    /**
     * Second order prefixes, searched at $cursor
     * per
     *      delete, prefix = 2
     * pel
     *      delete if followed by 'ajar'
     * pe
     *      delete, prefix = 2
     * ber
     *      delete, prefix = 4
     * bel
     *      delete if followed by 'ajar', prefix = 4
     * be
     *      delete if followed by a non-vowel and 'er', prefix = 4
     *
     * @param int $cursor
     * @return bool
     */
    private function removeSecondOrderPrefix($cursor)
    {
        $rest = mb_substr($this->word, $cursor, null, 'UTF-8');
        $third = mb_substr($rest, 2, 1, 'UTF-8');

        if (str_starts_with($rest, 'pe')) {
            if ($third === 'r') {
                $length = 3;
                $this->prefix = 2;
            } elseif ($third === 'l' && mb_substr($rest, 3, 4, 'UTF-8') === 'ajar') {
                $length = 3;
            } else {
                $length = 2;
                $this->prefix = 2;
            }
        } elseif (str_starts_with($rest, 'be')) {
            if ($third === 'r' || ($third === 'l' && mb_substr($rest, 3, 4, 'UTF-8') === 'ajar')) {
                $length = 3;
            } elseif ($third !== '' && !isset($this->vowelSet[$third]) && mb_substr($rest, 3, 2, 'UTF-8') === 'er') {
                $length = 2;
            } else {
                return false;
            }
            $this->prefix = 4;
        } else {
            return false;
        }

        $this->word = mb_substr($this->word, 0, $cursor, 'UTF-8').mb_substr($rest, $length, null, 'UTF-8');

        return true;
    }

    /**
     * Checks that the letter before $position is $letter and lies after $offset
     *
     * @param int $position
     * @param string $letter
     * @param int $offset
     * @return bool
     */
    private function precededBy($position, $letter, $offset)
    {
        return ($position - 1 >= $offset) && (mb_substr($this->word, $position - 1, 1, 'UTF-8') === $letter);
    }
}
