<?php

namespace Wamania\Snowball\Stemmer;

/**
 * Esperanto stemmer.
 *
 * Port of the Snowball esperanto stemming algorithm (Snowball 3.1.0,
 * https://snowballstem.org/).
 *
 * The Snowball algorithms are licensed under the BSD 3-Clause license, see NOTICE.
 */
class Esperanto extends Stem
{
    /**
     * All esperanto vowels
     */
    protected static $vowels = array('a', 'e', 'i', 'o', 'u');

    /**
     * x-system spellings and their letters
     * @var array<string, string>
     */
    private static $xSystem = array(
        'cx' => 'ĉ', 'gx' => 'ĝ', 'hx' => 'ĥ', 'jx' => 'ĵ', 'sx' => 'ŝ', 'ux' => 'ŭ',
    );

    /**
     * Accented vowels (only used in foreign words) and their unaccented vowel
     * @var array<string, string>
     */
    private static $accented = array(
        'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u',
    );

    /**
     * Letters that do not exist in esperanto
     * @var array<string, bool>
     */
    private static $foreignLetters = array('q' => true, 'w' => true, 'x' => true, 'y' => true);

    /**
     * All lists below are sorted longest first, so that the first match is the longest one.
     * @var string[]
     */
    private static $pronouns = array(
        'malŝi', 'iŝi', 'ŝli', 'ili', 'ivi', 'oni',
        'ci', 'gi', 'ĝi', 'hi', 'li', 'mi', 'ni', 'ri', 'si', 'ŝi', 'vi',
    );

    /**
     * @var string[]
     */
    private static $elidedAu = array(
        'antaŭhier', 'postmorg', 'tutĉirk', 'malbald', 'anstat',
        'almen', 'ankor', 'kontr', 'malgr', 'presk',
        'bald', 'ĉirk', 'apen', 'hier', 'hodi', 'kvaz', 'morg',
        'adi', 'amb', 'ank',
    );

    /**
     * @var string[]
     */
    private static $uninflected = array(
        'dirlididi', 'haleluja',
        'hosana', 'malkaj', 'malpli', 'maltra', 'maltre', 'maltro', 'malĉi',
        'disde', 'minus', 'tamen',
        'amen', 'ekde', 'elde', 'haha', 'hola', 'hura', 'ĥaĥa',
        'aha', 'ehe', 'muu', 'oho', 'uhu',
    );

    /**
     * @var string[]
     */
    private static $correlativePrefixes = array('kelk', 'mult', 'samt', 'nen', 'ĉ', 'k', 't');

    /**
     * @var string[]
     */
    private static $standardSuffixes = array(
        'ajn', 'ojn',
        'aj', 'an', 'as', 'en', 'is', 'jn', 'oj', 'on', 'os', 'us',
        'a', 'e', 'i', 'j', 'n', 'o', 'u',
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

        // test canonical_form
        if (!$this->canonicalForm()) {
            return $this->word;
        }

        // do initial_apostrophe
        $this->initialApostrophe();

        // backwards (
        //     not pronoun
        //     do final_apostrophe
        //     not correlative
        //     not uninflected
        //     not merged_numeral
        //     not ujn_suffix
        //     test long_word
        //     standard_suffix
        // )
        if ($this->pronoun()) {
            return $this->word;
        }

        $this->finalApostrophe();

        if ($this->correlative()) {
            return $this->word;
        }

        if ($this->uninflected()) {
            return $this->word;
        }

        if ($this->mergedNumeral()) {
            return $this->word;
        }

        if ($this->ujnSuffix()) {
            return $this->word;
        }

        if (!$this->longWord()) {
            return $this->word;
        }

        $this->standardSuffix();

        return $this->word;
    }

    /**
     * canonical_form
     * Scan the word from left to right:
     * cx   gx   hx   jx   sx   ux
     *      replace with ĉ   ĝ   ĥ   ĵ   ŝ   ŭ
     * á   é   í   ó   ú
     *      replace with a   e   i   o   u   and set foreign
     * q   w   x   y
     *      set foreign
     * -
     *      unset foreign
     * Fails (the word is left as it is now) if foreign is set at the end.
     *
     * @return bool
     */
    private function canonicalForm()
    {
        $letters = $this->letters($this->word);
        $length = count($letters);
        $foreign = false;
        $word = '';

        for ($i = 0; $i < $length; $i++) {
            $letter = $letters[$i];
            if ($i + 1 < $length && $letters[$i + 1] === 'x' && isset(self::$xSystem[$letter.'x'])) {
                $word .= self::$xSystem[$letter.'x'];
                $i++;
            } elseif (isset(self::$accented[$letter])) {
                $word .= self::$accented[$letter];
                $foreign = true;
            } else {
                if (isset(self::$foreignLetters[$letter])) {
                    $foreign = true;
                } elseif ($letter === '-') {
                    $foreign = false;
                }
                $word .= $letter;
            }
        }

        $this->word = $word;

        return !$foreign;
    }

    /**
     * initial_apostrophe
     * 'st followed by as   i   is   os   u   us   and nothing else:
     *      replace the apostrophe with e
     */
    private function initialApostrophe()
    {
        if (str_starts_with($this->word, "'st")
            && in_array(substr($this->word, 3), array('as', 'i', 'is', 'os', 'u', 'us'), true)) {
            $this->word = 'e'.substr($this->word, 1);
        }
    }

    /**
     * pronoun
     * ci   gi   ĝi   hi   ili   iŝi   ivi   li   malŝi   mi   ni   oni   ri   si   ŝi   ŝli   vi
     * optionally followed by n, at the start of the word or after a hyphen:
     *      delete the n
     *
     * @return bool
     */
    private function pronoun()
    {
        $word = $this->removeEnding($this->word, 'n');

        if (!$this->endsWithWord($word, self::$pronouns)) {
            return false;
        }

        $this->word = $word;

        return true;
    }

    /**
     * final_apostrophe
     * If the word ends with an apostrophe:
     * l'
     *      replace with la (if this is the whole word)
     * un'
     *      replace with unu (if this is the whole word)
     * adi   almen   amb   ank   ankor   anstat   antaŭhier   apen   bald   ĉirk   hier   hodi   kontr
     * kvaz   malbald   malgr   morg   postmorg   presk   tutĉirk   followed by '
     *      replace the apostrophe with aŭ (at the start of the word or after a hyphen)
     * otherwise
     *      replace the apostrophe with o
     */
    private function finalApostrophe()
    {
        if (!str_ends_with($this->word, "'")) {
            return;
        }

        $word = substr($this->word, 0, -1);

        if ($word === 'l') {
            $this->word = 'la';
        } elseif ($word === 'un') {
            $this->word = 'unu';
        } elseif ($this->endsWithWord($word, self::$elidedAu)) {
            $this->word = $word.'aŭ';
        } else {
            $this->word = $word.'o';
        }
    }

    /**
     * correlative
     * e (optionally followed by n), or a   o   u (optionally followed by j, n or jn),
     * preceded by i, optionally preceded by ĉ   k   kelk   mult   nen   samt   t,
     * at the start of the word or after a hyphen:
     *      delete the n, j or jn
     *
     * @return bool
     */
    private function correlative()
    {
        // ((try 'n'] 'e') or (try 'n' try 'j'] aou))
        $word = $this->removeEnding($this->word, 'n');
        if (!str_ends_with($word, 'e')) {
            $word = $this->removeEnding($this->removeEnding($this->word, 'n'), 'j');
            if (!str_ends_with($word, 'a') && !str_ends_with($word, 'o') && !str_ends_with($word, 'u')) {
                return false;
            }
        }

        // 'i'
        $rest = substr($word, 0, -1);
        if (!str_ends_with($rest, 'i')) {
            return false;
        }
        $rest = substr($rest, 0, -1);

        // try among('ĉ' 'k' 'kelk' 'mult' 'nen' 'samt' 't')
        foreach (self::$correlativePrefixes as $prefix) {
            if (str_ends_with($rest, $prefix)) {
                $rest = substr($rest, 0, -strlen($prefix));
                break;
            }
        }

        // (atlimit or '-')
        if ($rest !== '' && !str_ends_with($rest, '-')) {
            return false;
        }

        $this->word = $word;

        return true;
    }

    /**
     * uninflected
     * aha   amen   dirlididi   disde   ehe   ekde   elde   haha   haleluja   hola   hosana   hura
     * ĥaĥa   malĉi   malkaj   malpli   maltra   maltre   maltro   minus   muu   oho   tamen   uhu
     * at the start of the word or after a hyphen:
     *      leave the word unchanged
     *
     * @return bool
     */
    private function uninflected()
    {
        return $this->endsWithWord($this->word, self::$uninflected);
    }

    /**
     * merged_numeral
     * cent   dek   followed by du   tri   unu:
     *      leave the word unchanged
     *
     * @return bool
     */
    private function mergedNumeral()
    {
        foreach (array('tri', 'unu', 'du') as $unit) {
            if (str_ends_with($this->word, $unit)) {
                $rest = substr($this->word, 0, -strlen($unit));

                return str_ends_with($rest, 'cent') || str_ends_with($rest, 'dek');
            }
        }

        return false;
    }

    /**
     * ujn_suffix
     * aliu   unu   optionally followed by j, n or jn, at the start of the word or after a hyphen:
     *      delete the j, n or jn
     *
     * @return bool
     */
    private function ujnSuffix()
    {
        $word = $this->removeEnding($this->removeEnding($this->word, 'n'), 'j');

        if (!$this->endsWithWord($word, array('aliu', 'unu'))) {
            return false;
        }

        $this->word = $word;

        return true;
    }

    /**
     * long_word
     * The word contains at least two vowels, or a hyphen which is not its first character,
     * or a digit.
     *
     * @return bool
     */
    private function longWord()
    {
        // loop 2 gopast vowel
        $vowels = 0;
        foreach ($this->letters($this->word) as $letter) {
            if (isset($this->vowelSet[$letter])) {
                $vowels++;
            }
        }
        if ($vowels >= 2) {
            return true;
        }

        // gopast '-' next
        $hyphen = strrpos($this->word, '-');
        if ($hyphen !== false && $hyphen > 0) {
            return true;
        }

        // gopast digit
        return preg_match('/[0-9]/', $this->word) === 1;
    }

    /**
     * standard_suffix
     * Search for the longest among the following suffixes, optionally preceded by a hyphen:
     * a   aj   ajn   an   e   en   i   as   is   os   u   us   o   oj   ojn   on
     *      delete (with the hyphen)
     * j   jn   n
     *      delete (with the hyphen) if preceded by a hyphen or a digit
     */
    private function standardSuffix()
    {
        foreach (self::$standardSuffixes as $suffix) {
            if (str_ends_with($this->word, $suffix)) {
                $word = substr($this->word, 0, -strlen($suffix));

                if ($suffix === 'j' || $suffix === 'jn' || $suffix === 'n') {
                    // test ('-' or digit)
                    if (preg_match('/[-0-9]$/', $word) !== 1) {
                        return;
                    }
                }

                // try '-'
                $this->word = $this->removeEnding($word, '-');

                return;
            }
        }
    }

    /**
     * Removes $ending from the end of $word if it is there ("try 'x'").
     *
     * @param string $word
     * @param string $ending
     *
     * @return string
     */
    private function removeEnding($word, $ending)
    {
        if (str_ends_with($word, $ending)) {
            return substr($word, 0, -strlen($ending));
        }

        return $word;
    }

    /**
     * Checks if the longest of $words that $word ends with is at the start of $word or
     * after a hyphen ("among(...) (atlimit or '-')"). $words must be sorted longest first.
     * Byte-wise checks are safe for valid UTF-8.
     *
     * @param string   $word
     * @param string[] $words
     *
     * @return bool
     */
    private function endsWithWord($word, array $words)
    {
        foreach ($words as $candidate) {
            if (str_ends_with($word, $candidate)) {
                $rest = substr($word, 0, -strlen($candidate));

                return $rest === '' || str_ends_with($rest, '-');
            }
        }

        return false;
    }
}
