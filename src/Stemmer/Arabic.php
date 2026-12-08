<?php

namespace Wamania\Snowball\Stemmer;

/**
 * Arabic stemmer.
 *
 * Port of the Snowball arabic stemming algorithm (Snowball 3.1.0,
 * https://snowballstem.org/), by Assem Chelli and Abdelkrim Aries.
 *
 * The Snowball algorithms are licensed under the BSD 3-Clause license, see NOTICE.
 */
class Arabic extends Stem
{
    /**
     * Hamza and the letters carrying a hamza
     */
    private const HAMZA = "\u{0621}";
    private const ALEF_MADDA = "\u{0622}";
    private const ALEF_HAMZA_ABOVE = "\u{0623}";
    private const WAW_HAMZA = "\u{0624}";
    private const ALEF_HAMZA_BELOW = "\u{0625}";
    private const YEH_HAMZA = "\u{0626}";

    /**
     * The Arabic letters
     */
    private const ALEF = "\u{0627}";
    private const BEH = "\u{0628}";
    private const TEH_MARBUTA = "\u{0629}";
    private const TEH = "\u{062A}";
    private const THEH = "\u{062B}";
    private const JEEM = "\u{062C}";
    private const HAH = "\u{062D}";
    private const KHAH = "\u{062E}";
    private const DAL = "\u{062F}";
    private const THAL = "\u{0630}";
    private const REH = "\u{0631}";
    private const ZAIN = "\u{0632}";
    private const SEEN = "\u{0633}";
    private const SHEEN = "\u{0634}";
    private const SAD = "\u{0635}";
    private const DAD = "\u{0636}";
    private const TAH = "\u{0637}";
    private const ZAH = "\u{0638}";
    private const AIN = "\u{0639}";
    private const GHAIN = "\u{063A}";
    private const FEH = "\u{0641}";
    private const QAF = "\u{0642}";
    private const KAF = "\u{0643}";
    private const LAM = "\u{0644}";
    private const MEEM = "\u{0645}";
    private const NOON = "\u{0646}";
    private const HEH = "\u{0647}";
    private const WAW = "\u{0648}";
    private const ALEF_MAKSURA = "\u{0649}";
    private const YEH = "\u{064A}";

    /**
     * Normalize_pre: diacritics (fathatan, dammatan, kasratan, fatha, damma, kasra, shadda, sukun) and
     * kasheeda are deleted, Arabic-Indic digits become ASCII digits, and the presentation forms
     * (shaped forms and Lam-Alef ligatures) become the normal letters
     * @var array<string, string>
     */
    private static $normalizePre = array(
        // strip vocalization
        "\u{064B}" => '', "\u{064C}" => '', "\u{064D}" => '', "\u{064E}" => '',
        "\u{064F}" => '', "\u{0650}" => '', "\u{0651}" => '', "\u{0652}" => '',
        // strip kasheeda
        "\u{0640}" => '',
        // Hindu-Arabic numerals
        "\u{0660}" => '0', "\u{0661}" => '1', "\u{0662}" => '2', "\u{0663}" => '3', "\u{0664}" => '4',
        "\u{0665}" => '5', "\u{0666}" => '6', "\u{0667}" => '7', "\u{0668}" => '8', "\u{0669}" => '9',
        // Shaped forms
        "\u{FE80}" => self::HAMZA,
        "\u{FE83}" => self::ALEF_HAMZA_ABOVE, "\u{FE84}" => self::ALEF_HAMZA_ABOVE,
        "\u{FE87}" => self::ALEF_HAMZA_BELOW, "\u{FE88}" => self::ALEF_HAMZA_BELOW,
        "\u{FE8B}" => self::YEH_HAMZA, "\u{FE8C}" => self::YEH_HAMZA, "\u{FE89}" => self::YEH_HAMZA, "\u{FE8A}" => self::YEH_HAMZA,
        "\u{FE81}" => self::ALEF_MADDA, "\u{FE82}" => self::ALEF_MADDA,
        "\u{FE85}" => self::WAW_HAMZA, "\u{FE86}" => self::WAW_HAMZA,
        "\u{FE8D}" => self::ALEF, "\u{FE8E}" => self::ALEF,
        "\u{FE8F}" => self::BEH, "\u{FE90}" => self::BEH, "\u{FE91}" => self::BEH, "\u{FE92}" => self::BEH,
        "\u{FE93}" => self::TEH_MARBUTA, "\u{FE94}" => self::TEH_MARBUTA,
        "\u{FE97}" => self::TEH, "\u{FE98}" => self::TEH, "\u{FE95}" => self::TEH, "\u{FE96}" => self::TEH,
        "\u{FE9B}" => self::THEH, "\u{FE9C}" => self::THEH, "\u{FE9A}" => self::THEH, "\u{FE99}" => self::THEH,
        "\u{FE9F}" => self::JEEM, "\u{FEA0}" => self::JEEM, "\u{FE9D}" => self::JEEM, "\u{FE9E}" => self::JEEM,
        "\u{FEA3}" => self::HAH, "\u{FEA4}" => self::HAH, "\u{FEA1}" => self::HAH, "\u{FEA2}" => self::HAH,
        "\u{FEA7}" => self::KHAH, "\u{FEA8}" => self::KHAH, "\u{FEA5}" => self::KHAH, "\u{FEA6}" => self::KHAH,
        "\u{FEA9}" => self::DAL, "\u{FEAA}" => self::DAL,
        "\u{FEAB}" => self::THAL, "\u{FEAC}" => self::THAL,
        "\u{FEAD}" => self::REH, "\u{FEAE}" => self::REH,
        "\u{FEAF}" => self::ZAIN, "\u{FEB0}" => self::ZAIN,
        "\u{FEB3}" => self::SEEN, "\u{FEB4}" => self::SEEN, "\u{FEB1}" => self::SEEN, "\u{FEB2}" => self::SEEN,
        "\u{FEB7}" => self::SHEEN, "\u{FEB8}" => self::SHEEN, "\u{FEB5}" => self::SHEEN, "\u{FEB6}" => self::SHEEN,
        "\u{FEBB}" => self::SAD, "\u{FEBC}" => self::SAD, "\u{FEB9}" => self::SAD, "\u{FEBA}" => self::SAD,
        "\u{FEBF}" => self::DAD, "\u{FEC0}" => self::DAD, "\u{FEBD}" => self::DAD, "\u{FEBE}" => self::DAD,
        "\u{FEC3}" => self::TAH, "\u{FEC4}" => self::TAH, "\u{FEC1}" => self::TAH, "\u{FEC2}" => self::TAH,
        "\u{FEC7}" => self::ZAH, "\u{FEC8}" => self::ZAH, "\u{FEC5}" => self::ZAH, "\u{FEC6}" => self::ZAH,
        "\u{FECB}" => self::AIN, "\u{FECC}" => self::AIN, "\u{FEC9}" => self::AIN, "\u{FECA}" => self::AIN,
        "\u{FECF}" => self::GHAIN, "\u{FED0}" => self::GHAIN, "\u{FECD}" => self::GHAIN, "\u{FECE}" => self::GHAIN,
        "\u{FED3}" => self::FEH, "\u{FED4}" => self::FEH, "\u{FED1}" => self::FEH, "\u{FED2}" => self::FEH,
        "\u{FED7}" => self::QAF, "\u{FED8}" => self::QAF, "\u{FED5}" => self::QAF, "\u{FED6}" => self::QAF,
        "\u{FEDB}" => self::KAF, "\u{FEDC}" => self::KAF, "\u{FED9}" => self::KAF, "\u{FEDA}" => self::KAF,
        "\u{FEDF}" => self::LAM, "\u{FEE0}" => self::LAM, "\u{FEDD}" => self::LAM, "\u{FEDE}" => self::LAM,
        "\u{FEE3}" => self::MEEM, "\u{FEE4}" => self::MEEM, "\u{FEE1}" => self::MEEM, "\u{FEE2}" => self::MEEM,
        "\u{FEE7}" => self::NOON, "\u{FEE8}" => self::NOON, "\u{FEE5}" => self::NOON, "\u{FEE6}" => self::NOON,
        "\u{FEEB}" => self::HEH, "\u{FEEC}" => self::HEH, "\u{FEE9}" => self::HEH, "\u{FEEA}" => self::HEH,
        "\u{FEED}" => self::WAW, "\u{FEEE}" => self::WAW,
        "\u{FEEF}" => self::ALEF_MAKSURA, "\u{FEF0}" => self::ALEF_MAKSURA,
        "\u{FEF3}" => self::YEH, "\u{FEF4}" => self::YEH, "\u{FEF1}" => self::YEH, "\u{FEF2}" => self::YEH,
        // Ligatures Lam-Alef
        "\u{FEFB}" => self::LAM.self::ALEF, "\u{FEFC}" => self::LAM.self::ALEF,
        "\u{FEF7}" => self::LAM.self::ALEF_HAMZA_ABOVE, "\u{FEF8}" => self::LAM.self::ALEF_HAMZA_ABOVE,
        "\u{FEF9}" => self::LAM.self::ALEF_HAMZA_BELOW, "\u{FEFA}" => self::LAM.self::ALEF_HAMZA_BELOW,
        "\u{FEF5}" => self::LAM.self::ALEF_MADDA, "\u{FEF6}" => self::LAM.self::ALEF_MADDA,
    );

    /**
     * Normalize_post: the letters carrying a hamza, replaced by hamza at the end of the word
     * @var string[]
     */
    private static $finalHamzas = array(
        self::ALEF_HAMZA_ABOVE, self::ALEF_HAMZA_BELOW, self::ALEF_MADDA, self::WAW_HAMZA, self::YEH_HAMZA,
    );

    /**
     * Normalize_post: the letters carrying a hamza, replaced by their letter elsewhere
     * @var array<string, string>
     */
    private static $otherHamzas = array(
        self::ALEF_HAMZA_ABOVE => self::ALEF,
        self::ALEF_HAMZA_BELOW => self::ALEF,
        self::ALEF_MADDA => self::ALEF,
        self::WAW_HAMZA => self::WAW,
        self::YEH_HAMZA => self::YEH,
    );

    /**
     * Prefix_Step1: prefix => array(minimum word length, replacement)
     * @var array<string, array{int, string|null}>
     */
    private static $prefixStep1 = array(
        // '{ao}{ao}' ($(len > 3) <- '{ao}')
        self::ALEF_HAMZA_ABOVE.self::ALEF_HAMZA_ABOVE => array(4, self::ALEF_HAMZA_ABOVE),
        // '{ao}{a~}' ($(len > 3) <- '{a~}')
        self::ALEF_HAMZA_ABOVE.self::ALEF_MADDA => array(4, self::ALEF_MADDA),
        // '{ao}{wo}' ($(len > 3) <- '{ao}')
        self::ALEF_HAMZA_ABOVE.self::WAW_HAMZA => array(4, self::ALEF_HAMZA_ABOVE),
        // '{ao}{a}' ($(len > 3) <- '{a}')
        self::ALEF_HAMZA_ABOVE.self::ALEF => array(4, self::ALEF),
        // '{ao}{ao_}' ($(len > 3) <- '{ao_}')
        self::ALEF_HAMZA_ABOVE.self::ALEF_HAMZA_BELOW => array(4, self::ALEF_HAMZA_BELOW),
    );

    /**
     * Prefix_Step2: prefix => minimum word length
     * @var array<string, int>
     */
    private static $prefixStep2 = array(
        // '{f}' '{w}' ($(len > 3) not '{a}' delete)
        self::FEH => 4,
        self::WAW => 4,
    );

    /**
     * Prefix_Step3a_Noun: prefix => array(minimum word length, replacement)
     * @var array<string, array{int, string|null}>
     */
    private static $prefixStep3aNoun = array(
        // '{b}{a}{l}' '{k}{a}{l}' ($(len > 5) delete)
        self::BEH.self::ALEF.self::LAM => array(6, ''),
        self::KAF.self::ALEF.self::LAM => array(6, ''),
        // '{l}{l}' '{a}{l}' ($(len > 4) delete)
        self::LAM.self::LAM => array(5, ''),
        self::ALEF.self::LAM => array(5, ''),
    );

    /**
     * Prefix_Step3b_Noun: prefix => array(minimum word length, replacement or null to keep it)
     * @var array<string, array{int, string|null}>
     */
    private static $prefixStep3bNoun = array(
        // '{b}{a}' ( ) // exception - not a valid verb prefix so can just succeed here
        self::BEH.self::ALEF => array(0, null),
        // '{b}{b}' ($(len > 3) <- '{b}')
        self::BEH.self::BEH => array(4, self::BEH),
        // '{k}{k}' ($(len > 3) <- '{k}')
        self::KAF.self::KAF => array(4, self::KAF),
        // '{b}' ($(len > 3) delete)
        self::BEH => array(4, ''),
    );

    /**
     * Prefix_Step3_Verb: prefix => array(minimum word length, replacement)
     * @var array<string, array{int, string|null}>
     */
    private static $prefixStep3Verb = array(
        // '{s}{y}' ($(len > 4) <- '{y}')
        self::SEEN.self::YEH => array(5, self::YEH),
        // '{s}{t}' ($(len > 4) <- '{t}')
        self::SEEN.self::TEH => array(5, self::TEH),
        // '{s}{n}' ($(len > 4) <- '{n}')
        self::SEEN.self::NOON => array(5, self::NOON),
        // '{s}{ao}' ($(len > 4) <- '{ao}')
        self::SEEN.self::ALEF_HAMZA_ABOVE => array(5, self::ALEF_HAMZA_ABOVE),
    );

    /**
     * Prefix_Step4_Verb: prefix => array(minimum word length, replacement)
     * @var array<string, array{int, string|null}>
     */
    private static $prefixStep4Verb = array(
        // '{y}{s}{t}' '{n}{s}{t}' '{t}{s}{t}' ($(len > 4) set is_verb unset is_noun <- '{a}{s}{t}')
        self::YEH.self::SEEN.self::TEH => array(5, self::ALEF.self::SEEN.self::TEH),
        self::NOON.self::SEEN.self::TEH => array(5, self::ALEF.self::SEEN.self::TEH),
        self::TEH.self::SEEN.self::TEH => array(5, self::ALEF.self::SEEN.self::TEH),
    );

    /**
     * Suffix_Noun_Step1a: suffix => minimum word length (longest first)
     * @var array<string, int>
     */
    private static $suffixNounStep1a = array(
        // '{k}{m}{a}' '{e}{m}{a}' ($(len >= 6) delete)
        self::KAF.self::MEEM.self::ALEF => 6, self::HEH.self::MEEM.self::ALEF => 6,
        // '{n}{a}' '{k}{m}' '{e}{a}' '{e}{n}' '{e}{m}' ($(len >= 5) delete)
        self::NOON.self::ALEF => 5, self::KAF.self::MEEM => 5, self::HEH.self::ALEF => 5,
        self::HEH.self::NOON => 5, self::HEH.self::MEEM => 5,
        // '{y}' '{k}' '{e}' ($(len >= 4) delete)
        self::YEH => 4, self::KAF => 4, self::HEH => 4,
    );

    /**
     * Suffix_Noun_Step1b: suffix => minimum word length
     * @var array<string, int>
     */
    private static $suffixNounStep1b = array(
        // '{n}' ($(len > 5) delete)
        self::NOON => 6,
    );

    /**
     * Suffix_Noun_Step2a: suffix => minimum word length
     * @var array<string, int>
     */
    private static $suffixNounStep2a = array(
        // '{a}' '{y}' '{w}' ($(len > 4) delete)
        self::ALEF => 5, self::YEH => 5, self::WAW => 5,
    );

    /**
     * Suffix_Noun_Step2b: suffix => minimum word length
     * @var array<string, int>
     */
    private static $suffixNounStep2b = array(
        // '{a}{t}' ($(len >= 5) delete)
        self::ALEF.self::TEH => 5,
    );

    /**
     * Suffix_Noun_Step2c1: suffix => minimum word length
     * @var array<string, int>
     */
    private static $suffixNounStep2c1 = array(
        // '{t}' ($(len >= 4) delete)
        self::TEH => 4,
    );

    /**
     * Suffix_Noun_Step2c2 (feminine teh marbuta): suffix => minimum word length
     * @var array<string, int>
     */
    private static $suffixNounStep2c2 = array(
        // '{t_}' ($(len >= 4) delete)
        self::TEH_MARBUTA => 4,
    );

    /**
     * Suffix_Noun_Step3 (ya' nisbiya): suffix => minimum word length
     * @var array<string, int>
     */
    private static $suffixNounStep3 = array(
        // '{y}' ($(len >= 3) delete)
        self::YEH => 3,
    );

    /**
     * Suffix_Verb_Step1: suffix => minimum word length (longest first)
     * @var array<string, int>
     */
    private static $suffixVerbStep1 = array(
        // '{e}{m}{a}' '{k}{m}{a}' '{k}{m}{w}' ($(len >= 6) delete)
        self::HEH.self::MEEM.self::ALEF => 6, self::KAF.self::MEEM.self::ALEF => 6, self::KAF.self::MEEM.self::WAW => 6,
        // '{n}{y}' '{n}{a}' '{e}{a}' '{e}{m}' '{e}{n}' '{k}{m}' '{k}{n}' ($(len >= 5) delete)
        self::NOON.self::YEH => 5, self::NOON.self::ALEF => 5, self::HEH.self::ALEF => 5, self::HEH.self::MEEM => 5,
        self::HEH.self::NOON => 5, self::KAF.self::MEEM => 5, self::KAF.self::NOON => 5,
        // '{e}' '{k}' ($(len >= 4) delete)
        self::HEH => 4, self::KAF => 4,
    );

    /**
     * Suffix_Verb_Step2a: suffix => minimum word length (longest first)
     * @var array<string, int>
     */
    private static $suffixVerbStep2a = array(
        // '{t}{m}{a}' ($(len >= 6) delete)
        self::TEH.self::MEEM.self::ALEF => 6,
        // '{a}{n}' '{w}{n}' '{y}{n}' ($(len > 5) delete) // present
        self::ALEF.self::NOON => 6, self::WAW.self::NOON => 6, self::YEH.self::NOON => 6,
        // '{n}{a}' '{t}{a}' '{t}{n}' ($(len >= 5) delete) // past
        self::NOON.self::ALEF => 5, self::TEH.self::ALEF => 5, self::TEH.self::NOON => 5,
        // '{t}' ($(len >= 4) delete)
        self::TEH => 4,
        // '{a}' '{n}' '{y}' ($(len >= 4) delete)
        self::ALEF => 4, self::NOON => 4, self::YEH => 4,
    );

    /**
     * Suffix_Verb_Step2b: suffix => minimum word length
     * @var array<string, int>
     */
    private static $suffixVerbStep2b = array(
        // '{w}{a}' '{t}{m}' ($(len >= 5) delete)
        self::WAW.self::ALEF => 5, self::TEH.self::MEEM => 5,
    );

    /**
     * Suffix_Verb_Step2c: suffix => minimum word length (longest first)
     * @var array<string, int>
     */
    private static $suffixVerbStep2c = array(
        // '{t}{m}{w}' ($(len >= 6) delete)
        self::TEH.self::MEEM.self::WAW => 6,
        // '{w}' ($(len >= 4) delete)
        self::WAW => 4,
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

        // set is_noun set is_verb unset is_defined
        // (is_noun is only unset by Prefix_Step4_Verb, after which it is not tested any more, so it needs
        // no variable)
        $isVerb = true;
        $isDefined = false;

        // guess type and properties: do Checks1
        if ($this->checks1()) {
            // set is_noun unset is_verb set is_defined
            $isVerb = false;
            $isDefined = true;
        }

        // normalization pre-stemming: do Normalize_pre
        $this->normalizePre();

        // backwards ( do ( (is_verb ...) or (is_noun ...) or Suffix_All_alef_maqsura ) )
        if ($isVerb && $this->verbSuffixes()) {
            // Suffixes for verbs
        } elseif ($this->nounSuffixes($isDefined)) {
            // Suffixes for nouns
        } else {
            // Suffixes for alef maqsura
            $this->suffixAllAlefMaqsura();
        }

        // Prefixes
        $this->prefixes($isVerb);

        // normalization post-stemming: do Normalize_post
        $this->normalizePost();

        return $this->word;
    }

    /**
     * Checks1
     * [substring] among (
     *     '{b}{a}{l}' '{k}{a}{l}' ($(len > 4) set is_noun unset is_verb set is_defined)
     *     '{l}{l}' '{a}{l}' ($(len > 3) set is_noun unset is_verb set is_defined)
     * )
     * Runs before Normalize_pre, so diacritics count in the word length.
     *
     * @return bool true if the word looks like a defined noun
     */
    private function checks1()
    {
        $length = mb_strlen($this->word, 'UTF-8');

        if (str_starts_with($this->word, self::BEH.self::ALEF.self::LAM) || str_starts_with($this->word, self::KAF.self::ALEF.self::LAM)) {
            return $length > 4;
        }

        if (str_starts_with($this->word, self::LAM.self::LAM) || str_starts_with($this->word, self::ALEF.self::LAM)) {
            return $length > 3;
        }

        return false;
    }

    /**
     * Normalize_pre
     * Strip vocalization and kasheeda, replace Hindu-Arabic numerals by ASCII digits, and the shaped
     * forms and Lam-Alef ligatures by the normal letters. Every letter is looked at once, from left to
     * right, which is what strtr() does with these single-letter keys.
     */
    private function normalizePre()
    {
        $this->word = strtr($this->word, self::$normalizePre);
    }

    /**
     * Normalize_post
     * do ( backwards ( [substring] among ( '{ao}' '{ao_}' '{a~}' '{wo}' '{yo}' ( <- '{o}' ) ) ) )
     * do repeat ( ( [substring] among ( '{ao}' '{ao_}' '{a~}' ( <- '{a}' ) '{wo}' ( <- '{w}' ) '{yo}' ( <- '{y}' ) ) ) or next )
     */
    private function normalizePost()
    {
        // normalize last hamza
        foreach (self::$finalHamzas as $hamza) {
            if (str_ends_with($this->word, $hamza)) {
                $this->word = substr($this->word, 0, -strlen($hamza)).self::HAMZA;
                break;
            }
        }

        // normalize other hamza's
        $this->word = strtr($this->word, self::$otherHamzas);
    }

    /**
     * Suffixes for verbs:
     * (
     *     ( (atleast 1 Suffix_Verb_Step1) ( Suffix_Verb_Step2a or Suffix_Verb_Step2c or next ) )
     *     or Suffix_Verb_Step2b
     *     or Suffix_Verb_Step2a
     * )
     *
     * @return bool
     */
    private function verbSuffixes()
    {
        $count = 0;
        while ($this->removeSuffix(self::$suffixVerbStep1)) {
            $count++;
        }

        if ($count > 0) {
            // "next" only moves the cursor (Suffix_Verb_Step1 always leaves at least 3 letters), so this
            // branch succeeds whether or not Suffix_Verb_Step2a or Suffix_Verb_Step2c removes a suffix
            if (!$this->removeSuffix(self::$suffixVerbStep2a)) {
                $this->removeSuffix(self::$suffixVerbStep2c);
            }

            return true;
        }

        return $this->removeSuffix(self::$suffixVerbStep2b) || $this->removeSuffix(self::$suffixVerbStep2a);
    }

    /**
     * Suffixes for nouns:
     * (
     *     try (
     *         Suffix_Noun_Step2c2
     *         or (not is_defined Suffix_Noun_Step1a (
     *                Suffix_Noun_Step2a or Suffix_Noun_Step2b or Suffix_Noun_Step2c1 or next))
     *         or (Suffix_Noun_Step1b (
     *                Suffix_Noun_Step2a or Suffix_Noun_Step2b or Suffix_Noun_Step2c1))
     *         or (not is_defined Suffix_Noun_Step2a)
     *         or (Suffix_Noun_Step2b)
     *     )
     *     Suffix_Noun_Step3
     * )
     * Like in Snowball, a suffix removed by a failing alternative (Suffix_Noun_Step1b) stays removed,
     * and a failing Suffix_Noun_Step3 does not undo the removals of the try block.
     *
     * @param bool $isDefined
     *
     * @return bool
     */
    private function nounSuffixes($isDefined)
    {
        // number of letters "next" has moved the cursor to the left of the end of the word
        $skip = 0;

        if ($this->removeSuffix(self::$suffixNounStep2c2)) {
            // Suffix_Noun_Step2c2
        } elseif (!$isDefined && $this->removeSuffix(self::$suffixNounStep1a)) {
            if (!$this->removeSuffix(self::$suffixNounStep2a)
                && !$this->removeSuffix(self::$suffixNounStep2b)
                && !$this->removeSuffix(self::$suffixNounStep2c1)
            ) {
                // next (Suffix_Noun_Step1a always leaves at least 3 letters): Suffix_Noun_Step3 then
                // looks at the letter before the last one
                $skip = 1;
            }
        } elseif ($this->removeSuffix(self::$suffixNounStep1b)
            && ($this->removeSuffix(self::$suffixNounStep2a)
                || $this->removeSuffix(self::$suffixNounStep2b)
                || $this->removeSuffix(self::$suffixNounStep2c1))
        ) {
            // Suffix_Noun_Step1b followed by a step 2 suffix
        } elseif (!$isDefined && $this->removeSuffix(self::$suffixNounStep2a)) {
            // Suffix_Noun_Step2a
        } else {
            $this->removeSuffix(self::$suffixNounStep2b);
        }

        return $this->removeSuffix(self::$suffixNounStep3, $skip);
    }

    /**
     * Suffix_All_alef_maqsura
     * [substring] among ( '{a_}' ( <- '{y}' ) ) // spell error
     */
    private function suffixAllAlefMaqsura()
    {
        if (str_ends_with($this->word, self::ALEF_MAKSURA)) {
            $this->word = substr($this->word, 0, -strlen(self::ALEF_MAKSURA)).self::YEH;
        }
    }

    /**
     * Prefixes:
     * do (
     *     try Prefix_Step1
     *     try Prefix_Step2
     *     ( Prefix_Step3a_Noun
     *       or (is_noun Prefix_Step3b_Noun)
     *       or (is_verb try Prefix_Step3_Verb Prefix_Step4_Verb)
     *     )
     * )
     * Each step starts at the cursor left by the previous one: after a replacement, that is behind
     * the replacement, not at the start of the word.
     * is_noun is always set here, and "set is_verb unset is_noun" of Prefix_Step4_Verb is not used any more.
     *
     * @param bool $isVerb
     */
    private function prefixes($isVerb)
    {
        $cursor = 0;

        // try Prefix_Step1
        $next = $this->replacePrefix(self::$prefixStep1, $cursor);
        if ($next !== false) {
            $cursor = $next;
        }

        // try Prefix_Step2 (deletes, so the cursor stays where it is)
        $this->prefixStep2($cursor);

        // Prefix_Step3a_Noun
        if ($this->replacePrefix(self::$prefixStep3aNoun, $cursor) !== false) {
            return;
        }

        // or (is_noun Prefix_Step3b_Noun)
        if ($this->replacePrefix(self::$prefixStep3bNoun, $cursor) !== false) {
            return;
        }

        // or (is_verb try Prefix_Step3_Verb Prefix_Step4_Verb)
        if ($isVerb) {
            $next = $this->replacePrefix(self::$prefixStep3Verb, $cursor);
            if ($next !== false) {
                $cursor = $next;
            }

            $this->replacePrefix(self::$prefixStep4Verb, $cursor);
        }
    }

    /**
     * Prefix_Step2
     * [substring] among ( '{f}' '{w}' ($(len > 3) not '{a}' delete) )
     *
     * @param int $cursor
     */
    private function prefixStep2($cursor)
    {
        foreach (self::$prefixStep2 as $prefix => $minLength) {
            $prefix = (string) $prefix;
            if ($this->startsAt($prefix, $cursor)) {
                if (mb_strlen($this->word, 'UTF-8') >= $minLength && !$this->startsAt(self::ALEF, $cursor + strlen($prefix))) {
                    $this->word = substr($this->word, 0, $cursor).substr($this->word, $cursor + strlen($prefix));
                }

                return;
            }
        }
    }

    /**
     * Finds the longest of the prefixes starting at the byte offset $cursor ([substring] among) and,
     * if the word has at least the minimum length of that prefix, replaces it.
     *
     * @param array<string, array{int, string|null}> $prefixes prefix => array(minimum word length,
     *                                                          replacement or null to keep the prefix)
     * @param int $cursor
     *
     * @return int|false the cursor behind the replacement, false if nothing was found
     */
    private function replacePrefix(array $prefixes, $cursor)
    {
        $found = null;
        foreach ($prefixes as $prefix => $action) {
            $prefix = (string) $prefix;
            if ($this->startsAt($prefix, $cursor)
                && ($found === null || strlen($prefix) > strlen($found))
            ) {
                $found = $prefix;
            }
        }

        if ($found === null) {
            return false;
        }

        list($minLength, $replacement) = $prefixes[$found];
        if (mb_strlen($this->word, 'UTF-8') < $minLength) {
            return false;
        }

        if ($replacement === null) {
            return $cursor + strlen($found);
        }

        $this->word = substr($this->word, 0, $cursor).$replacement.substr($this->word, $cursor + strlen($found));

        return $cursor + strlen($replacement);
    }

    /**
     * Does $string occur in the word at the byte offset $cursor?
     *
     * @param string $string
     * @param int $cursor
     *
     * @return bool
     */
    private function startsAt($string, $cursor)
    {
        return substr($this->word, $cursor, strlen($string)) === $string;
    }

    /**
     * Finds the longest of the suffixes ([substring] among, the lists are sorted longest first) and,
     * if the word has at least the minimum length of that suffix, deletes it.
     *
     * @param array<string, int> $suffixes suffix => minimum word length
     * @param int $skip number of letters at the end of the word to look in front of
     *
     * @return bool
     */
    private function removeSuffix(array $suffixes, $skip = 0)
    {
        $tail = '';
        $word = $this->word;
        if ($skip > 0) {
            $tail = mb_substr($word, -$skip, null, 'UTF-8');
            $word = substr($word, 0, -strlen($tail));
        }

        foreach ($suffixes as $suffix => $minLength) {
            $suffix = (string) $suffix;
            if (str_ends_with($word, $suffix)) {
                if (mb_strlen($this->word, 'UTF-8') < $minLength) {
                    return false;
                }

                $this->word = substr($word, 0, -strlen($suffix)).$tail;

                return true;
            }
        }

        return false;
    }
}
