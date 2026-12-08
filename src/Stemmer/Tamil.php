<?php

namespace Wamania\Snowball\Stemmer;

/**
 * Tamil stemmer.
 *
 * Port of the Snowball tamil stemming algorithm (Snowball 3.1.0,
 * https://snowballstem.org/), by Damodharan Rajalingam.
 *
 * The Snowball algorithms are licensed under the BSD 3-Clause license, see NOTICE.
 */
class Tamil extends Stem
{
    /**
     * Uyir: independent vowels
     */
    private const A = "\u{0B85}";
    private const AA = "\u{0B86}";
    private const I = "\u{0B87}";
    private const II = "\u{0B88}";
    private const U = "\u{0B89}";
    private const UU = "\u{0B8A}";
    private const E = "\u{0B8E}";
    private const EE = "\u{0B8F}";
    private const AI = "\u{0B90}";
    private const O = "\u{0B92}";
    private const OO = "\u{0B93}";
    private const AU = "\u{0B94}";

    /**
     * Consonants (the .sbl's tha is TA, its llla is ZHA)
     */
    private const KA = "\u{0B95}";
    private const NGA = "\u{0B99}";
    private const CA = "\u{0B9A}";
    private const NYA = "\u{0B9E}";
    private const TTA = "\u{0B9F}";
    private const NNA = "\u{0BA3}";
    private const TA = "\u{0BA4}";
    private const NA = "\u{0BA8}";
    private const NNNA = "\u{0BA9}";
    private const PA = "\u{0BAA}";
    private const MA = "\u{0BAE}";
    private const YA = "\u{0BAF}";
    private const RA = "\u{0BB0}";
    private const RRA = "\u{0BB1}";
    private const LA = "\u{0BB2}";
    private const LLA = "\u{0BB3}";
    private const ZHA = "\u{0BB4}";
    private const VA = "\u{0BB5}";

    /**
     * Dependent vowel signs
     */
    private const VS_AA = "\u{0BBE}";
    private const VS_I = "\u{0BBF}";
    private const VS_II = "\u{0BC0}";
    private const VS_U = "\u{0BC1}";
    private const VS_UU = "\u{0BC2}";
    private const VS_E = "\u{0BC6}";
    private const VS_EE = "\u{0BC7}";
    private const VS_AI = "\u{0BC8}";
    private const VS_O = "\u{0BCA}";
    private const VS_OO = "\u{0BCB}";

    /**
     * Pulli (virama)
     */
    private const PULLI = "\u{0BCD}";

    /**
     * Actions of a matched suffix: replace it, or replace it only if the condition holds
     */
    private const REPLACE = 0;
    private const NOT_AFTER_VOWEL_SIGN = 1;
    private const AFTER_I_OR_AI = 2;
    private const DOUBLE_TA = 3;
    private const NGA_ENDING = 4;
    private const UNG_PLURAL = 5;
    private const NOT_AFTER_MA = 6;
    private const MIN_LENGTH_7 = 7;
    private const NOT_AFTER_INDEPENDENT_VOWEL = 8;
    private const NOT_AFTER_CA = 9;
    private const AFTER_PULLI = 10;

    /**
     * The dependent vowel signs except pulli: vs_aa vs_i vs_ii vs_e vs_ee vs_u vs_uu vs_ai
     */
    protected static $vowels = array(
        self::VS_AA, self::VS_I, self::VS_II, self::VS_E, self::VS_EE, self::VS_U, self::VS_UU, self::VS_AI,
    );

    /**
     * Independent vowels: a aa i ii u uu e ee ai o oo au
     * @var array<string, bool>
     */
    private static $independentVowels = array(
        self::A => true, self::AA => true, self::I => true, self::II => true, self::U => true, self::UU => true,
        self::E => true, self::EE => true, self::AI => true, self::O => true, self::OO => true, self::AU => true,
    );

    /**
     * Hard consonants: ka ca tta tha pa rra
     * @var array<string, bool>
     */
    private static $hardConsonants = array(
        self::KA => true, self::CA => true, self::TTA => true, self::TA => true, self::PA => true, self::RRA => true,
    );

    /**
     * Soft and medium consonants: ya ra la va zha lla nya nna na ma nnna
     * @var array<string, bool>
     */
    private static $softConsonants = array(
        self::YA => true, self::RA => true, self::LA => true, self::VA => true, self::ZHA => true, self::LLA => true,
        self::NYA => true, self::NNA => true, self::NA => true, self::MA => true, self::NNNA => true,
    );

    /**
     * Consonants of the question and pronoun prefixes: ka ca tha va na pa ma ya nga nya
     * @var array<string, bool>
     */
    private static $prefixConsonants = array(
        self::KA => true, self::CA => true, self::TA => true, self::VA => true, self::NA => true,
        self::PA => true, self::MA => true, self::YA => true, self::NGA => true, self::NYA => true,
    );

    /**
     * Vowels of the pronoun prefixes: a i u
     * @var array<string, bool>
     */
    private static $pronounVowels = array(self::A => true, self::I => true, self::U => true);

    /**
     * fix_va_start: va + vowel sign at the start of the word becomes the independent vowel
     * @var array<string, string>
     */
    private static $vaStarts = array(
        self::VA.self::VS_OO => self::OO,
        self::VA.self::VS_O => self::O,
        self::VA.self::VS_U => self::U,
        self::VA.self::VS_UU => self::UU,
    );

    /**
     * Vowel signs of the question suffixes: vs_oo vs_ee vs_aa
     * @var array<string, bool>
     */
    private static $questionSigns = array(self::VS_OO => true, self::VS_EE => true, self::VS_AA => true);

    /**
     * fix_ending: groups of endings with their action and replacement
     * @var array<int, array{int, string, string[]}>
     */
    private static $fixEndingGroups = array(
        // '{na}{pulli}' '{na}{pulli}{ta}' '{na}{pulli}{ta}{pulli}' ( delete )
        array(self::REPLACE, '', array(self::NA.self::PULLI, self::NA.self::PULLI.self::TA, self::NA.self::PULLI.self::TA.self::PULLI)),
        // '{ya}{pulli}' ( test among('{vs_ai}' '{vs_i}' '{vs_ii}') delete )
        array(self::AFTER_I_OR_AI, '', array(self::YA.self::PULLI)),
        // '{tta}{pulli}{pa}{pulli}' '{tta}{pulli}{ka}{pulli}' ( <- '{lla}{pulli}' )
        array(self::REPLACE, self::LLA.self::PULLI, array(
            self::TTA.self::PULLI.self::PA.self::PULLI, self::TTA.self::PULLI.self::KA.self::PULLI,
        )),
        // '{nnna}{pulli}{rra}{pulli}' '{rra}{pulli}{ka}{pulli}' ( <- '{la}{pulli}' )
        array(self::REPLACE, self::LA.self::PULLI, array(
            self::NNNA.self::PULLI.self::RRA.self::PULLI, self::RRA.self::PULLI.self::KA.self::PULLI,
        )),
        // '{tta}{pulli}{tta}{pulli}' ( <- '{tta}{vs_u}' )
        array(self::REPLACE, self::TTA.self::VS_U, array(self::TTA.self::PULLI.self::TTA.self::PULLI)),
        // '{ta}{pulli}{ta}{pulli}' ( found_vetrumai_urupu not '{vs_ai}' <- '{ma}{pulli}' )
        array(self::DOUBLE_TA, self::MA.self::PULLI, array(self::TA.self::PULLI.self::TA.self::PULLI)),
        // '{vs_u}{ka}{pulli}' '{vs_u}{ka}{pulli}{ka}{pulli}' ( <- '{pulli}' )
        array(self::REPLACE, self::PULLI, array(self::VS_U.self::KA.self::PULLI, self::VS_U.self::KA.self::PULLI.self::KA.self::PULLI)),
        // '{va}' '{ya}' '{va}{pulli}' ( delete )
        array(self::REPLACE, '', array(self::VA, self::YA, self::VA.self::PULLI)),
        // '{nnna}{vs_u}' ( not among(vowel signs) delete )
        array(self::NOT_AFTER_VOWEL_SIGN, '', array(self::NNNA.self::VS_U)),
        // '{nga}{pulli}' ( among('{vs_ai}' (delete) '{pulli}' (delete) '' (<- '{ma}{pulli}')) )
        array(self::NGA_ENDING, self::MA.self::PULLI, array(self::NGA.self::PULLI)),
    );

    /**
     * remove_plural_suffix: groups of suffixes with their action and replacement
     * @var array<int, array{int, string, string[]}>
     */
    private static $pluralGroups = array(
        // '{vs_u}{nga}{pulli}{ka}{lla}{pulli}'
        //   ( ( among(hard consonants) <- '{vs_u}{nga}{pulli}' ) or <- '{pulli}' )
        array(self::UNG_PLURAL, self::PULLI, array(self::VS_U.self::NGA.self::PULLI.self::KA.self::LLA.self::PULLI)),
        // '{rra}{pulli}{ka}{lla}{pulli}' ( <- '{la}{pulli}' )
        array(self::REPLACE, self::LA.self::PULLI, array(self::RRA.self::PULLI.self::KA.self::LLA.self::PULLI)),
        // '{tta}{pulli}{ka}{lla}{pulli}' ( <- '{lla}{pulli}' )
        array(self::REPLACE, self::LLA.self::PULLI, array(self::TTA.self::PULLI.self::KA.self::LLA.self::PULLI)),
        // '{ka}{lla}{pulli}' ( delete )
        array(self::REPLACE, '', array(self::KA.self::LLA.self::PULLI)),
    );

    /**
     * remove_common_word_endings: groups of endings with their action and replacement
     * @var array<int, array{int, string, string[]}>
     */
    private static $commonWordEndingGroups = array(
        // ( <- '{pulli}' )
        array(self::REPLACE, self::PULLI, array(
            self::VS_U.self::TTA.self::NNNA.self::PULLI,
            self::VS_I.self::LA.self::PULLI.self::LA.self::VS_AI,
            self::VS_I.self::TTA.self::MA.self::PULLI,
            self::VS_I.self::NNNA.self::PULLI.self::RRA.self::VS_I,
            self::VS_AA.self::KA.self::VS_I,
            self::VS_AA.self::KA.self::VS_I.self::YA,
            self::VS_E.self::NNNA.self::PULLI.self::RRA.self::VS_U,
            self::VS_U.self::LLA.self::PULLI.self::LLA,
            self::VS_U.self::TTA.self::VS_AI.self::YA,
            self::VS_U.self::TTA.self::VS_AI,
            self::VS_E.self::NNNA.self::VS_U.self::MA.self::PULLI,
            self::VS_E.self::NNNA,
        )),
        // '{la}{pulli}{la}' ( not among(vowel signs) <- '{pulli}' )
        array(self::NOT_AFTER_VOWEL_SIGN, self::PULLI, array(self::LA.self::PULLI.self::LA)),
        // ( delete )
        array(self::REPLACE, '', array(
            self::PA.self::TTA.self::VS_U,
            self::PA.self::TTA.self::PULLI.self::TTA,
            self::PA.self::TTA.self::PULLI.self::TTA.self::VS_U,
            self::PA.self::TTA.self::PULLI.self::TTA.self::TA.self::VS_U,
            self::PA.self::TTA.self::PULLI.self::TTA.self::NNA,
            self::KA.self::VS_U.self::RA.self::VS_I.self::YA,
            self::PA.self::RRA.self::PULLI.self::RRA.self::VS_I,
            self::VA.self::VS_I.self::TTA.self::VS_U,
            self::VA.self::VS_I.self::TTA.self::PULLI.self::TTA.self::VS_U,
            self::PA.self::TTA.self::VS_I.self::TA.self::VS_AA.self::NNNA,
            self::PA.self::TTA.self::VS_I,
            self::TA.self::VS_AA.self::NNNA,
            self::VS_E.self::LA.self::PULLI.self::LA.self::VS_AA.self::MA.self::PULLI,
        )),
    );

    /**
     * remove_vetrumai_urupukal (case suffixes): groups of suffixes with their action and replacement
     * @var array<int, array{int, string, string[]}>
     */
    private static $caseSuffixGroups = array(
        // '{nnna}{vs_ai}' ( delete )
        array(self::REPLACE, '', array(self::NNNA.self::VS_AI)),
        // ( <- '{pulli}' )
        array(self::REPLACE, self::PULLI, array(
            self::VS_O.self::TTA.self::VS_U,
            self::VS_OO.self::TTA.self::VS_U,
            self::VS_I.self::LA.self::PULLI,
            self::VS_I.self::RRA.self::PULLI,
            self::VS_I.self::NNNA.self::PULLI.self::RRA.self::VS_U,
            self::VS_I.self::RA.self::VS_U.self::NA.self::PULLI.self::TA.self::VS_U,
            self::VA.self::VS_I.self::TTA,
            self::VS_AA.self::LA.self::PULLI,
            self::VS_U.self::TTA.self::VS_AI,
            self::VS_AA.self::MA.self::LA.self::PULLI,
            self::VS_U.self::LLA.self::PULLI,
        )),
        // '{vs_i}{nnna}{pulli}' ( not '{ma}' <- '{pulli}' )
        array(self::NOT_AFTER_MA, self::PULLI, array(self::VS_I.self::NNNA.self::PULLI)),
        // '{vs_i}{tta}{ma}{pulli}' ( $(len >= 7) <- '{pulli}' )
        array(self::MIN_LENGTH_7, self::PULLI, array(self::VS_I.self::TTA.self::MA.self::PULLI)),
        // '{la}{pulli}' ( not among(vowel signs) <- '{pulli}' )
        array(self::NOT_AFTER_VOWEL_SIGN, self::PULLI, array(self::LA.self::PULLI)),
        // ( delete )
        array(self::REPLACE, '', array(
            self::KA.self::NNA.self::PULLI,
            self::MA.self::VS_U.self::NNNA.self::PULLI,
            self::MA.self::VS_EE.self::LA.self::PULLI,
            self::MA.self::VS_EE.self::RRA.self::PULLI,
            self::KA.self::VS_II.self::ZHA.self::PULLI,
        )),
        // '{ta}{vs_u}' ( not among(vowel signs) delete )
        array(self::NOT_AFTER_VOWEL_SIGN, '', array(self::TA.self::VS_U)),
        // '{vs_ii}' ( <- '{vs_i}' )
        array(self::REPLACE, self::VS_I, array(self::VS_II)),
    );

    /**
     * remove_tense_suffix: groups of suffixes with their action and replacement
     * @var array<int, array{int, string, string[]}>
     */
    private static $tenseSuffixGroups = array(
        // ( delete )
        array(self::REPLACE, '', array(
            self::KA.self::VS_O.self::NNA.self::PULLI.self::TTA.self::VS_I.self::RA.self::PULLI,
            self::PA.self::TTA.self::VS_U,
            self::MA.self::VS_AA.self::RA.self::PULLI,
            self::MA.self::VS_I.self::NNNA.self::PULLI,
            self::NNNA.self::NNNA.self::PULLI,
            self::NNNA.self::VS_AA.self::NNNA.self::PULLI,
            self::NNNA.self::VS_AA.self::LLA.self::PULLI,
            self::NNNA.self::VS_AA.self::RA.self::PULLI,
            self::NNNA.self::LLA.self::PULLI,
            self::VA.self::LLA.self::PULLI,
            self::NNNA.self::RA.self::PULLI,
            self::VA.self::RA.self::PULLI,
            self::NNNA,
            self::PA,
            self::KA,
            self::TA,
            self::YA,
            self::PA.self::NNNA.self::PULLI,
            self::PA.self::LLA.self::PULLI,
            self::PA.self::RA.self::PULLI,
            self::VS_I.self::RRA.self::PULLI.self::RRA.self::VS_U,
            self::PA.self::MA.self::PULLI,
            self::NNNA.self::MA.self::PULLI,
            self::TA.self::VS_U.self::MA.self::PULLI,
            self::RRA.self::VS_U.self::MA.self::PULLI,
            self::KA.self::VS_U.self::MA.self::PULLI,
            self::NNNA.self::VS_E.self::NNNA.self::PULLI,
            self::NNNA.self::VS_AI,
            self::VA.self::VS_AI,
        )),
        // '{va}{nnna}{pulli}' ( not among(independent vowels) delete )
        array(self::NOT_AFTER_INDEPENDENT_VOWEL, '', array(self::VA.self::NNNA.self::PULLI)),
        // '{ta}{vs_u}' ( not among(vowel signs) delete )
        array(self::NOT_AFTER_VOWEL_SIGN, '', array(self::TA.self::VS_U)),
        // '{vs_aa}{nnna}{pulli}' ( not '{ca}' <- '{pulli}' )
        array(self::NOT_AFTER_CA, self::PULLI, array(self::VS_AA.self::NNNA.self::PULLI)),
        // ( <- '{pulli}' )
        array(self::REPLACE, self::PULLI, array(
            self::VS_AA.self::LLA.self::PULLI,
            self::VS_AA.self::RA.self::PULLI,
            self::VS_EE.self::NNNA.self::PULLI,
            self::VS_AA,
            self::VS_AA.self::MA.self::PULLI,
            self::VS_E.self::MA.self::PULLI,
            self::VS_EE.self::MA.self::PULLI,
            self::VS_OO.self::MA.self::PULLI,
            self::TTA.self::VS_U.self::MA.self::PULLI,
            self::VS_AA.self::YA.self::PULLI,
            self::NNNA.self::VS_I.self::RA.self::PULLI,
            self::VS_II.self::RA.self::PULLI,
            self::VS_II.self::YA.self::RA.self::PULLI,
        )),
        // '{ka}{vs_u}' ( test '{pulli}' delete )
        array(self::AFTER_PULLI, '', array(self::KA.self::VS_U)),
    );

    /**
     * remove_tense_suffix: present tense markers, deleted after the other tense suffixes
     * @var string[]
     */
    private static $presentTenseSuffixes = array(
        self::VS_AA.self::NA.self::VS_I.self::NNNA.self::PULLI.self::RRA,
        self::VS_AA.self::NA.self::VS_I.self::NNNA.self::PULLI.self::RRA.self::PULLI,
        self::KA.self::VS_I.self::NNNA.self::PULLI.self::RRA,
        self::KA.self::VS_I.self::NNNA.self::PULLI.self::RRA.self::PULLI,
        self::KA.self::VS_I.self::RRA,
        self::KA.self::VS_I.self::RRA.self::PULLI,
    );

    /**
     * For each suffix table, its suffixes sorted longest first
     * @var array<string, string[]>
     */
    private $suffixes = array();

    /**
     * For each suffix table, the action and replacement of each suffix
     * @var array<string, array<string, array{int, string}>>
     */
    private $actions = array();

    /**
     * Present tense markers, longest first
     * @var string[]
     */
    private $sortedPresentTenseSuffixes = array();

    /**
     * Set when a case suffix (vetrumai urupu) has been removed
     * @var bool
     */
    private $foundCaseSuffix = false;

    public function __construct()
    {
        parent::__construct();

        $tables = array(
            'fixEnding' => self::$fixEndingGroups,
            'plural' => self::$pluralGroups,
            'commonWordEnding' => self::$commonWordEndingGroups,
            'caseSuffix' => self::$caseSuffixGroups,
            'tenseSuffix' => self::$tenseSuffixGroups,
        );
        foreach ($tables as $table => $groups) {
            $actions = array();
            foreach ($groups as $group) {
                foreach ($group[2] as $suffix) {
                    $actions[$suffix] = array($group[0], $group[1]);
                }
            }
            $this->actions[$table] = $actions;
            $this->suffixes[$table] = $this->longestFirst(array_keys($actions));
        }
        $this->sortedPresentTenseSuffixes = $this->longestFirst(self::$presentTenseSuffixes);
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
        $this->foundCaseSuffix = false;

        $this->fixEnding();
        if (!$this->hasMinLength()) {
            return $this->word;
        }

        $this->removeQuestionPrefixes();
        $this->removePronounPrefixes();
        $this->removeQuestionSuffixes();
        $this->removeUm();
        $this->removeCommonWordEndings();
        $this->removeVetrumaiUrupukal();
        $this->removePluralSuffix();
        $this->removeCommandSuffixes();
        $this->removeTenseSuffixes();

        return $this->word;
    }

    /**
     * define has_min_length as ( $(len > 4) )
     *
     * @return bool
     */
    private function hasMinLength()
    {
        return mb_strlen($this->word, 'UTF-8') > 4;
    }

    /**
     * define fix_va_start as (
     *  [substring] among ( '{va}{vs_oo}' ( <- '{oo}' ) '{va}{vs_o}' ( <- '{o}' )
     *                      '{va}{vs_u}' ( <- '{u}' ) '{va}{vs_uu}' ( <- '{uu}' ) )
     * )
     */
    private function fixVaStart()
    {
        foreach (self::$vaStarts as $start => $vowel) {
            if (str_starts_with($this->word, $start)) {
                $this->word = $vowel.substr($this->word, strlen($start));

                return;
            }
        }
    }

    /**
     * define remove_question_prefixes as (
     *  [ ('{e}') among('{ka}' '{ca}' '{tha}' '{va}' '{na}' '{pa}' '{ma}' '{ya}' '{nga}' '{nya}') '{pulli}' ] delete
     *  do fix_va_start
     * )
     */
    private function removeQuestionPrefixes()
    {
        $prefix = mb_substr($this->word, 0, 3, 'UTF-8');
        $letters = $this->letters($prefix);
        if (count($letters) === 3 && $letters[0] === self::E
            && isset(self::$prefixConsonants[$letters[1]]) && $letters[2] === self::PULLI) {
            $this->word = (string) substr($this->word, strlen($prefix));
            $this->fixVaStart();
        }
    }

    /**
     * define remove_pronoun_prefixes as (
     *  [ among('{a}' '{i}' '{u}') among('{ka}' '{ca}' '{tha}' '{va}' '{na}' '{pa}' '{ma}' '{ya}' '{nga}' '{nya}') '{pulli}' ] delete
     *  do fix_va_start
     * )
     */
    private function removePronounPrefixes()
    {
        $prefix = mb_substr($this->word, 0, 3, 'UTF-8');
        $letters = $this->letters($prefix);
        if (count($letters) === 3 && isset(self::$pronounVowels[$letters[0]])
            && isset(self::$prefixConsonants[$letters[1]]) && $letters[2] === self::PULLI) {
            $this->word = (string) substr($this->word, strlen($prefix));
            $this->fixVaStart();
        }
    }

    /**
     * define remove_question_suffixes as (
     *  has_min_length
     *  backwards ( do ( [ among('{vs_oo}' '{vs_ee}' '{vs_aa}') ] <- '{pulli}' ) )
     *  do fix_endings
     * )
     */
    private function removeQuestionSuffixes()
    {
        if (!$this->hasMinLength()) {
            return;
        }

        $last = mb_substr($this->word, -1, 1, 'UTF-8');
        if (isset(self::$questionSigns[$last])) {
            $this->replaceSuffix($last, self::PULLI);
        }

        $this->fixEndings();
    }

    /**
     * define remove_um as (
     *  has_min_length
     *  backwards ( [ '{vs_u}{ma}{pulli}' ] <- '{pulli}' )
     *  do fix_ending
     * )
     */
    private function removeUm()
    {
        if (!$this->hasMinLength() || !str_ends_with($this->word, self::VS_U.self::MA.self::PULLI)) {
            return;
        }

        $this->replaceSuffix(self::VS_U.self::MA.self::PULLI, self::PULLI);
        $this->fixEnding();
    }

    /**
     * define remove_common_word_endings as (
     *  has_min_length
     *  backwards ( [substring] among ( ... ) )
     *  do fix_endings
     * )
     */
    private function removeCommonWordEndings()
    {
        if (!$this->hasMinLength() || !$this->applySuffixTable('commonWordEnding')) {
            return;
        }

        $this->fixEndings();
    }

    /**
     * define remove_vetrumai_urupukal as (
     *  unset found_vetrumai_urupu
     *  has_min_length
     *  backwards (
     *   ( test ( [substring] among ( ... ) )
     *     or
     *     test ( [ '{vs_ai}' ( (not among(hard consonants)) or (test (among(hard consonants) '{pulli}')) ) ] <- '{pulli}' )
     *   )
     *   (set found_vetrumai_urupu)
     *   do ( [ '{vs_i}{nnna}{pulli}' ] <- '{pulli}' )
     *  )
     *  do fix_endings
     * )
     */
    private function removeVetrumaiUrupukal()
    {
        $this->foundCaseSuffix = false;
        if (!$this->hasMinLength()) {
            return;
        }

        if (!$this->applySuffixTable('caseSuffix')) {
            if (!str_ends_with($this->word, self::VS_AI)) {
                return;
            }
            $letters = $this->letters($this->word);
            $count = count($letters);
            $before = $count >= 2 ? $letters[$count - 2] : '';
            $beforeBefore = $count >= 3 ? $letters[$count - 3] : '';
            if (isset(self::$hardConsonants[$before]) && $beforeBefore !== self::PULLI) {
                return;
            }
            $this->replaceSuffix(self::VS_AI, self::PULLI);
        }

        $this->foundCaseSuffix = true;
        if (str_ends_with($this->word, self::VS_I.self::NNNA.self::PULLI)) {
            $this->replaceSuffix(self::VS_I.self::NNNA.self::PULLI, self::PULLI);
        }

        $this->fixEndings();
    }

    /**
     * define remove_plural_suffix as ( backwards ( [substring] among ( ... ) ) )
     */
    private function removePluralSuffix()
    {
        $this->applySuffixTable('plural');
    }

    /**
     * define remove_command_suffixes as (
     *  has_min_length
     *  backwards ( [ among('{pa}{vs_i}' '{va}{vs_i}') ] delete )
     * )
     */
    private function removeCommandSuffixes()
    {
        if (!$this->hasMinLength()) {
            return;
        }

        foreach (array(self::PA.self::VS_I, self::VA.self::VS_I) as $suffix) {
            if (str_ends_with($this->word, $suffix)) {
                $this->replaceSuffix($suffix, '');

                return;
            }
        }
    }

    /**
     * define remove_tense_suffixes as ( repeat remove_tense_suffix )
     */
    private function removeTenseSuffixes()
    {
        while ($this->removeTenseSuffix()) {
            // repeat until no tense suffix is removed
        }
    }

    /**
     * define remove_tense_suffix as (
     *  unset found_a_match
     *  has_min_length
     *  backwards (
     *   do ( test ( [substring] among ( ... ) ) (set found_a_match) )
     *   do ( [among('{vs_aa}{na}{vs_i}{nnna}{pulli}{rra}' ... '{ka}{vs_i}{rra}{pulli}')] delete (set found_a_match) )
     *  )
     *  do fix_endings
     *  found_a_match
     * )
     *
     * @return bool true if a tense suffix was removed
     */
    private function removeTenseSuffix()
    {
        if (!$this->hasMinLength()) {
            return false;
        }

        $found = $this->applySuffixTable('tenseSuffix');

        foreach ($this->sortedPresentTenseSuffixes as $suffix) {
            if (str_ends_with($this->word, $suffix)) {
                $this->replaceSuffix($suffix, '');
                $found = true;
                break;
            }
        }

        $this->fixEndings();

        return $found;
    }

    /**
     * define fix_endings as ( do repeat fix_ending )
     */
    private function fixEndings()
    {
        while ($this->fixEnding()) {
            // repeat until no ending is fixed
        }
    }

    /**
     * define fix_ending as (
     *  $(len > 3)
     *  backwards (
     *   ( [substring] among ( ... ) )
     *   or
     *   ( [ '{pulli}'
     *     ( ( among(hard consonants) try ( '{pulli}' among(hard consonants) ) ] delete )
     *       or
     *       ( among('{ya}' '{ra}' '{la}' '{va}' '{zha}' '{lla}' '{nya}' '{nna}' '{na}' '{ma}' '{nnna}') ] '{pulli}' delete )
     *       or
     *       ( test among(vowel signs, '{pulli}') ] delete )
     *     )
     *   )
     *  )
     * )
     *
     * @return bool true if an ending was fixed
     */
    private function fixEnding()
    {
        if (mb_strlen($this->word, 'UTF-8') <= 3) {
            return false;
        }

        if ($this->applySuffixTable('fixEnding')) {
            return true;
        }

        if (!str_ends_with($this->word, self::PULLI)) {
            return false;
        }

        $letters = $this->letters($this->word);
        $count = count($letters);
        $before = $letters[$count - 2];
        $beforeBefore = $count >= 3 ? $letters[$count - 3] : '';

        // hard consonant + pulli, optionally preceded by another hard consonant + pulli
        if (isset(self::$hardConsonants[$before])) {
            if ($beforeBefore === self::PULLI && $count >= 4 && isset(self::$hardConsonants[$letters[$count - 4]])) {
                $this->replaceSuffix($letters[$count - 4].self::PULLI.$before.self::PULLI, '');
            } else {
                $this->replaceSuffix($before.self::PULLI, '');
            }

            return true;
        }

        // pulli + soft or medium consonant + pulli: remove the consonant and the last pulli
        if (isset(self::$softConsonants[$before]) && $beforeBefore === self::PULLI) {
            $this->replaceSuffix($before.self::PULLI, '');

            return true;
        }

        // pulli after a vowel sign or another pulli: remove it
        if (isset($this->vowelSet[$before]) || $before === self::PULLI) {
            $this->replaceSuffix(self::PULLI, '');

            return true;
        }

        return false;
    }

    /**
     * Finds the longest suffix of the given table and applies its action, if its condition holds
     * (a failing condition does not fall back to a shorter suffix).
     *
     * @param string $table
     *
     * @return bool true if a suffix was replaced
     */
    private function applySuffixTable($table)
    {
        foreach ($this->suffixes[$table] as $suffix) {
            if (str_ends_with($this->word, $suffix)) {
                list($action, $replacement) = $this->actions[$table][$suffix];

                return $this->applyAction($suffix, $action, $replacement);
            }
        }

        return false;
    }

    /**
     * Replaces the given suffix if the condition of the action holds
     *
     * @param string $suffix
     * @param int $action
     * @param string $replacement
     *
     * @return bool true if the suffix was replaced
     */
    private function applyAction($suffix, $action, $replacement)
    {
        $before = $this->letterBefore($suffix);

        switch ($action) {
            case self::NOT_AFTER_VOWEL_SIGN:
                if (isset($this->vowelSet[$before])) {
                    return false;
                }
                break;
            case self::AFTER_I_OR_AI:
                // test among('{vs_ai}' '{vs_i}' '{vs_ii}')
                if ($before !== self::VS_AI && $before !== self::VS_I && $before !== self::VS_II) {
                    return false;
                }
                break;
            case self::DOUBLE_TA:
                // found_vetrumai_urupu not '{vs_ai}'
                if (!$this->foundCaseSuffix || $before === self::VS_AI) {
                    return false;
                }
                break;
            case self::NGA_ENDING:
                // '{vs_ai}' ( delete ) '{pulli}' ( delete ) '' ( <- '{ma}{pulli}' )
                if ($before === self::VS_AI || $before === self::PULLI) {
                    $replacement = '';
                }
                break;
            case self::UNG_PLURAL:
                // ( among(hard consonants) <- '{vs_u}{nga}{pulli}' ) or <- '{pulli}'
                if (isset(self::$hardConsonants[$before])) {
                    $replacement = self::VS_U.self::NGA.self::PULLI;
                }
                break;
            case self::NOT_AFTER_MA:
                if ($before === self::MA) {
                    return false;
                }
                break;
            case self::MIN_LENGTH_7:
                if (mb_strlen($this->word, 'UTF-8') < 7) {
                    return false;
                }
                break;
            case self::NOT_AFTER_INDEPENDENT_VOWEL:
                if (isset(self::$independentVowels[$before])) {
                    return false;
                }
                break;
            case self::NOT_AFTER_CA:
                if ($before === self::CA) {
                    return false;
                }
                break;
            case self::AFTER_PULLI:
                if ($before !== self::PULLI) {
                    return false;
                }
                break;
        }

        $this->replaceSuffix($suffix, $replacement);

        return true;
    }

    /**
     * Returns the letter before the given suffix of the word, or '' if the suffix is the whole word
     *
     * @param string $suffix
     *
     * @return string
     */
    private function letterBefore($suffix)
    {
        $rest = substr($this->word, 0, strlen($this->word) - strlen($suffix));
        if ($rest === '' || $rest === false) {
            return '';
        }

        return mb_substr($rest, -1, 1, 'UTF-8');
    }

    /**
     * Replaces the given suffix of the word
     *
     * @param string $suffix
     * @param string $replacement
     */
    private function replaceSuffix($suffix, $replacement)
    {
        $this->word = substr($this->word, 0, strlen($this->word) - strlen($suffix)).$replacement;
    }

    /**
     * Sorts strings longest first
     *
     * @param string[] $strings
     *
     * @return string[]
     */
    private function longestFirst(array $strings)
    {
        usort($strings, function ($a, $b) {
            return strlen($b) - strlen($a);
        });

        return $strings;
    }
}
