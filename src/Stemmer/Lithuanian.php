<?php

namespace Wamania\Snowball\Stemmer;

/**
 * Lithuanian stemmer.
 *
 * Port of the Snowball lithuanian stemming algorithm (Snowball 3.1.0,
 * https://snowballstem.org/).
 *
 * The Snowball algorithms are licensed under the BSD 3-Clause license, see NOTICE.
 */
class Lithuanian extends Stem
{
    /**
     * All lithuanian vowels
     */
    protected static $vowels = array('a', 'e', 'i', 'y', 'o', 'u', 'ą', 'ę', 'į', 'ų', 'ė', 'ū');

    /**
     * step1: noun, adjective and verb endings, deleted if in R1
     * @var string[]
     */
    private static $step1 = array(
        // Nouns, declension I
        'as', 'ias', 'is', 'ys', 'o', 'io', 'ui', 'iui', 'ą', 'ią', 'į', 'u', 'iu', 'e', 'yje',
        'y', 'au', 'i', 'an', 'ai', 'iai', 'ų', 'ių', 'ams', 'am', 'iams', 'iam', 'us', 'ius',
        'ais', 'iais', 'uose', 'iuose', 'uos', 'iuos', 'uosna', 'iuosna', 'ysna', 'asis', 'aisi',
        'osi', 'ųsi', 'uisi', 'ąsi', 'usi', 'esi', 'uo',
        // Nouns, declension II
        'a', 'ia', 'os', 'ios', 'oj', 'oje', 'ioje', 'osna', 'iosna', 'om', 'oms', 'ioms', 'omis',
        'iomis', 'ose', 'iose', 'on', 'ion',
        // Nouns, declension III
        'ė', 'ės', 'ei', 'ę', 'ėj', 'ėje', 'ėms', 'es', 'ėmis', 'ėse', 'ėsna', 'ėn',
        // Nouns, declension IV
        'aus', 'iaus', 'umi', 'iumi', 'uje', 'iuje', 'iau', 'ūs', 'ums', 'umis', 'un', 'iun',
        // Nouns, declension V
        'ies', 'ens', 'enio', 'eniui', 'enį', 'imi', 'eniu', 'enyje', 'ie', 'enie', 'enys', 'ims',
        'enims', 'enis', 'imis', 'enimis', 'yse', 'enyse',
        // Adjectives
        'iem', 'iems', 'ame', 'iame',
        // Verbs, indicative mood, present tense
        'uosi', 'iuosi', 'iesi', 'asi', 'iasi', 'amės', 'iamės', 'at', 'ate', 'iat', 'iate',
        'atės', 'iatės', 'isi', 'im', 'imės', 'it', 'ite', 'ome', 'ot', 'ote',
        // Verbs, past tense
        'ėjo', 'ėjosi', 'otės', 'eisi', 'ėsi', 'ėm', 'ėme', 'ėmės', 'ėt', 'ėte', 'ėtės',
        // Verbs, frequentative past tense
        'ausi', 'omės',
        // Verbs, future tense
        'siu', 'siuosi', 'si', 'siesi', 's', 'ysis', 'sim', 'sime', 'sit', 'site',
        // Verbs, subjunctive mood
        'čiau', 'čiausi', 'tum', 'tumei', 'tumeis', 'tumeisi', 'tųsi', 'tumėm', 'tumėme',
        'tumėmės', 'tute', 'tumėt', 'tumėte', 'tumėtės',
        // Verbs, imperative mood
        'k', 'ki', 'kimės',
        // Verbs, infinitive
        'uoti', 'iuoti', 'auti', 'iauti', 'oti', 'ioti', 'ėti', 'yti', 'inti', 'inėti', 'enti',
        'telėti', 'terėti', 'ti',
        // Participles
        'ąs', 'iąs', 'įs', 'tųs', 'simės', 'sitės', 'kite',
    );

    /**
     * step2: derivational suffixes, repeatedly deleted if in R1
     * @var string[]
     */
    private static $step2 = array(
        // Adjective suffixes
        'ing', 'išk', 'ėt', 'ot', 'uot', 'iuot', 'yt', 'iuk', 'iul', 'ėl', 'yl', 'učiuk', 'uliuk',
        'utėait', 'ok', 'iok', 'sv', 'šv', 'zgan', 'op', 'iop', 'ain', 'ykšt', 'ykšč',
        // Degrees of comparison
        'esn', 'aus', 'iaus',
        // Pronominal adjectives, masculine
        'ias', 'oj', 'ioj', 'aj', 'iaj', 'ąj', 'iąj', 'uoj', 'iuoj', 'iej', 'ųj', 'iųj', 'ies',
        'uos', 'iuos', 'ais', 'iais',
        // Pronominal adjectives, feminine
        'os', 'ios', 'ąs', 'iąs',
        // Frequentative past tense
        'dav',
        // Participle suffixes
        'ant', 'iant', 'int', 'ėj', 'ę', 'ėję', 'ęs', 'siant', 'dam',
        'auj', 'jam', 'iau', 'am',
    );

    /**
     * fix_conflicts: endings that conflict with other endings, and their replacement
     * @var array<string, string>
     */
    private static $conflicts = array(
        'aite' => 'aitė',
        'aitės' => 'aitė',
        'uotės' => 'uotė',
        'uote' => 'uotė',
        'ėjime' => 'ėjimas',
        'esiu' => 'esys',
        'asius' => 'asys',
        'avime' => 'avimas',
        'ojime' => 'ojimas',
        'okatės' => 'okatė',
        'okate' => 'okatė',
    );

    /**
     * The suffixes of step1, step2 and fix_conflicts, sorted longest first
     * @var array<string, string[]>
     */
    private $suffixes = array();

    public function __construct()
    {
        parent::__construct();

        $lists = array(
            'step1' => self::$step1,
            'step2' => self::$step2,
            'conflicts' => array_keys(self::$conflicts),
        );
        foreach ($lists as $name => $suffixes) {
            usort($suffixes, function ($a, $b) {
                $length = mb_strlen($b, 'UTF-8') - mb_strlen($a, 'UTF-8');

                return $length !== 0 ? $length : strcmp($a, $b);
            });
            $this->suffixes[$name] = $suffixes;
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

        $this->r1Index = $this->markRegion();

        $this->fixConflicts();
        $this->step1();
        $this->fixChDz();
        $this->step2();
        $this->fixChDz();
        $this->fixGd();

        // ['] delete
        if (str_ends_with($this->word, "'")) {
            $this->word = substr($this->word, 0, -1);
        }

        return $this->word;
    }

    /**
     * p1 is the position after the first non-vowel following a vowel, or the end of the word.
     * In words longer than 6 letters, an initial 'a' (prefix, e.g. a-liejus) is skipped:
     *
     *     try ('a' $(len > 6))
     *     gopast v  gopast non-v  setmark p1
     *
     * @return int
     */
    private function markRegion()
    {
        $letters = $this->letters($this->word);
        $length = count($letters);

        $start = 0;
        if ($length > 6 && $letters[0] === 'a') {
            $start = 1;
        }

        $vowelFound = false;
        for ($i = $start; $i < $length; $i++) {
            if (isset($this->vowelSet[$letters[$i]])) {
                $vowelFound = true;
            } elseif ($vowelFound) {
                return $i + 1;
            }
        }

        return $length;
    }

    /**
     * fix_conflicts
     * Search for the longest among the following endings and replace it:
     *
     *     aite   aitės  -> aitė
     *     uote   uotės  -> uotė
     *     ėjime         -> ėjimas
     *     esiu          -> esys
     *     asius         -> asys
     *     avime         -> avimas
     *     ojime         -> ojimas
     *     okate  okatės -> okatė
     */
    private function fixConflicts()
    {
        if (($position = $this->search($this->suffixes['conflicts'])) !== false) {
            $suffix = mb_substr($this->word, $position, null, 'UTF-8');
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8').self::$conflicts[$suffix];
        }
    }

    /**
     * step1
     * Search for the longest among the endings of self::$step1 that lies in R1 and delete it.
     */
    private function step1()
    {
        if (($position = $this->searchIfInR1($this->suffixes['step1'])) !== false) {
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
        }
    }

    /**
     * step2
     * Repeatedly search for the longest among the suffixes of self::$step2 that lies in R1 and
     * delete it.
     */
    private function step2()
    {
        while (($position = $this->searchIfInR1($this->suffixes['step2'])) !== false) {
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
        }
    }

    /**
     * fix_chdz
     *     č  -> t
     *     dž -> d
     */
    private function fixChDz()
    {
        if (str_ends_with($this->word, 'č')) {
            $this->word = mb_substr($this->word, 0, -1, 'UTF-8').'t';
        } elseif (str_ends_with($this->word, 'dž')) {
            $this->word = mb_substr($this->word, 0, -1, 'UTF-8');
        }
    }

    /**
     * fix_gd
     *     gd -> g
     */
    private function fixGd()
    {
        if (str_ends_with($this->word, 'gd')) {
            $this->word = substr($this->word, 0, -1);
        }
    }
}
