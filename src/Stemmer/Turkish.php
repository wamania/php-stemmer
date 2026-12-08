<?php

namespace Wamania\Snowball\Stemmer;

/**
 * Turkish stemmer.
 *
 * Port of the Snowball turkish stemming algorithm (Snowball 3.1.0,
 * https://snowballstem.org/), by Evren (Kapusuz) Çilden, based on "An Affix
 * Stripping Morphological Analyzer for Turkish" by Gülşen Eryiğit and Eşref Adalı.
 *
 * The Snowball algorithms are licensed under the BSD 3-Clause license, see NOTICE.
 */
class Turkish extends Stem
{
    /**
     * define vowel 'ae{i}io{o"}u{u"}'
     * ({i} is the dotless i U+0131, {o"} is U+00F6, {u"} is U+00FC)
     */
    protected static $vowels = array('a', 'e', "\u{0131}", 'i', 'o', "\u{00F6}", 'u', "\u{00FC}");

    /**
     * define U '{i}iu{u"}'
     * @var array<string, bool>
     */
    private static $u = array("\u{0131}" => true, 'i' => true, 'u' => true, "\u{00FC}" => true);

    /**
     * Vowel harmony: for the last vowel of the word (the vowel of the suffix), the vowels of which
     * one has to occur before it.
     * define vowel1 'a{i}ou'      vowels that can end with suffixes containing 'a'
     * define vowel2 'ei{o"}{u"}'  vowels that can end with suffixes containing 'e'
     * define vowel3 'a{i}'        vowels that can end with suffixes containing '{i}'
     * define vowel4 'ei'          vowels that can end with suffixes containing 'i'
     * define vowel5 'ou'          vowels that can end with suffixes containing 'o' or 'u'
     * define vowel6 '{o"}{u"}'    vowels that can end with suffixes containing '{o"}' or '{u"}'
     * @var array<string, array<string, bool>>
     */
    private static $harmony = array(
        'a' => array('a' => true, "\u{0131}" => true, 'o' => true, 'u' => true),
        'e' => array('e' => true, 'i' => true, "\u{00F6}" => true, "\u{00FC}" => true),
        "\u{0131}" => array('a' => true, "\u{0131}" => true),
        'i' => array('e' => true, 'i' => true),
        'o' => array('o' => true, 'u' => true),
        "\u{00F6}" => array("\u{00F6}" => true, "\u{00FC}" => true),
        'u' => array('o' => true, 'u' => true),
        "\u{00FC}" => array("\u{00F6}" => true, "\u{00FC}" => true),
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

        // do remove_proper_noun_suffix
        $this->removeProperNounSuffix();

        // more_than_one_syllable_word
        if (!$this->moreThanOneSyllableWord()) {
            return $this->word;
        }

        // The suffixes are removed backwards from the end of the word. Like in the Snowball
        // reference, positions are byte offsets in $this->word: each routine gets the position
        // the suffix it looks for has to end at, and the mark_* routines return the position
        // where the matched suffix starts (or null if it does not match).
        //
        // backwards (
        //   do stem_nominal_verb_suffixes
        //   continue_stemming_noun_suffixes
        //   do stem_noun_suffixes
        // )
        $continueStemmingNounSuffixes = $this->stemNominalVerbSuffixes();
        if (!$continueStemmingNounSuffixes) {
            return $this->word;
        }
        $this->stemNounSuffixes();

        // postlude
        $this->postlude();

        return $this->word;
    }

    /**
     * remove_proper_noun_suffix
     * do ([goto not '{'}'] delete)
     * do (hop 2 goto '{'}' [ tolimit ] delete)
     *
     * Removes any leading apostrophes, then truncates the word at the first apostrophe with at
     * least two characters before it (like "Türkiye'dir").
     */
    private function removeProperNounSuffix()
    {
        $this->word = ltrim($this->word, "'");

        if (mb_strlen($this->word, 'UTF-8') < 2) {
            return;
        }
        $offset = strlen(mb_substr($this->word, 0, 2, 'UTF-8'));
        $position = strpos($this->word, "'", $offset);
        if ($position !== false) {
            $this->word = (string) substr($this->word, 0, $position);
        }
    }

    /**
     * more_than_one_syllable_word
     * test (loop 2 gopast vowel)
     *
     * In Turkish each vowel indicates a distinct syllable.
     *
     * @return bool
     */
    private function moreThanOneSyllableWord()
    {
        $vowels = 0;
        foreach ($this->letters($this->word) as $letter) {
            if (isset($this->vowelSet[$letter]) && ++$vowels === 2) {
                return true;
            }
        }

        return false;
    }

    /**
     * stem_nominal_verb_suffixes
     * [
     *   set continue_stemming_noun_suffixes
     *   (mark_ymUs_ or mark_yDU or mark_ysA or mark_yken)
     *   or
     *   (mark_cAsInA (mark_sUnUz or mark_lAr or mark_yUm or mark_sUn or mark_yUz or true) mark_ymUs_)
     *   or
     *   (mark_lAr ] delete try([(mark_DUr or mark_yDU or mark_ysA or mark_ymUs_)) unset continue_stemming_noun_suffixes)
     *   or
     *   (mark_nUz (mark_yDU or mark_ysA))
     *   or
     *   ((mark_sUnUz or mark_yUz or mark_sUn or mark_yUm) ] delete try([ mark_ymUs_))
     *   or
     *   (mark_DUr ] delete try([ (mark_sUnUz or mark_lAr or mark_yUm or mark_sUn or mark_yUz or true) mark_ymUs_))
     * ] delete
     *
     * @return bool continue_stemming_noun_suffixes
     */
    private function stemNominalVerbSuffixes()
    {
        $end = strlen($this->word);

        // (mark_ymUs_ or mark_yDU or mark_ysA or mark_yken)
        $start = $this->markYmUs($end) ?? $this->markYDU($end) ?? $this->markYsA($end) ?? $this->markYken($end);
        if ($start !== null) {
            $this->delete($start, $end);

            return true;
        }

        // (mark_cAsInA (mark_sUnUz or mark_lAr or mark_yUm or mark_sUn or mark_yUz or true) mark_ymUs_)
        $casina = $this->markCAsInA($end);
        if ($casina !== null) {
            $person = $this->markSUnUz($casina) ?? $this->markLAr($casina) ?? $this->markYUm($casina)
                ?? $this->markSUn($casina) ?? $this->markYUz($casina) ?? $casina;
            $start = $this->markYmUs($person);
            if ($start !== null) {
                $this->delete($start, $end);

                return true;
            }
        }

        // (mark_lAr ] delete try([(mark_DUr or mark_yDU or mark_ysA or mark_ymUs_)) unset continue_stemming_noun_suffixes)
        $plural = $this->markLAr($end);
        if ($plural !== null) {
            $this->delete($plural, $end);
            $start = $this->markDUr($plural) ?? $this->markYDU($plural) ?? $this->markYsA($plural) ?? $this->markYmUs($plural);
            if ($start !== null) {
                $this->delete($start, $plural);
            }

            return false;
        }

        // (mark_nUz (mark_yDU or mark_ysA))
        $nuz = $this->markNUz($end);
        if ($nuz !== null) {
            $start = $this->markYDU($nuz) ?? $this->markYsA($nuz);
            if ($start !== null) {
                $this->delete($start, $end);

                return true;
            }
        }

        // ((mark_sUnUz or mark_yUz or mark_sUn or mark_yUm) ] delete try([ mark_ymUs_))
        $person = $this->markSUnUz($end) ?? $this->markYUz($end) ?? $this->markSUn($end) ?? $this->markYUm($end);
        if ($person !== null) {
            $this->delete($person, $end);
            $start = $this->markYmUs($person);
            if ($start !== null) {
                $this->delete($start, $person);
            }

            return true;
        }

        // (mark_DUr ] delete try([ (mark_sUnUz or mark_lAr or mark_yUm or mark_sUn or mark_yUz or true) mark_ymUs_))
        $copula = $this->markDUr($end);
        if ($copula !== null) {
            $this->delete($copula, $end);
            $person = $this->markSUnUz($copula) ?? $this->markLAr($copula) ?? $this->markYUm($copula)
                ?? $this->markSUn($copula) ?? $this->markYUz($copula) ?? $copula;
            $start = $this->markYmUs($person);
            if ($start !== null) {
                $this->delete($start, $copula);
            }
        }

        return true;
    }

    /**
     * stem_suffix_chain_before_ki (stems noun suffix chains ending with -ki)
     * [
     *   mark_ki
     *   (
     *     (mark_DA] delete try([
     *       (mark_lAr] delete try(stem_suffix_chain_before_ki))
     *       or
     *       (mark_possessives] delete try([mark_lAr] delete stem_suffix_chain_before_ki))
     *     ))
     *     or
     *     (mark_nUn] delete try([
     *       (mark_lArI] delete)
     *       or
     *       ([mark_possessives or mark_sU] delete try([mark_lAr] delete stem_suffix_chain_before_ki))
     *       or
     *       (stem_suffix_chain_before_ki)
     *     ))
     *     or
     *     (mark_ndA (
     *       (mark_lArI] delete)
     *       or
     *       ((mark_sU] delete try([mark_lAr]delete stem_suffix_chain_before_ki)))
     *       or
     *       (stem_suffix_chain_before_ki)
     *     ))
     *   )
     *
     * Deletes nothing when it fails.
     *
     * @param int $end
     * @return bool
     */
    private function stemSuffixChainBeforeKi($end)
    {
        $ki = $this->markKi($end);
        if ($ki === null) {
            return false;
        }

        // (mark_DA] delete try([ (mark_lAr] delete try(stem_suffix_chain_before_ki))
        //   or (mark_possessives] delete try([mark_lAr] delete stem_suffix_chain_before_ki)) ))
        $start = $this->markDA($ki);
        if ($start !== null) {
            $this->delete($start, $end);
            $plural = $this->markLAr($start);
            if ($plural !== null) {
                $this->delete($plural, $start);
                $this->stemSuffixChainBeforeKi($plural);
            } else {
                $possessive = $this->markPossessives($start);
                if ($possessive !== null) {
                    $this->delete($possessive, $start);
                    $this->deleteLArAndChainBeforeKi($possessive);
                }
            }

            return true;
        }

        // (mark_nUn] delete try([ (mark_lArI] delete)
        //   or ([mark_possessives or mark_sU] delete try([mark_lAr] delete stem_suffix_chain_before_ki))
        //   or (stem_suffix_chain_before_ki) ))
        $start = $this->markNUn($ki);
        if ($start !== null) {
            $this->delete($start, $end);
            $plural = $this->markLArI($start);
            if ($plural !== null) {
                $this->delete($plural, $start);
            } elseif (!$this->deletePossessiveOrSU($start)) {
                $this->stemSuffixChainBeforeKi($start);
            }

            return true;
        }

        // (mark_ndA ( (mark_lArI] delete)
        //   or ((mark_sU] delete try([mark_lAr]delete stem_suffix_chain_before_ki)))
        //   or (stem_suffix_chain_before_ki) ))
        $locative = $this->markNdA($ki);
        if ($locative === null) {
            return false;
        }
        $start = $this->markLArI($locative);
        if ($start !== null) {
            $this->delete($start, $end);

            return true;
        }
        $start = $this->markSU($locative);
        if ($start !== null) {
            $this->delete($start, $end);
            $this->deleteLArAndChainBeforeKi($start);

            return true;
        }

        return $this->stemSuffixChainBeforeKi($locative);
    }

    /**
     * stem_noun_suffixes
     *
     * @return void
     */
    private function stemNounSuffixes()
    {
        $end = strlen($this->word);

        // ([mark_lAr] delete try(stem_suffix_chain_before_ki))
        $start = $this->markLAr($end);
        if ($start !== null) {
            $this->delete($start, $end);
            $this->stemSuffixChainBeforeKi($start);

            return;
        }

        // ([mark_ncA] delete try(
        //   ([mark_lArI] delete)
        //   or ([mark_possessives or mark_sU] delete try([mark_lAr] delete stem_suffix_chain_before_ki))
        //   or ([mark_lAr] delete stem_suffix_chain_before_ki)
        // ))
        $start = $this->markNcA($end);
        if ($start !== null) {
            $this->delete($start, $end);
            $plural = $this->markLArI($start);
            if ($plural !== null) {
                $this->delete($plural, $start);
            } elseif (!$this->deletePossessiveOrSU($start)) {
                $this->deleteLArAndChainBeforeKi($start);
            }

            return;
        }

        // ([(mark_ndA or mark_nA) (
        //   (mark_lArI] delete)
        //   or (mark_sU] delete try([mark_lAr] delete stem_suffix_chain_before_ki))
        //   or (stem_suffix_chain_before_ki)
        // ))
        $case = $this->markNdA($end) ?? $this->markNA($end);
        if ($case !== null) {
            $start = $this->markLArI($case);
            if ($start !== null) {
                $this->delete($start, $end);

                return;
            }
            $start = $this->markSU($case);
            if ($start !== null) {
                $this->delete($start, $end);
                $this->deleteLArAndChainBeforeKi($start);

                return;
            }
            if ($this->stemSuffixChainBeforeKi($case)) {
                return;
            }
        }

        // ([(mark_ndAn or mark_nU) ((mark_sU ] delete try([mark_lAr] delete stem_suffix_chain_before_ki)) or (mark_lArI)))
        $case = $this->markNdAn($end) ?? $this->markNU($end);
        if ($case !== null) {
            $start = $this->markSU($case);
            if ($start !== null) {
                $this->delete($start, $end);
                $this->deleteLArAndChainBeforeKi($start);

                return;
            }
            // mark_lArI only: nothing is deleted
            if ($this->markLArI($case) !== null) {
                return;
            }
        }

        // ([mark_DAn] delete try ([ (
        //   (mark_possessives ] delete try([mark_lAr] delete stem_suffix_chain_before_ki))
        //   or (mark_lAr] delete try(stem_suffix_chain_before_ki))
        //   or (stem_suffix_chain_before_ki)
        // )))
        $start = $this->markDAn($end);
        if ($start !== null) {
            $this->delete($start, $end);
            $possessive = $this->markPossessives($start);
            if ($possessive !== null) {
                $this->delete($possessive, $start);
                $this->deleteLArAndChainBeforeKi($possessive);

                return;
            }
            $plural = $this->markLAr($start);
            if ($plural !== null) {
                $this->delete($plural, $start);
                $this->stemSuffixChainBeforeKi($plural);

                return;
            }
            $this->stemSuffixChainBeforeKi($start);

            return;
        }

        // ([mark_nUn or mark_ylA] delete try(
        //   ([mark_lAr] delete stem_suffix_chain_before_ki)
        //   or ([mark_possessives or mark_sU] delete try([mark_lAr] delete stem_suffix_chain_before_ki))
        //   or stem_suffix_chain_before_ki
        // ))
        $start = $this->markNUn($end) ?? $this->markYlA($end);
        if ($start !== null) {
            $this->delete($start, $end);
            if ($this->deleteLArAndChainBeforeKi($start)) {
                return;
            }
            // A deleted -lAr stays deleted when stem_suffix_chain_before_ki fails
            $start = strlen($this->word);
            if (!$this->deletePossessiveOrSU($start)) {
                $this->stemSuffixChainBeforeKi($start);
            }

            return;
        }

        // ([mark_lArI] delete)
        $start = $this->markLArI($end);
        if ($start !== null) {
            $this->delete($start, $end);

            return;
        }

        // (stem_suffix_chain_before_ki)
        if ($this->stemSuffixChainBeforeKi($end)) {
            return;
        }

        // ([mark_DA or mark_yU or mark_yA] delete
        //   try([((mark_possessives] delete try([mark_lAr)) or mark_lAr) ] delete [ stem_suffix_chain_before_ki))
        $start = $this->markDA($end) ?? $this->markYU($end) ?? $this->markYA($end);
        if ($start !== null) {
            $this->delete($start, $end);
            $possessive = $this->markPossessives($start);
            if ($possessive !== null) {
                $this->delete($possessive, $start);
                $plural = $this->markLAr($possessive);
                if ($plural !== null) {
                    $this->delete($plural, $possessive);
                }
                $this->stemSuffixChainBeforeKi($plural ?? $possessive);
            } else {
                $plural = $this->markLAr($start);
                if ($plural !== null) {
                    $this->delete($plural, $start);
                    $this->stemSuffixChainBeforeKi($plural);
                }
            }

            return;
        }

        // ([mark_possessives or mark_sU] delete try([mark_lAr] delete stem_suffix_chain_before_ki))
        $this->deletePossessiveOrSU($end);
    }

    /**
     * [mark_possessives or mark_sU] delete try([mark_lAr] delete stem_suffix_chain_before_ki)
     *
     * @param int $end
     * @return bool whether a possessive or -sU was deleted
     */
    private function deletePossessiveOrSU($end)
    {
        $start = $this->markPossessives($end) ?? $this->markSU($end);
        if ($start === null) {
            return false;
        }
        $this->delete($start, $end);
        $this->deleteLArAndChainBeforeKi($start);

        return true;
    }

    /**
     * [mark_lAr] delete stem_suffix_chain_before_ki
     *
     * @param int $end
     * @return bool whether both succeeded (a deleted -lAr stays deleted)
     */
    private function deleteLArAndChainBeforeKi($end)
    {
        $start = $this->markLAr($end);
        if ($start === null) {
            return false;
        }
        $this->delete($start, $end);

        return $this->stemSuffixChainBeforeKi($start);
    }

    /**
     * postlude
     * backwards (
     *   not is_reserved_word
     *   do append_U_to_stems_ending_with_d_or_g
     *   do post_process_last_consonants
     * )
     */
    private function postlude()
    {
        // is_reserved_word: 'ad' try 'soy' atlimit
        if ($this->word === 'ad' || $this->word === 'soyad') {
            return;
        }

        $this->appendUToStemsEndingWithDOrG();
        $this->postProcessLastConsonants();
    }

    /**
     * append_U_to_stems_ending_with_d_or_g
     * [] ('d' or 'g') goto vowel
     * (('a' or '{i}') <- '{i}')
     * or
     * (('e' or 'i') <- 'i')
     * or
     * (('o' or 'u') <- 'u')
     * or
     * (('{o"}' or '{u"}') <- '{u"}')
     *
     * After stemming, if the word ends with 'd' or 'g' most probably the last U is overstemmed
     * like in 'kedim' -> 'ked': appends U, chosen by the last vowel of the stem.
     */
    private function appendUToStemsEndingWithDOrG()
    {
        if (!str_ends_with($this->word, 'd') && !str_ends_with($this->word, 'g')) {
            return;
        }

        $position = strlen($this->word) - 1;
        while ($position > 0) {
            $letter = $this->letterBefore($position);
            if (isset($this->vowelSet[$letter])) {
                if ($letter === 'a' || $letter === "\u{0131}") {
                    $this->word .= "\u{0131}";
                } elseif ($letter === 'e' || $letter === 'i') {
                    $this->word .= 'i';
                } elseif ($letter === 'o' || $letter === 'u') {
                    $this->word .= 'u';
                } else {
                    $this->word .= "\u{00FC}";
                }

                return;
            }
            $position -= strlen($letter);
        }
    }

    /**
     * post_process_last_consonants
     * [substring] among (
     *   'b' (<- 'p')
     *   'c' (<- '{cc}')
     *   'd' (<- 't')
     *   '{g~}' (<- 'k')
     * )
     */
    private function postProcessLastConsonants()
    {
        $replacements = array('b' => 'p', 'c' => "\u{00E7}", 'd' => 't', "\u{011F}" => 'k');

        foreach ($replacements as $consonant => $replacement) {
            if (str_ends_with($this->word, $consonant)) {
                $this->word = substr($this->word, 0, -strlen($consonant)).$replacement;

                return;
            }
        }
    }

    /**
     * check_vowel_harmony
     * test (
     *   (goto vowel)
     *   (
     *     ('a' goto vowel1) or ('e' goto vowel2) or ('{i}' goto vowel3) or ('i' goto vowel4) or
     *     ('o' goto vowel5) or ('{o"}' goto vowel6) or ('u' goto vowel5) or ('{u"}' goto vowel6)
     *   )
     * )
     *
     * The last vowel before $end must be preceded (anywhere) by a vowel of its group.
     *
     * @param int $end
     * @return bool
     */
    private function checkVowelHarmony($end)
    {
        $position = $end;
        $group = null;
        while ($position > 0) {
            $letter = $this->letterBefore($position);
            $position -= strlen($letter);
            if ($group === null) {
                if (isset(self::$harmony[$letter])) {
                    $group = self::$harmony[$letter];
                }
            } elseif (isset($group[$letter])) {
                return true;
            }
        }

        return false;
    }

    /**
     * mark_suffix_with_optional_n_consonant, mark_suffix_with_optional_s_consonant and
     * mark_suffix_with_optional_y_consonant
     * ('n' (test vowel)) or ((not 'n') test(next vowel))
     *
     * Consumes the consonant if it is preceded by a vowel; without the consonant, the letter
     * before the one before $end has to be a vowel.
     *
     * @param int $end
     * @param string $consonant 'n', 's' or 'y'
     * @return int|null
     */
    private function markSuffixWithOptionalConsonant($end, $consonant)
    {
        if ($end < 1) {
            return null;
        }
        $letter = $this->letterBefore($end);
        $previous = $end - strlen($letter);
        // Either way, the letter before the consonant (or before the letter before $end) is a vowel
        if ($previous < 1 || !$this->isVowelBefore($previous)) {
            return null;
        }

        return $letter === $consonant ? $previous : $end;
    }

    /**
     * mark_suffix_with_optional_U_vowel
     * (U (test non-vowel)) or ((not U) test(next non-vowel))
     *
     * @param int $end
     * @return int|null
     */
    private function markSuffixWithOptionalUVowel($end)
    {
        if ($end < 1) {
            return null;
        }
        $letter = $this->letterBefore($end);
        $previous = $end - strlen($letter);
        // Either way, the letter before the U (or before the letter before $end) is a non-vowel
        if ($previous < 1 || $this->isVowelBefore($previous)) {
            return null;
        }

        return isset(self::$u[$letter]) ? $previous : $end;
    }

    /**
     * mark_possessives
     * among ('m{i}z' 'miz' 'muz' 'm{u"}z' 'n{i}z' 'niz' 'nuz' 'n{u"}z' 'm' 'n')
     * (mark_suffix_with_optional_U_vowel)
     *
     * @param int $end
     * @return int|null
     */
    private function markPossessives($end)
    {
        $start = $this->among($end, array(
            "m\u{0131}z", 'miz', 'muz', "m\u{00FC}z", "n\u{0131}z", 'niz', 'nuz', "n\u{00FC}z", 'm', 'n',
        ));

        return $start === null ? null : $this->markSuffixWithOptionalUVowel($start);
    }

    /**
     * mark_sU
     * check_vowel_harmony U (mark_suffix_with_optional_s_consonant)
     *
     * @param int $end
     * @return int|null
     */
    private function markSU($end)
    {
        if ($end < 1 || !$this->checkVowelHarmony($end)) {
            return null;
        }
        $letter = $this->letterBefore($end);
        if (!isset(self::$u[$letter])) {
            return null;
        }

        return $this->markSuffixWithOptionalConsonant($end - strlen($letter), 's');
    }

    /**
     * mark_lArI
     * among ('leri' 'lar{i}')
     *
     * @param int $end
     * @return int|null
     */
    private function markLArI($end)
    {
        return $this->among($end, array('leri', "lar\u{0131}"));
    }

    /**
     * mark_yU
     * check_vowel_harmony U (mark_suffix_with_optional_y_consonant)
     *
     * @param int $end
     * @return int|null
     */
    private function markYU($end)
    {
        if ($end < 1 || !$this->checkVowelHarmony($end)) {
            return null;
        }
        $letter = $this->letterBefore($end);
        if (!isset(self::$u[$letter])) {
            return null;
        }

        return $this->markSuffixWithOptionalConsonant($end - strlen($letter), 'y');
    }

    /**
     * mark_nU
     * check_vowel_harmony among ('n{i}' 'ni' 'nu' 'n{u"}')
     *
     * @param int $end
     * @return int|null
     */
    private function markNU($end)
    {
        return $this->harmonicAmong($end, array("n\u{0131}", 'ni', 'nu', "n\u{00FC}"));
    }

    /**
     * mark_nUn
     * check_vowel_harmony among ('{i}n' 'in' 'un' '{u"}n') (mark_suffix_with_optional_n_consonant)
     *
     * @param int $end
     * @return int|null
     */
    private function markNUn($end)
    {
        $start = $this->harmonicAmong($end, array("\u{0131}n", 'in', 'un', "\u{00FC}n"));

        return $start === null ? null : $this->markSuffixWithOptionalConsonant($start, 'n');
    }

    /**
     * mark_yA
     * check_vowel_harmony among('a' 'e') (mark_suffix_with_optional_y_consonant)
     *
     * @param int $end
     * @return int|null
     */
    private function markYA($end)
    {
        $start = $this->harmonicAmong($end, array('a', 'e'));

        return $start === null ? null : $this->markSuffixWithOptionalConsonant($start, 'y');
    }

    /**
     * mark_nA
     * check_vowel_harmony among('na' 'ne')
     *
     * @param int $end
     * @return int|null
     */
    private function markNA($end)
    {
        return $this->harmonicAmong($end, array('na', 'ne'));
    }

    /**
     * mark_DA
     * check_vowel_harmony among('da' 'de' 'ta' 'te')
     *
     * @param int $end
     * @return int|null
     */
    private function markDA($end)
    {
        return $this->harmonicAmong($end, array('da', 'de', 'ta', 'te'));
    }

    /**
     * mark_ndA
     * check_vowel_harmony among('nda' 'nde')
     *
     * @param int $end
     * @return int|null
     */
    private function markNdA($end)
    {
        return $this->harmonicAmong($end, array('nda', 'nde'));
    }

    /**
     * mark_DAn
     * check_vowel_harmony among('dan' 'den' 'tan' 'ten')
     *
     * @param int $end
     * @return int|null
     */
    private function markDAn($end)
    {
        return $this->harmonicAmong($end, array('dan', 'den', 'tan', 'ten'));
    }

    /**
     * mark_ndAn
     * check_vowel_harmony among('ndan' 'nden')
     *
     * @param int $end
     * @return int|null
     */
    private function markNdAn($end)
    {
        return $this->harmonicAmong($end, array('ndan', 'nden'));
    }

    /**
     * mark_ylA
     * check_vowel_harmony among('la' 'le') (mark_suffix_with_optional_y_consonant)
     *
     * @param int $end
     * @return int|null
     */
    private function markYlA($end)
    {
        $start = $this->harmonicAmong($end, array('la', 'le'));

        return $start === null ? null : $this->markSuffixWithOptionalConsonant($start, 'y');
    }

    /**
     * mark_ki
     * 'ki'
     *
     * @param int $end
     * @return int|null
     */
    private function markKi($end)
    {
        return $this->among($end, array('ki'));
    }

    /**
     * mark_ncA
     * check_vowel_harmony among('ca' 'ce') (mark_suffix_with_optional_n_consonant)
     *
     * @param int $end
     * @return int|null
     */
    private function markNcA($end)
    {
        $start = $this->harmonicAmong($end, array('ca', 'ce'));

        return $start === null ? null : $this->markSuffixWithOptionalConsonant($start, 'n');
    }

    /**
     * mark_yUm
     * check_vowel_harmony among ('{i}m' 'im' 'um' '{u"}m') (mark_suffix_with_optional_y_consonant)
     *
     * @param int $end
     * @return int|null
     */
    private function markYUm($end)
    {
        $start = $this->harmonicAmong($end, array("\u{0131}m", 'im', 'um', "\u{00FC}m"));

        return $start === null ? null : $this->markSuffixWithOptionalConsonant($start, 'y');
    }

    /**
     * mark_sUn
     * check_vowel_harmony among ('s{i}n' 'sin' 'sun' 's{u"}n')
     *
     * @param int $end
     * @return int|null
     */
    private function markSUn($end)
    {
        return $this->harmonicAmong($end, array("s\u{0131}n", 'sin', 'sun', "s\u{00FC}n"));
    }

    /**
     * mark_yUz
     * check_vowel_harmony among ('{i}z' 'iz' 'uz' '{u"}z') (mark_suffix_with_optional_y_consonant)
     *
     * @param int $end
     * @return int|null
     */
    private function markYUz($end)
    {
        $start = $this->harmonicAmong($end, array("\u{0131}z", 'iz', 'uz', "\u{00FC}z"));

        return $start === null ? null : $this->markSuffixWithOptionalConsonant($start, 'y');
    }

    /**
     * mark_sUnUz
     * among ('s{i}n{i}z' 'siniz' 'sunuz' 's{u"}n{u"}z')
     *
     * @param int $end
     * @return int|null
     */
    private function markSUnUz($end)
    {
        return $this->among($end, array("s\u{0131}n\u{0131}z", 'siniz', 'sunuz', "s\u{00FC}n\u{00FC}z"));
    }

    /**
     * mark_lAr
     * check_vowel_harmony among ('ler' 'lar')
     *
     * @param int $end
     * @return int|null
     */
    private function markLAr($end)
    {
        return $this->harmonicAmong($end, array('ler', 'lar'));
    }

    /**
     * mark_nUz
     * check_vowel_harmony among ('n{i}z' 'niz' 'nuz' 'n{u"}z')
     *
     * @param int $end
     * @return int|null
     */
    private function markNUz($end)
    {
        return $this->harmonicAmong($end, array("n\u{0131}z", 'niz', 'nuz', "n\u{00FC}z"));
    }

    /**
     * mark_DUr
     * check_vowel_harmony among ('t{i}r' 'tir' 'tur' 't{u"}r' 'd{i}r' 'dir' 'dur' 'd{u"}r')
     *
     * @param int $end
     * @return int|null
     */
    private function markDUr($end)
    {
        return $this->harmonicAmong($end, array(
            "t\u{0131}r", 'tir', 'tur', "t\u{00FC}r", "d\u{0131}r", 'dir', 'dur', "d\u{00FC}r",
        ));
    }

    /**
     * mark_cAsInA
     * among ('cas{i}na' 'cesine')
     *
     * @param int $end
     * @return int|null
     */
    private function markCAsInA($end)
    {
        return $this->among($end, array("cas\u{0131}na", 'cesine'));
    }

    /**
     * mark_yDU
     * check_vowel_harmony
     * among ('t{i}m' 'tim' 'tum' 't{u"}m' 'd{i}m' 'dim' 'dum' 'd{u"}m'
     *        't{i}n' 'tin' 'tun' 't{u"}n' 'd{i}n' 'din' 'dun' 'd{u"}n'
     *        't{i}k' 'tik' 'tuk' 't{u"}k' 'd{i}k' 'dik' 'duk' 'd{u"}k'
     *        't{i}' 'ti' 'tu' 't{u"}' 'd{i}' 'di' 'du' 'd{u"}')
     * (mark_suffix_with_optional_y_consonant)
     *
     * @param int $end
     * @return int|null
     */
    private function markYDU($end)
    {
        $start = $this->harmonicAmong($end, array(
            "t\u{0131}m", 'tim', 'tum', "t\u{00FC}m", "d\u{0131}m", 'dim', 'dum', "d\u{00FC}m",
            "t\u{0131}n", 'tin', 'tun', "t\u{00FC}n", "d\u{0131}n", 'din', 'dun', "d\u{00FC}n",
            "t\u{0131}k", 'tik', 'tuk', "t\u{00FC}k", "d\u{0131}k", 'dik', 'duk', "d\u{00FC}k",
            "t\u{0131}", 'ti', 'tu', "t\u{00FC}", "d\u{0131}", 'di', 'du', "d\u{00FC}",
        ));

        return $start === null ? null : $this->markSuffixWithOptionalConsonant($start, 'y');
    }

    /**
     * mark_ysA (does not fully obey vowel harmony)
     * among ('sam' 'san' 'sak' 'sem' 'sen' 'sek' 'sa' 'se') (mark_suffix_with_optional_y_consonant)
     *
     * @param int $end
     * @return int|null
     */
    private function markYsA($end)
    {
        $start = $this->among($end, array('sam', 'san', 'sak', 'sem', 'sen', 'sek', 'sa', 'se'));

        return $start === null ? null : $this->markSuffixWithOptionalConsonant($start, 'y');
    }

    /**
     * mark_ymUs_
     * check_vowel_harmony among ('m{i}{sc}' 'mi{sc}' 'mu{sc}' 'm{u"}{sc}') (mark_suffix_with_optional_y_consonant)
     *
     * @param int $end
     * @return int|null
     */
    private function markYmUs($end)
    {
        $start = $this->harmonicAmong($end, array("m\u{0131}\u{015F}", "mi\u{015F}", "mu\u{015F}", "m\u{00FC}\u{015F}"));

        return $start === null ? null : $this->markSuffixWithOptionalConsonant($start, 'y');
    }

    /**
     * mark_yken
     * 'ken' (mark_suffix_with_optional_y_consonant)
     *
     * @param int $end
     * @return int|null
     */
    private function markYken($end)
    {
        $start = $this->among($end, array('ken'));

        return $start === null ? null : $this->markSuffixWithOptionalConsonant($start, 'y');
    }

    /**
     * check_vowel_harmony among (...)
     *
     * @param int $end
     * @param string[] $suffixes
     * @return int|null
     */
    private function harmonicAmong($end, array $suffixes)
    {
        $start = $this->among($end, $suffixes);

        return ($start !== null && $this->checkVowelHarmony($end)) ? $start : null;
    }

    /**
     * among (...): returns the start of the suffix that ends at $end, or null. No suffix of these
     * lists is the ending of another one, so the order of the suffixes does not matter.
     *
     * @param int $end
     * @param string[] $suffixes
     * @return int|null
     */
    private function among($end, array $suffixes)
    {
        foreach ($suffixes as $suffix) {
            $length = strlen($suffix);
            if ($end >= $length && substr_compare($this->word, $suffix, $end - $length, $length) === 0) {
                return $end - $length;
            }
        }

        return null;
    }

    /**
     * Whether the letter before $position is a vowel.
     *
     * @param int $position
     * @return bool
     */
    private function isVowelBefore($position)
    {
        return isset($this->vowelSet[$this->letterBefore($position)]);
    }

    /**
     * The (UTF-8) letter before the byte offset $position, which has to be greater than 0.
     *
     * @param int $position
     * @return string
     */
    private function letterBefore($position)
    {
        $start = $position - 1;
        while ($start > 0 && (ord($this->word[$start]) & 0xC0) === 0x80) {
            $start--;
        }

        return substr($this->word, $start, $position - $start);
    }

    /**
     * Deletes the bytes from $start to $end of the word.
     *
     * @param int $start
     * @param int $end
     */
    private function delete($start, $end)
    {
        $this->word = substr($this->word, 0, $start).substr($this->word, $end);
    }
}
