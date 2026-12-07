<?php

namespace Wamania\Snowball\Stemmer;

/**
 * Persian stemmer.
 *
 * Port of the Snowball persian stemming algorithm (Snowball 3.1.0,
 * https://snowballstem.org/), based on "HPS: A Hierarchical Persian Stemming
 * Method" (Ayshe Rashidi, Mina Zolfy Lighvan, 2014), Snowball implementation
 * by https://saeiddrv.com.
 *
 * Differences from the original HPS (as documented in the Snowball algorithm):
 *  1. There is no POS-tagger stage: noun/adjective endings are tried first,
 *     then verb endings.
 *  2. A lexical "-AN" guard avoids stripping true lexical endings like
 *     "...stan", "...ran" and known stems (Iran, Tehran, Ensan).
 *
 * Persian has no letter case. All strings below are written as \u{...}
 * escapes so the exact code points are visible; the comments give a
 * transliteration.
 *
 * The Snowball algorithms are licensed under the BSD 3-Clause license, see NOTICE.
 */
class Persian extends Stem
{
    /**
     * Zero-width non-joiner (U+200C), the Persian "nim-faseleh" ("half-space"),
     * used as a morpheme separator within words.
     */
    const ZWNJ = "\u{200C}";

    /**
     * Arabic variants normalised to Persian forms; zero-width joiner and
     * ASCII space are deleted.
     */
    const NORMALIZE = [
        "\u{0643}" => "\u{06A9}", // Arabic kaf -> kaf
        "\u{064A}" => "\u{06CC}", // Arabic ye -> ye
        "\u{0626}" => "\u{06CC}", // Arabic ye with hamza above -> ye
        "\u{0629}" => "\u{0647}", // Arabic teh marbuta -> heh
        "\u{06C1}" => "\u{0647}", // Arabic heh goal -> heh
        "\u{0623}" => "\u{0627}", // Arabic alef with hamza above -> alef
        "\u{0625}" => "\u{0627}", // Arabic alef with hamza below -> alef
        "\u{0624}" => "\u{0648}", // Arabic vav with hamza above -> vav
        "\u{200D}" => '',         // zero-width joiner
        ' '        => '',         // space
    ];

    /**
     * Small curated set of stems ending in orthographic -AN that are not plural.
     * They are protected only when they are the whole (remaining) word.
     */
    const AN_EXCEPTIONS = [
        "\u{0622}\u{0644}\u{0645}\u{0627}\u{0646}",                         // alman
        "\u{0622}\u{0633}\u{0645}\u{0627}\u{0646}",                         // asman
        "\u{0627}\u{06CC}\u{0645}\u{0627}\u{0646}",                         // eiman
        "\u{0627}\u{06CC}\u{0634}\u{0627}\u{0646}",                         // ishan
        "\u{0627}\u{0645}\u{06A9}\u{0627}\u{0646}",                         // emkan
        "\u{0627}\u{0635}\u{0641}\u{0647}\u{0627}\u{0646}",                 // esfahan
        "\u{0622}\u{0630}\u{0631}\u{0628}\u{0627}\u{06CC}\u{062C}\u{0627}\u{0646}", // azerbaijan
        "\u{0628}\u{06CC}\u{0627}\u{0646}",                                 // bayan
        "\u{067E}\u{0627}\u{06CC}\u{0627}\u{0646}",                         // payan
        "\u{067E}\u{06CC}\u{0645}\u{0627}\u{0646}",                         // payman
        "\u{062C}\u{0631}\u{06CC}\u{0627}\u{0646}",                         // jaryan
        "\u{062F}\u{0631}\u{0645}\u{0627}\u{0646}",                         // darman
        "\u{0631}\u{0645}\u{0627}\u{0646}",                                 // roman
        "\u{0632}\u{0646}\u{062F}\u{0627}\u{0646}",                         // zendan
        "\u{0633}\u{0627}\u{0632}\u{0645}\u{0627}\u{0646}",                 // sazman
        "\u{0633}\u{0644}\u{0637}\u{0627}\u{0646}",                         // soltan
        "\u{06AF}\u{06CC}\u{0644}\u{0627}\u{0646}",                         // Gilan
        "\u{0642}\u{0647}\u{0631}\u{0645}\u{0627}\u{0646}",                 // ghahramaan
        "\u{06A9}\u{0631}\u{0645}\u{0627}\u{0646}",                         // Kerman
        "\u{062E}\u{0627}\u{0646}\u{062F}\u{0627}\u{0646}",                 // khandan
        "\u{0644}\u{0628}\u{0646}\u{0627}\u{0646}",                         // lobnan
        "\u{0645}\u{06CC}\u{0632}\u{0627}\u{0646}",                         // mizan
        "\u{0645}\u{0633}\u{0644}\u{0645}\u{0627}\u{0646}",                 // mosalman
        "\u{0646}\u{0634}\u{0627}\u{0646}",                                 // neshan
        "\u{0647}\u{0645}\u{062F}\u{0627}\u{0646}",                         // hamedan
        "\u{06CC}\u{0648}\u{0646}\u{0627}\u{0646}",                         // yunan
        "\u{06A9}\u{0647}\u{06A9}\u{0634}\u{0627}\u{0646}",                 // kahkeshan (galaxy)
        "\u{0622}\u{062A}\u{0634}\u{0641}\u{0634}\u{0627}\u{0646}",         // atashfeshan (volcano)
        "\u{067E}\u{0631}\u{06CC}\u{0634}\u{0627}\u{0646}",                 // perishan (confused)
        "\u{062F}\u{0631}\u{062E}\u{0634}\u{0627}\u{0646}",                 // darakhshan (shining)
        "\u{0647}\u{0645}\u{0632}\u{0645}\u{0627}\u{0646}",                 // hamzaman (simultaneous)
        "\u{0633}\u{0627}\u{062E}\u{062A}\u{0645}\u{0627}\u{0646}",         // sakhteman (building)
        "\u{0633}\u{0644}\u{06CC}\u{0645}\u{0627}\u{0646}",                 // soleyman (Solomon)
    ];

    /**
     * Noun irregular rewrites.
     */
    const IRREGULAR_NOUNS = [
        "\u{0627}\u{0633}\u{0627}\u{062A}\u{06CC}\u{062F}" => "\u{0627}\u{0633}\u{062A}\u{0627}\u{062F}", // asatid -> ostad
        "\u{0627}\u{062E}\u{0628}\u{0627}\u{0631}"         => "\u{062E}\u{0628}\u{0631}",                 // akhbar -> khabar
    ];

    /**
     * @var int
     */
    private $p1;

    /**
     * True when a present-tense prefix (mi-/nemi-) was seen; used as the default
     * for $removeVerbPersonEndings in every suffix removal pass.
     *
     * @var bool
     */
    private $sawPresentPrefix;

    /**
     * True if a verb cue has been seen; enables the verb person-ending rules
     * in the current pass.
     *
     * @var bool
     */
    private $removeVerbPersonEndings;

    /**
     * {@inheritdoc}
     */
    public function stem($word)
    {
        if (preg_match('//u', $word) !== 1) {
            return $word;
        }

        // Persian has no letter case; this only affects non-Persian letters.
        $this->word = mb_strtolower($word, 'UTF-8');
        $this->sawPresentPrefix = false;

        // 1) Normalize script/spacing (ZWNJ preserved for prefix detection)
        $this->normalizeCharacters();

        // 2) Handle leading prefixes (requires ZWNJ separator)
        $this->prefixes();

        // 2b) Delete remaining ZWNJs now that prefix detection is done
        $this->deleteZwnj();

        // Set p1 to be 3 characters into the string (or the end of the word).
        $this->p1 = min(3, mb_strlen($this->word, 'UTF-8'));
        $this->r1Index = $this->p1;

        // 3) Remove suffixes. Each pass removes one suffix, trying noun and
        // adjective endings first, then verb endings. So if we remove a noun
        // or adjective ending, we next check for another noun or adjective
        // ending. The loop exits if no suffix is removed, and the word gets
        // shorter whenever a suffix is removed, so it cannot loop forever.
        while (true) {
            // Set remove_verb_person_endings = saw_present_prefix.
            $this->removeVerbPersonEndings = $this->sawPresentPrefix;

            if (!$this->protectLexicalAn()) {
                break;
            }

            // HPS as described in the paper uses a POS tagger. We don't have
            // that information so we use a heuristic and try noun/adjective
            // endings first, then verb endings.
            if (!$this->stemNounOrAdjective() && !$this->stemVerb()) {
                break;
            }
        }

        return $this->word;
    }

    /**
     * Phase 1 - Normalization
     * Unify Arabic forms to Persian letters for stable downstream matching.
     * Delete ZWJ (U+200D) and ASCII spaces so the token is solid.
     * ZWNJ (U+200C) is preserved here; it is used as prefix-stem separator in
     * phase 2, then deleted by deleteZwnj() after prefix stripping is complete.
     */
    private function normalizeCharacters()
    {
        $this->word = strtr($this->word, self::NORMALIZE);
    }

    /**
     * Phase 2 - Prefix handling (anchored at the start of the word)
     * Requires ZWNJ (U+200C) between prefix and stem to avoid mishandling words
     * that begin with the same syllables but are not prefixed forms. At least
     * two characters are required after the prefix.
     *
     * Negating derivational prefixes na- and bi- are intentionally not stripped,
     * as they create words with opposite meanings. Similarly nemi- negates the
     * meaning, so it is not removed, but it still sets saw_present_prefix.
     */
    private function prefixes()
    {
        $length = mb_strlen($this->word, 'UTF-8');

        // NEMI + ZWNJ: detect but keep
        if (str_starts_with($this->word, "\u{0646}\u{0645}\u{06CC}" . self::ZWNJ)) {
            if ($length >= 4 + 2) {
                $this->sawPresentPrefix = true;
            }

            return;
        }

        // MI + ZWNJ: delete
        if (str_starts_with($this->word, "\u{0645}\u{06CC}" . self::ZWNJ) && $length >= 3 + 2) {
            $this->word = mb_substr($this->word, 3, null, 'UTF-8');
            $this->sawPresentPrefix = true;
        }
    }

    /**
     * Phase 2b - Delete remaining ZWNJs
     * After prefix detection, any remaining ZWNJs (e.g. in compound words) are
     * no longer needed and are removed here.
     */
    private function deleteZwnj()
    {
        $this->word = str_replace(self::ZWNJ, '', $this->word);
    }

    /**
     * Probe - Protect lexical "-AN" (not plural)
     * HPS strips -AN as a plural; however, many stems end in orthographic "AN":
     * ...stan / ...san / ...ran / ...van, and frequent stems such as
     * Iran/Tehran/Ensan/Ostan. Returns false if the word ends in such a lexical
     * AN, which ends suffix stripping. Never modifies the word.
     *
     * @return bool
     */
    private function protectLexicalAn()
    {
        if (in_array($this->word, self::AN_EXCEPTIONS, true)) {
            return false;
        }

        return $this->search(array(
            "\u{0633}\u{062A}\u{0627}\u{0646}", // ...stan
            "\u{0633}\u{0627}\u{0646}",         // ...san
            "\u{0631}\u{0627}\u{0646}",         // ...ran
            "\u{0648}\u{0627}\u{0646}",         // ...van: onvaan, divaan, javaan, ravaan
        )) === false;
    }

    /**
     * Noun/Adjective step
     * Irregular noun rewrites, or else the longest of the following suffixes in R1.
     *
     * @return bool
     */
    private function stemNounOrAdjective()
    {
        // Irregular nouns: replace (not restricted to R1)
        foreach (self::IRREGULAR_NOUNS as $irregular => $replacement) {
            if (str_ends_with($this->word, $irregular)) {
                $this->word = mb_substr($this->word, 0, -mb_strlen($irregular, 'UTF-8'), 'UTF-8') . $replacement;

                return true;
            }
        }

        // Noun possessive suffixes:
        //   -AM  -ASH
        // (-MAN/-TAN/-SHAN are intentionally disabled: these 3-char suffixes are
        // ambiguous with plurals of nouns whose root ends in the same letter,
        // e.g. mardom+an (people), derakht+an (trees). Without a lexicon we
        // cannot distinguish the two cases; the -AN rule handles both at the
        // cost of missing possessive stripping.)
        // Noun plurals:
        //   -YAN  -GAN  -HAY  -ANI  -HA  -AT  -AN  -IN
        // Other derivational noun endings (conservative set):
        //   -GAH  -BAN  -GI  -YAT  -YY
        // Adjective comparative/superlative (HPS):
        //   -TARIN  -TAR
        // Adjective derivational endings (HPS list + common variants):
        //   -ANE  -MAND  -VAR  -NAK  -GAR
        //      delete (-TAR only if it does not start at the beginning of R1)
        $position = $this->searchIfInR1(array(
            "\u{062A}\u{0631}\u{06CC}\u{0646}", // -TARIN
            "\u{06CC}\u{0627}\u{0646}",         // -YAN
            "\u{06AF}\u{0627}\u{0646}",         // -GAN
            "\u{0647}\u{0627}\u{06CC}",         // -HAY
            "\u{0627}\u{0646}\u{06CC}",         // -ANI
            "\u{06AF}\u{0627}\u{0647}",         // -GAH
            "\u{0628}\u{0627}\u{0646}",         // -BAN
            "\u{0627}\u{0646}\u{0647}",         // -ANE
            "\u{0645}\u{0646}\u{062F}",         // -MAND
            "\u{0648}\u{0627}\u{0631}",         // -VAR
            "\u{0646}\u{0627}\u{06A9}",         // -NAK
            "\u{06AF}\u{0627}\u{0631}",         // -GAR
            "\u{0627}\u{0645}",                 // -AM
            "\u{0627}\u{0634}",                 // -ASH
            "\u{0647}\u{0627}",                 // -HA
            "\u{0627}\u{062A}",                 // -AT (Arabic sound plural; can also be possessive "your")
            "\u{0627}\u{0646}",                 // -AN (only if not lexical)
            "\u{06CC}\u{0646}",                 // -IN (also adjective derivation ending)
            "\u{06AF}\u{06CC}",                 // -GI (abstract noun)
            "\u{06CC}\u{062A}",                 // -YAT
            "\u{06CC}\u{06CC}",                 // -YY (double Y; also adj. relative -Y)
            "\u{062A}\u{0631}",                 // -TAR
        ));

        if ($position === false) {
            return false;
        }

        // -TAR: not at the limit (the start of R1)
        if ($position === $this->p1 && mb_substr($this->word, $position, null, 'UTF-8') === "\u{062A}\u{0631}") {
            return false;
        }

        $this->word = mb_substr($this->word, 0, $position, 'UTF-8');

        return true;
    }

    /**
     * Verb step
     *
     * @return bool
     */
    private function stemVerb()
    {
        // Participle + person/aux clitic tails
        //   -AYD  -AYM  -AND  -AST  -AS  -AY  -ID  -IM
        //      delete if in R1
        $position = $this->search(array(
            "\u{0627}\u{06CC}\u{062F}",
            "\u{0627}\u{06CC}\u{0645}",
            "\u{0627}\u{0646}\u{062F}",
            "\u{0627}\u{0633}\u{062A}",
            "\u{0627}\u{0633}",
            "\u{0627}\u{06CC}",
            "\u{06CC}\u{062F}",
            "\u{06CC}\u{0645}",
        ));
        if ($position !== false && $this->inR1($position)) {
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8');

            return true;
        }

        // Otherwise search for the longest among the following suffixes, and
        // perform the action indicated.
        $position = $this->search(array(
            "\u{0631}\u{0641}\u{062A}\u{0627}\u{0646}\u{062F}", // RAFT-AND
            "\u{0631}\u{0641}\u{062A}\u{06CC}\u{0645}",         // RAFT-IM
            "\u{0631}\u{0641}\u{062A}\u{06CC}\u{062F}",         // RAFT-ID
            "\u{0631}\u{0641}\u{062A}\u{0645}",                 // RAFT-AM
            "\u{0631}\u{0641}\u{062A}\u{06CC}",                 // RAFT-I
            "\u{0627}\u{0646}\u{062F}",                         // -AND
            "\u{0646}\u{062F}\u{0647}",                         // -NDEH
            "\u{06CC}\u{062F}",                                 // -ID
            "\u{06CC}\u{0645}",                                 // -IM
            "\u{0627}\u{0645}",                                 // -AM
            "\u{0627}\u{0646}",                                 // -AN
            "\u{062F}\u{0647}",                                 // -DEH
            "\u{062A}\u{0647}",                                 // -TEH
            "\u{062F}",                                         // -D
            "\u{0645}",                                         // -M
        ));
        if ($position === false) {
            return false;
        }

        $suffix = mb_substr($this->word, $position, null, 'UTF-8');
        $base = mb_substr($this->word, 0, $position, 'UTF-8');

        switch ($suffix) {
            // Generic person and singular/plural endings
            //   -AND  -ID  -IM  -AM  -D  -M
            //      delete if a verb cue is active and in R1
            case "\u{0627}\u{0646}\u{062F}":
            case "\u{06CC}\u{062F}":
            case "\u{06CC}\u{0645}":
            case "\u{0627}\u{0645}":
            case "\u{062F}":
            case "\u{0645}":
                if (!$this->removeVerbPersonEndings || !$this->inR1($position)) {
                    return false;
                }
                $this->word = $base;
                break;

            // Specific past-3sg stem fixes
            //   RAFTAM  RAFTI  RAFTIM  RAFTID  RAFTAND
            //      replace with RAFT
            case "\u{0631}\u{0641}\u{062A}\u{0645}":
            case "\u{0631}\u{0641}\u{062A}\u{06CC}":
            case "\u{0631}\u{0641}\u{062A}\u{06CC}\u{0645}":
            case "\u{0631}\u{0641}\u{062A}\u{06CC}\u{062F}":
            case "\u{0631}\u{0641}\u{062A}\u{0627}\u{0646}\u{062F}":
                $this->word = $base . "\u{0631}\u{0641}\u{062A}";
                break;

            // Mood/tense markers (HPS)
            //   -NDEH (agent noun -> present root)  -AN (infinitive -N / -AN)
            //      delete if in R1
            case "\u{0646}\u{062F}\u{0647}":
            case "\u{0627}\u{0646}":
                if (!$this->inR1($position)) {
                    return false;
                }
                $this->word = $base;
                $this->removeVerbPersonEndings = true;
                break;

            // -DEH (past participle)
            //      replace with -D if not at the beginning of the word
            case "\u{062F}\u{0647}":
                if ($position === 0) {
                    return false;
                }
                $this->word = $base . "\u{062F}";
                $this->removeVerbPersonEndings = true;
                break;

            // -TEH (past participle)
            //      replace with -T if not at the beginning of the word
            case "\u{062A}\u{0647}":
                if ($position === 0) {
                    return false;
                }
                $this->word = $base . "\u{062A}";
                $this->removeVerbPersonEndings = true;
                break;
        }

        return true;
    }
}
