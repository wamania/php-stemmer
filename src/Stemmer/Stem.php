<?php

namespace Wamania\Snowball\Stemmer;

abstract class Stem implements Stemmer
{
    protected static $vowels = array('a', 'e', 'i', 'o', 'u', 'y');

    /**
     * helper, contains stringified list of vowels
     * @var string
     */
    protected $plainVowels;

    /**
     * The vowels of the language as array keys, for fast isset() lookups
     * @var array<string, int>
     */
    protected $vowelSet;

    /**
     * The word we are stemming
     * @var string
     */
    protected $word;

    /**
     * The original word, use to check if word has been modified
     * @var string
     */
    protected $originalWord;

    /**
     * RV value
     * @var string
     */
    protected $rv;

    /**
     * RV index (based on the beginning of the word)
     * @var integer
     */
    protected $rvIndex;

    /**
     * R1 value
     * @var string
     */
    protected $r1;

    /**
     * R1 index (based on the beginning of the word)
     * @var int
     */
    protected $r1Index;

    /**
     * R2 value
     * @var integer
     */
    protected $r2;

    /**
     * R2 index (based on the beginning of the word)
     * @var int
     */
    protected $r2Index;

    public function __construct()
    {
        $this->vowelSet = array_flip(static::$vowels);
        $this->plainVowels = implode('', static::$vowels);
    }

    protected function inRv($position)
    {
        return ($position >= $this->rvIndex);
    }

    protected function inR1($position)
    {
        return ($position >= $this->r1Index);
    }

    protected function inR2($position)
    {
        return ($position >= $this->r2Index);
    }

    protected function searchIfInRv($suffixes)
    {
        return $this->search($suffixes, $this->rvIndex);
    }

    protected function searchIfInR1($suffixes)
    {
        return $this->search($suffixes, $this->r1Index);
    }

    protected function searchIfInR2($suffixes)
    {
        return $this->search($suffixes, $this->r2Index);
    }

    protected function search($suffixes, $offset = 0)
    {
        $length = mb_strlen($this->word, 'UTF-8');
        if ($offset > $length) {
            return false;
        }
        foreach ($suffixes as $suffixe) {
            // byte-wise suffix check is safe for valid UTF-8
            if (str_ends_with($this->word, $suffixe)) {
                $position = $length - mb_strlen($suffixe, 'UTF-8');
                if ($position >= $offset) {
                    return $position;
                }
            }
        }

        return false;
    }

    /**
     * R1 is the region after the first non-vowel following a vowel, or the end of the word if there is no such non-vowel.
     */
    protected function r1()
    {
        list($this->r1Index, $this->r1) = $this->rx($this->word);
    }

    /**
     * R2 is the region after the first non-vowel following a vowel in R1, or the end of the word if there is no such non-vowel.
     */
    protected function r2()
    {
        list($index, $value) = $this->rx($this->r1);

        $this->r2 = $value;
        $this->r2Index = $this->r1Index + $index;
    }

    /**
     * Common function for R1 and R2
     * Search the region after the first non-vowel following a vowel in $word, or the end of the word if there is no such non-vowel.
     * R1 : $in = $this->word
     * R2 : $in = R1
     */
    protected function rx($in)
    {
        $letters = $this->letters($in);
        $length = count($letters);

        // defaults
        $value = '';
        $index = $length;

        // we search all vowels
        $vowels = array();
        for ($i=0; $i<$length; $i++) {
            $letter = $letters[$i];
            if (isset($this->vowelSet[$letter])) {
                $vowels[] = $i;
            }
        }

        // search the non-vowel following a vowel
        foreach ($vowels as $position) {
            $after = $position + 1;
            $letter = isset($letters[$after]) ? $letters[$after] : '';

            if (! isset($this->vowelSet[$letter])) {
                $index = $after + 1;
                $value = mb_substr($in, ($after+1), null, 'UTF-8');

                break;
            }
        }

        return array($index, $value);
    }

    /**
     * Used by spanish, italian, portuguese, etc (but not by french)
     *
     * If the second letter is a consonant, RV is the region after the next following vowel,
     * or if the first two letters are vowels, RV is the region after the next consonant,
     * and otherwise (consonant-vowel case) RV is the region after the third letter.
     * But RV is the end of the word if these positions cannot be found.
     */
    protected function rv()
    {
        $letters = $this->letters($this->word);
        $length = count($letters);

        $this->rv = '';
        $this->rvIndex = $length;

        if ($length < 3) {
            return true;
        }

        $first = $letters[0];
        $second = $letters[1];

        // If the second letter is a consonant, RV is the region after the next following vowel,
        if (!isset($this->vowelSet[$second])) {
            for ($i=2; $i<$length; $i++) {
                $letter = $letters[$i];
                if (isset($this->vowelSet[$letter])) {
                    $this->rvIndex = $i + 1;
                    $this->rv = mb_substr($this->word, ($i+1), null, 'UTF-8');
                    return true;
                }
            }
        }

        // or if the first two letters are vowels, RV is the region after the next consonant,
        if ( (isset($this->vowelSet[$first])) && (isset($this->vowelSet[$second])) ) {
            for ($i=2; $i<$length; $i++) {
                $letter = $letters[$i];
                if (! isset($this->vowelSet[$letter])) {
                    $this->rvIndex = $i + 1;
                    $this->rv = mb_substr($this->word, ($i+1), null, 'UTF-8');
                    return true;
                }
            }
        }

        // and otherwise (consonant-vowel case) RV is the region after the third letter.
        if ( (! isset($this->vowelSet[$first])) && (isset($this->vowelSet[$second])) ) {
            $this->rv = mb_substr($this->word, 3, null, 'UTF-8');
            $this->rvIndex = 3;
            return true;
        }
    }

    /**
     * Splits a word into its letters once, instead of calling mb_substr() for every position.
     *
     * @param string $word
     *
     * @return string[]
     */
    protected function letters($word)
    {
        if ($word === '') {
            return array();
        }

        return mb_str_split($word, 1, 'UTF-8');
    }
}
