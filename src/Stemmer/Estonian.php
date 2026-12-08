<?php

namespace Wamania\Snowball\Stemmer;

/**
 * Estonian stemmer.
 *
 * Port of the Snowball estonian stemming algorithm (Snowball 3.1.0,
 * https://snowballstem.org/), by Linda Freienthal.
 *
 * The Snowball algorithms are licensed under the BSD 3-Clause license, see NOTICE.
 */
class Estonian extends Stem
{
    /**
     * All estonian vowels (grouping V1)
     */
    protected static $vowels = array('a', 'e', 'i', 'o', 'u', 'õ', 'ä', 'ö', 'ü');

    /**
     * Grouping RV: the vowels a, e, i, o, u and the apostrophe
     * @var array<string, bool>
     */
    private static $rvGroup = array('a' => true, 'e' => true, 'i' => true, 'o' => true, 'u' => true, "'" => true);

    /**
     * Grouping KI: k p t g b d s h f š z ž
     * @var array<string, bool>
     */
    private static $kiGroup = array(
        'k' => true, 'p' => true, 't' => true, 'g' => true, 'b' => true, 'd' => true,
        's' => true, 'h' => true, 'f' => true, 'š' => true, 'z' => true, 'ž' => true,
    );

    /**
     * Grouping GI: c j l m n q r v w x a e i o u õ ä ö ü
     * @var array<string, bool>
     */
    private static $giGroup = array(
        'c' => true, 'j' => true, 'l' => true, 'm' => true, 'n' => true, 'q' => true, 'r' => true,
        'v' => true, 'w' => true, 'x' => true, 'a' => true, 'e' => true, 'i' => true, 'o' => true,
        'u' => true, 'õ' => true, 'ä' => true, 'ö' => true, 'ü' => true,
    );

    /**
     * LONGV: the long (doubled) vowels
     * @var array<string, bool>
     */
    private static $longVowels = array(
        'aa' => true, 'ee' => true, 'ii' => true, 'oo' => true, 'uu' => true,
        'ää' => true, 'öö' => true, 'üü' => true, 'õõ' => true,
    );

    /**
     * verb_exceptions: the replacement and the irregular verb forms replaced by it
     * @var array<int, array{string, string[]}>
     */
    private static $verbExceptions = array(
        array('joo', array(
            'joon', 'jood', 'joob', 'joote', 'joome', 'joovad',
            'jõin', 'jõid', 'jõi', 'jõime', 'jõite',
            'joomata', 'juuakse', 'joodakse', 'juua', 'jooma',
        )),
        array('saa', array(
            'saan', 'saad', 'saab', 'saate', 'saame', 'saavad',
            'saaksin', 'saaksid', 'saaks', 'saaksite', 'saaksime',
            'sain', 'said', 'sai', 'saite', 'saime',
            'saamata', 'saadakse', 'saadi', 'saama', 'saada',
        )),
        array('viima', array(
            'viin', 'viid', 'viib', 'viite', 'viime', 'viivad',
            'viiksin', 'viiksid', 'viiks', 'viiksite', 'viiksime',
            'viisin', 'viisite', 'viisime',
            'viimata', 'viiakse', 'viidi', 'viima', 'viia',
        )),
        array('keesi', array(
            'keen', 'keeb', 'keed', 'kees', 'keeme', 'keete', 'keevad',
            'keeksin', 'keeks', 'keeksid', 'keeksime', 'keeksite',
            'keemata', 'keema', 'keeta', 'keedakse',
        )),
        array('löö', array(
            'löön', 'lööd', 'lööb', 'lööme', 'lööte', 'löövad',
            'lööksin', 'lööksid', 'lööks', 'lööksime', 'lööksite',
            'löömata', 'lüüakse', 'löödakse', 'löödi', 'lööma', 'lüüa',
        )),
        // Both looma and lööma have these same past tense forms
        array('lõi', array(
            'lõin', 'lõid', 'lõi', 'lõime', 'lõite',
        )),
        array('loo', array(
            'loon', 'lood', 'loob', 'loome', 'loote', 'loovad',
            'looksin', 'looksid', 'looks', 'looksime', 'looksite',
            'loomata', 'luuakse', 'loodi', 'luua', 'looma',
        )),
        array('käisi', array(
            'käin', 'käib', 'käid', 'käis', 'käime', 'käite', 'käivad',
            'käiksin', 'käiks', 'käiksid', 'käiksime', 'käiksite',
            'käimata', 'käiakse', 'käidi', 'käia', 'käima',
        )),
        array('söö', array(
            'söön', 'sööb', 'sööd', 'sööme', 'sööte', 'söövad',
            'sööksin', 'sööks', 'sööksid', 'sööksime', 'sööksite',
            'sõin', 'sõi', 'sõid', 'sõime', 'sõite',
            'söömata', 'süüakse', 'söödakse', 'söödi', 'sööma', 'süüa',
        )),
        array('too', array(
            'toon', 'tood', 'toob', 'toote', 'toome', 'toovad',
            'tooksin', 'tooksid', 'tooks', 'tooksite', 'tooksime',
            'tõin', 'tõid', 'tõi', 'tõime', 'tõite',
            'toomata', 'tuuakse', 'toodi', 'tooma', 'tuua',
        )),
        array('võisi', array(
            'võin', 'võid', 'võib', 'võime', 'võis', 'võite', 'võivad',
            'võiksin', 'võiksid', 'võiks', 'võiksime', 'võiksite',
            'võimata', 'võidakse', 'võidi', 'võida', 'võima',
        )),
        array('jääma', array(
            'jään', 'jääd', 'jääb', 'jääme', 'jääte', 'jäävad',
            'jääksin', 'jääksid', 'jääks', 'jääksime', 'jääksite',
            'jäime', 'jäite', 'jäin', 'jäid', 'jäi',
            'jäämata', 'jäädakse', 'jääda', 'jääma', 'jäädi',
        )),
        array('müüsi', array(
            'müün', 'müüd', 'müüb', 'müüs', 'müüme', 'müüte', 'müüvad',
            'müüksin', 'müüksid', 'müüks', 'müüksime', 'müüksite',
            'müümata', 'müüakse', 'müüdi', 'müüa', 'müüma',
        )),
        array('luge', array(
            'loeb', 'loen', 'loed', 'loeme', 'loete', 'loevad',
            'loeks', 'loeksin', 'loeksid', 'loeksime', 'loeksite',
        )),
        array('põde', array(
            'põen', 'põeb', 'põed', 'põeme', 'põete', 'põevad',
            'põeksin', 'põeks', 'põeksid', 'põeksime', 'põeksite',
        )),
        array('ladu', array(
            'laon', 'laob', 'laod', 'laome', 'laote', 'laovad',
            'laoksin', 'laoks', 'laoksid', 'laoksime', 'laoksite',
        )),
        array('tegi', array(
            'teeksin', 'teeks', 'teeksid', 'teeksime', 'teeksite',
            'teen', 'teeb', 'teed', 'teeme', 'teete', 'teevad',
            'tegemata', 'tehakse', 'tehti', 'tegema', 'teha',
        )),
        array('nägi', array(
            'näen', 'näeb', 'näed', 'näeme', 'näete', 'näevad',
            'näeksin', 'näeks', 'näeksid', 'näeksime', 'näeksite',
            'nägemata', 'nähakse', 'nähti', 'näha', 'nägema',
        )),
    );

    /**
     * The irregular verb forms with their replacement
     * @var array<string, string>
     */
    private $exceptions = array();

    public function __construct()
    {
        parent::__construct();

        foreach (self::$verbExceptions as $group) {
            foreach ($group[1] as $form) {
                $this->exceptions[$form] = $group[0];
            }
        }
    }

    /**
     * {@inheritdoc}
     */
    public function stem($word)
    {
        if (preg_match('//u', $word) !== 1) {
            return $word;
        }

        $this->word = mb_strtolower($word, 'UTF-8');

        // not verb_exceptions: an irregular verb form is replaced and nothing else is done
        if (isset($this->exceptions[$this->word])) {
            return $this->exceptions[$this->word];
        }

        $this->markRegions();

        $this->emphasis();

        // do ( verb or substantive )
        if (!$this->verb()) {
            $this->substantive();
        }

        $this->undoubleKpt();

        // ['] delete
        if (str_ends_with($this->word, "'")) {
            $this->word = substr($this->word, 0, -1);
        }

        return $this->word;
    }

    /**
     * mark_regions
     * p1 (stored as R1) is the position after the first apostrophe from the third letter on,
     * otherwise the region after the first non-vowel following a vowel,
     * or the end of the word if there is no such position.
     */
    private function markRegions()
    {
        $letters = $this->letters($this->word);
        $length = count($letters);

        $this->r1Index = $length;

        // hop 2  gopast '''
        for ($i = 2; $i < $length; $i++) {
            if ($letters[$i] === "'") {
                $this->r1Index = $i + 1;
                return;
            }
        }

        // gopast V1  gopast non-V1
        for ($i = 0; $i < $length; $i++) {
            if (isset($this->vowelSet[$letters[$i]])) {
                for ($j = $i + 1; $j < $length; $j++) {
                    if (!isset($this->vowelSet[$letters[$j]])) {
                        $this->r1Index = $j + 1;
                        return;
                    }
                }
                return;
            }
        }
    }

    /**
     * emphasis
     * Search for the longest among the following suffixes in R1, preceded by at least 4 letters,
     * and perform the action indicated.
     * gi
     *      delete if preceded by a letter of GI, but not by a long vowel (jookse-me-gi)
     * ki
     *      delete if preceded by a letter of KI (kookki -> kook)
     */
    private function emphasis()
    {
        if (($position = $this->searchIfInR1(array('gi', 'ki'))) === false) {
            return;
        }

        // test hop 4
        if ($position < 4) {
            return;
        }

        $before = $this->letterBefore($position);
        if (str_ends_with($this->word, 'gi')) {
            if (isset(self::$giGroup[$before]) && !$this->longVowelBefore($position)) {
                $this->deleteFrom($position);
            }
        } elseif (isset(self::$kiGroup[$before])) {
            $this->deleteFrom($position);
        }
    }

    /**
     * verb
     * Search for the longest among the following suffixes in R1, and perform the action indicated.
     * nuksin   nuksime   nuksid   nuksite   ksin   ksid   ksime   ksite   mata   takse   dakse
     * taks   daks   sime   site   sin
     *      delete
     * akse
     *      replace with a (tulla-kse)
     * me   da   n   b
     *      delete if preceded by a vowel (V1)
     *
     * @return bool true if a suffix was removed or replaced
     */
    private function verb()
    {
        $position = $this->searchIfInR1(array(
            'nuksime', 'nuksite',
            'nuksin', 'nuksid',
            'ksime', 'ksite', 'takse', 'dakse',
            'ksin', 'ksid', 'mata', 'taks', 'daks', 'akse', 'sime', 'site',
            'sin',
            'me', 'da',
            'n', 'b',
        ));
        if ($position === false) {
            return false;
        }

        $suffix = mb_substr($this->word, $position, null, 'UTF-8');

        if ($suffix === 'akse') {
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8').'a';
            return true;
        }

        if (in_array($suffix, array('me', 'da', 'n', 'b'), true)
            && !isset($this->vowelSet[$this->letterBefore($position)])) {
            return false;
        }

        $this->deleteFrom($position);

        return true;
    }

    /**
     * substantive
     * do special_noun_endings, do case_ending, do plural_three_first_cases,
     * do degrees, do i_plural, do nu
     */
    private function substantive()
    {
        $this->specialNounEndings();
        $this->caseEnding();
        $this->pluralThreeFirstCases();
        $this->degrees();
        $this->iPlural();
        $this->nu();
    }

    /**
     * special_noun_endings
     * Search for the longest among the following suffixes in R1, and perform the action indicated.
     * lasse   last   lane   lasi
     *      replace with lase (teadlasse -> teadlase)
     * misse   mist   mine   misi
     *      replace with mise (tegemine -> tegemise)
     * lisse   list   line   lisi
     *      replace with lise (roheline -> rohelise)
     */
    private function specialNounEndings()
    {
        $position = $this->searchIfInR1(array(
            'lasse', 'misse', 'lisse',
            'last', 'lane', 'lasi', 'mist', 'mine', 'misi', 'list', 'line', 'lisi',
        ));
        if ($position === false) {
            return;
        }

        // lase, mise or lise
        $replacement = mb_substr($this->word, $position, 2, 'UTF-8').'se';
        $this->word = mb_substr($this->word, 0, $position, 'UTF-8').$replacement;
    }

    /**
     * case_ending
     * Search for the longest among the following suffixes in R1, and perform the action indicated.
     * sse   st   le   lt   ga   ks   ta   s   l
     *      delete if preceded by a letter of RV or by a long vowel (saapa-sse, kapsas-t)
     * t
     *      delete if preceded by at least 4 letters (raamatu-t)
     */
    private function caseEnding()
    {
        $position = $this->searchIfInR1(array('sse', 'st', 'le', 'lt', 'ga', 'ks', 'ta', 't', 's', 'l'));
        if ($position === false) {
            return;
        }

        if (mb_substr($this->word, $position, null, 'UTF-8') === 't') {
            // test hop 4
            if ($position < 4) {
                return;
            }
        } elseif (!$this->rvOrLongVowelBefore($position)) {
            return;
        }

        $this->deleteFrom($position);
    }

    /**
     * plural_three_first_cases
     * Search for the longest among the following suffixes in R1, and perform the action indicated.
     * ikkude   ikke   ike
     *      replace with iku (õnnelikkude -> õnneliku)
     * sid
     *      delete if not preceded by a long vowel (auto-sid, but not gaasid)
     * te
     *      if preceded by at least 4 letters:
     *          replace with e if preceded by mis, las or lis (oluliste -> olulise),
     *          leave unchanged if preceded by t,
     *          otherwise delete (ministri-te),
     *      else replace with t (torte -> tort)
     * de   d
     *      delete if preceded by a letter of RV or by a long vowel (lauda-de, voodi-d)
     */
    private function pluralThreeFirstCases()
    {
        $position = $this->searchIfInR1(array('ikkude', 'ikke', 'ike', 'sid', 'te', 'de', 'd'));
        if ($position === false) {
            return;
        }

        $suffix = mb_substr($this->word, $position, null, 'UTF-8');
        $stem = mb_substr($this->word, 0, $position, 'UTF-8');

        switch ($suffix) {
            case 'ikkude':
            case 'ikke':
            case 'ike':
                $this->word = $stem.'iku';
                break;

            case 'sid':
                if (!$this->longVowelBefore($position)) {
                    $this->word = $stem;
                }
                break;

            case 'te':
                if ($position < 4) {
                    $this->word = $stem.'t';
                } elseif (str_ends_with($stem, 'mis') || str_ends_with($stem, 'las') || str_ends_with($stem, 'lis')) {
                    $this->word = $stem.'e';
                } elseif (!str_ends_with($stem, 't')) {
                    $this->word = $stem;
                }
                break;

            default:
                // de, d
                if ($this->rvOrLongVowelBefore($position)) {
                    $this->word = $stem;
                }
        }
    }

    /**
     * degrees
     * Search for the longest among the following suffixes in R1, and perform the action indicated.
     * mai   m
     *      delete if preceded by a letter of RV (heleda-mai, rõõmsa-m)
     * ma
     *      delete (sõit-ma)
     */
    private function degrees()
    {
        $position = $this->searchIfInR1(array('mai', 'ma', 'm'));
        if ($position === false) {
            return;
        }

        if (!str_ends_with($this->word, 'ma') && !isset(self::$rvGroup[$this->letterBefore($position)])) {
            return;
        }

        $this->deleteFrom($position);
    }

    /**
     * i_plural
     * Delete a final i in R1 if preceded by a letter of RV (raama-tu-i)
     */
    private function iPlural()
    {
        if (($position = $this->searchIfInR1(array('i'))) === false) {
            return;
        }

        if (isset(self::$rvGroup[$this->letterBefore($position)])) {
            $this->deleteFrom($position);
        }
    }

    /**
     * nu
     * Search for the following suffixes in R1, and delete them
     * nu   tu   du   va
     */
    private function nu()
    {
        if (($position = $this->searchIfInR1(array('nu', 'tu', 'du', 'va'))) !== false) {
            $this->deleteFrom($position);
        }
    }

    /**
     * undouble_kpt
     * If the word ends in kk, pp or tt followed by a vowel (V1) in R1, undouble the consonant
     * (mõtte -> mõte, hakka -> haka)
     */
    private function undoubleKpt()
    {
        $letters = $this->letters($this->word);
        $length = count($letters);

        // V1 $(p1 <= cursor)
        if ($length < 3 || !isset($this->vowelSet[$letters[$length - 1]]) || $length - 1 < $this->r1Index) {
            return;
        }

        $consonant = $letters[$length - 2];
        if (($consonant === 'k' || $consonant === 'p' || $consonant === 't') && $letters[$length - 3] === $consonant) {
            unset($letters[$length - 2]);
            $this->word = implode('', $letters);
        }
    }

    /**
     * RV or LONGV: the letter before $position is a letter of RV, or the two letters before
     * $position are a long vowel
     *
     * @param int $position
     * @return bool
     */
    private function rvOrLongVowelBefore($position)
    {
        return isset(self::$rvGroup[$this->letterBefore($position)]) || $this->longVowelBefore($position);
    }

    /**
     * LONGV: the two letters before $position are a long vowel
     *
     * @param int $position
     * @return bool
     */
    private function longVowelBefore($position)
    {
        return $position >= 2 && isset(self::$longVowels[mb_substr($this->word, $position - 2, 2, 'UTF-8')]);
    }

    /**
     * The letter before $position, or an empty string at the beginning of the word
     *
     * @param int $position
     * @return string
     */
    private function letterBefore($position)
    {
        return $position > 0 ? mb_substr($this->word, $position - 1, 1, 'UTF-8') : '';
    }

    /**
     * Deletes the end of the word, from $position on
     *
     * @param int $position
     */
    private function deleteFrom($position)
    {
        $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
    }
}
