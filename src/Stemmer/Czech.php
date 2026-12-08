<?php

namespace Wamania\Snowball\Stemmer;

/**
 * Czech stemmer.
 *
 * Port of the Snowball czech stemming algorithm (Snowball 3.1.0,
 * https://snowballstem.org/).
 *
 * The Snowball algorithms are licensed under the BSD 3-Clause license, see NOTICE.
 */
class Czech extends Stem
{
    /**
     * All czech vowels
     */
    protected static $vowels = array('a', 'e', 'i', 'o', 'u', 'y', 'á', 'ě', 'é', 'í', 'ó', 'ú', 'ů', 'ý');

    /**
     * Actions of the case suffixes
     */
    private const DELETE = 0;
    private const DELETE_PALATALISE_E = 1;
    private const T_STEM = 2;
    private const EB = 3;
    private const EC = 4;
    private const EK = 5;
    private const NEK = 6;
    private const EN = 7;
    private const ET = 8;
    private const EV = 9;
    private const SOFT_T = 10;
    private const DELETE_PALATALISE_I = 11;

    /**
     * Case suffixes and their action
     * @var array<string, int>
     */
    private static $caseSuffixes = array(
        'atech' => self::DELETE, 'atům' => self::DELETE, 'ách' => self::DELETE, 'ých' => self::DELETE,
        'ové' => self::DELETE, 'ými' => self::DELETE, 'ata' => self::DELETE, 'aty' => self::DELETE,
        'ama' => self::DELETE, 'ami' => self::DELETE, 'ovi' => self::DELETE, 'at' => self::DELETE,
        'ám' => self::DELETE, 'us' => self::DELETE, 'ům' => self::DELETE, 'ým' => self::DELETE,
        'mi' => self::DELETE, 'ou' => self::DELETE, 'ého' => self::DELETE, 'ém' => self::DELETE,
        'ému' => self::DELETE, 'u' => self::DELETE, 'y' => self::DELETE, 'ů' => self::DELETE,
        'a' => self::DELETE, 'o' => self::DELETE, 'á' => self::DELETE, 'é' => self::DELETE,
        'ý' => self::DELETE,
        'ě' => self::DELETE, 'ětem' => self::DELETE, 'ěmi' => self::DELETE, 'ěte' => self::DELETE,
        'ěti' => self::DELETE, 'ěm' => self::DELETE,
        'e' => self::DELETE_PALATALISE_E, 'ech' => self::DELETE_PALATALISE_E,
        'em' => self::DELETE_PALATALISE_E, 'emi' => self::DELETE_PALATALISE_E,
        'ete' => self::T_STEM, 'eti' => self::T_STEM, 'etem' => self::T_STEM,
        'eb' => self::EB,
        'ec' => self::EC,
        'ek' => self::EK,
        'ěk' => self::NEK,
        'eň' => self::EN,
        'et' => self::ET,
        'ev' => self::EV,
        'ť' => self::SOFT_T, 'ťmi' => self::SOFT_T,
        'i' => self::DELETE_PALATALISE_I, 'í' => self::DELETE_PALATALISE_I,
        'ích' => self::DELETE_PALATALISE_I, 'ího' => self::DELETE_PALATALISE_I,
        'ím' => self::DELETE_PALATALISE_I, 'ími' => self::DELETE_PALATALISE_I,
        'ímu' => self::DELETE_PALATALISE_I,
    );

    /**
     * The case suffixes sorted longest first
     * @var string[]
     */
    private $caseSuffixList;

    public function __construct()
    {
        parent::__construct();

        $this->caseSuffixList = array_keys(self::$caseSuffixes);
        usort($this->caseSuffixList, function ($a, $b) {
            return mb_strlen($b, 'UTF-8') - mb_strlen($a, 'UTF-8');
        });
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

        // mark_regions signals f if the input has < 3 characters: the word is left unchanged
        $letters = $this->letters($this->word);
        if (count($letters) < 3) {
            return $this->word;
        }

        $this->markRegions($letters);

        // do case_suffix
        $this->caseSuffix();

        // do possessive_suffix
        $this->possessiveSuffix();

        return $this->word;
    }

    /**
     * mark_regions
     * R1 (p1) is the region after the first non-vowel following a vowel, where 'l' and 'r'
     * count as vowels (syllabic consonants) when searching that first vowel, except as the
     * first letter. R1 is the end of the word if there is no such position, and it begins
     * at least after the third letter.
     *
     *   test (hop 3 setmark x)
     *   $p1 = limit
     *   do (
     *       (v or (next gopast v_or_syllabic_c)) gopast non-v
     *       setmark p1
     *       try($p1 < x  $p1 = x)  // at least 3
     *   )
     *
     * @param string[] $letters
     */
    private function markRegions($letters)
    {
        $length = count($letters);
        $this->r1Index = $length;

        // v or (next gopast v_or_syllabic_c)
        $i = 1;
        if (!isset($this->vowelSet[$letters[0]])) {
            while ($i < $length && !isset($this->vowelSet[$letters[$i]]) && $letters[$i] !== 'l' && $letters[$i] !== 'r') {
                $i++;
            }
            if ($i >= $length) {
                return;
            }
            $i++;
        }

        // gopast non-v
        while ($i < $length && isset($this->vowelSet[$letters[$i]])) {
            $i++;
        }
        if ($i >= $length) {
            return;
        }

        $this->r1Index = max($i + 1, 3);
    }

    /**
     * case_suffix
     * Search for the longest among the following suffixes in R1, and perform the action indicated.
     *
     * atech   atům   ách   ých   ové   ými   ata   aty   ama   ami   ovi   at   ám   us   ům   ým   mi
     * ou   ého   ém   ému   u   y   ů   a   o   á   é   ý   ě   ětem   ěmi   ěte   ěti   ěm
     *      delete
     * e   ech   em   emi
     *      delete, then try palatalise_e
     * ete   eti   etem
     *      delete if preceded by č, l, ř, s or ž (but not by eč, tl or es),
     *      otherwise replace with et
     * eb
     *      replace with b if preceded by a non-vowel, but not by tř
     * ec
     *      replace with c if preceded by a non-vowel, then try palatalise_e
     * ek
     *      replace with k if preceded by a non-vowel, but not by dot, obl or sn
     * ěk
     *      replace něk with ňk if preceded by n
     * eň
     *      replace with n if preceded by b c č d h k p r s š t v z ž
     * et
     *      replace with t if preceded by uc, č, h, ok or kar
     * ev
     *      replace with v if preceded by h k n r t z
     * ť   ťmi
     *      replace with t
     * i   í   ích   ího   ím   ími   ímu
     *      delete, then try palatalise_i
     */
    private function caseSuffix()
    {
        if (($position = $this->searchIfInR1($this->caseSuffixList)) === false) {
            return;
        }

        $suffix = mb_substr($this->word, $position, null, 'UTF-8');
        $before = mb_substr($this->word, 0, $position, 'UTF-8');
        $previous = mb_substr($before, -1, 1, 'UTF-8');

        switch (self::$caseSuffixes[$suffix]) {
            case self::DELETE:
                $this->word = $before;
                break;

            case self::DELETE_PALATALISE_E:
                $this->word = $before;
                $this->palataliseE();
                break;

            case self::T_STEM:
                // t-stem neuter nouns, e.g. dvojč-etem, batol-ete, zvíř-ete, pras-ete, páž-ete
                // but pečet-i, atlet-i, deset-i (stem now ends -et so no palatalise step is needed)
                if (!str_ends_with($before, 'eč') && !str_ends_with($before, 'tl') && !str_ends_with($before, 'es')
                    && in_array($previous, array('č', 'l', 'ř', 's', 'ž'), true)) {
                    $this->word = $before;
                } else {
                    $this->word = $before.'et';
                }
                break;

            case self::EB:
                // Conflate e.g. skladeb with skladba, skladbě, skladby, etc. (but not potřeb)
                if (!isset($this->vowelSet[$previous]) && !str_ends_with($before, 'tř')) {
                    $this->word = $before.'b';
                }
                break;

            case self::EC:
                // Conflate e.g. obec with obce, obcemi, obci, obcí, obcích.
                if (!isset($this->vowelSet[$previous])) {
                    $this->word = $before.'c';
                    $this->palataliseE();
                }
                break;

            case self::EK:
                // Conflate e.g. článek with článkem, článku, článků, článkům, články.
                // (but not dotek, oblek, česnek)
                if (!isset($this->vowelSet[$previous])
                    && !str_ends_with($before, 'dot') && !str_ends_with($before, 'obl') && !str_ends_with($before, 'sn')) {
                    $this->word = $before.'k';
                }
                break;

            case self::NEK:
                // Conflate e.g. daněk with daňka, daňkem, daňki, daňkovi, daňků, etc.
                if ($previous === 'n') {
                    $this->word = mb_substr($before, 0, -1, 'UTF-8').'ňk';
                }
                break;

            case self::EN:
                // Conflate e.g. Plzeň with Plzně, Plzni, Plzní (-eň -> -n not -ň).
                if (in_array($previous, array('b', 'c', 'č', 'd', 'h', 'k', 'p', 'r', 's', 'š', 't', 'v', 'z', 'ž'), true)) {
                    $this->word = $before.'n';
                }
                break;

            case self::ET:
                // Conflate e.g. počet with počte, počtu, počty, etc. (tucet but not dvacet,
                // loket but not paket, karet but not cigaret)
                if (str_ends_with($before, 'uc') || str_ends_with($before, 'č') || str_ends_with($before, 'h')
                    || str_ends_with($before, 'ok') || str_ends_with($before, 'kar')) {
                    $this->word = $before.'t';
                }
                break;

            case self::EV:
                // Conflate e.g. církev with církve, církvemu, církví, etc.
                if (in_array($previous, array('h', 'k', 'n', 'r', 't', 'z'), true)) {
                    $this->word = $before.'v';
                }
                break;

            case self::SOFT_T:
                // Conflate e.g. oběť and oběťmi with obětech; hradišť with hradišti.
                $this->word = $before.'t';
                break;

            case self::DELETE_PALATALISE_I:
                $this->word = $before;
                $this->palataliseI();
                break;
        }
    }

    /**
     * possessive_suffix
     * Search for the longest among the following suffixes, and, if in R1, perform the action indicated.
     *
     * ov   ův
     *      delete
     * in
     *      delete, then try palatalise_i
     */
    private function possessiveSuffix()
    {
        if (($position = $this->search(array('ov', 'ův', 'in'))) === false) {
            return;
        }
        if (!$this->inR1($position)) {
            return;
        }

        $suffix = mb_substr($this->word, $position, null, 'UTF-8');
        $this->word = mb_substr($this->word, 0, $position, 'UTF-8');

        if ($suffix === 'in') {
            $this->palataliseI();
        }
    }

    /**
     * palatalise_e
     * Search for the longest among the following suffixes, and perform the action indicated.
     *
     * c
     *      replace with k
     * nc   avc   ovc
     *      leave unchanged (e.g. finance, dravce, jalovce)
     * ínc
     *      replace with ínk (e.g. podmínce)
     */
    private function palataliseE()
    {
        $this->palatalise(array('ínc' => 'ínk', 'avc' => null, 'ovc' => null, 'nc' => null, 'c' => 'k'));
    }

    /**
     * palatalise_i
     * Search for the longest among the following suffixes, and perform the action indicated.
     *
     * c
     *      replace with k
     * nc   avc   ovc
     *      leave unchanged (e.g. financí, nástavci, pískovci)
     * ínc
     *      replace with ínk (e.g. Gruzínci)
     * čt
     *      replace with ck
     * št
     *      replace with sk (e.g. čeština)
     * ášt   dešt   išt   íšt   lešt   poušt
     *      leave unchanged (e.g. plášti, dešti, bojišti, příští, kleští, poušti)
     */
    private function palataliseI()
    {
        $this->palatalise(array(
            'poušt' => null,
            'dešt' => null, 'lešt' => null,
            'ínc' => 'ínk', 'avc' => null, 'ovc' => null, 'ášt' => null, 'išt' => null, 'íšt' => null,
            'nc' => null, 'čt' => 'ck', 'št' => 'sk',
            'c' => 'k',
        ));
    }

    /**
     * Replaces the longest of the given suffixes (sorted longest first) with its replacement
     * (null leaves the word unchanged).
     *
     * @param array<string, string|null> $replacements
     */
    private function palatalise($replacements)
    {
        if (($position = $this->search(array_keys($replacements))) === false) {
            return;
        }

        $suffix = mb_substr($this->word, $position, null, 'UTF-8');
        if ($replacements[$suffix] !== null) {
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8').$replacements[$suffix];
        }
    }
}
