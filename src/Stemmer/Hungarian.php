<?php

namespace Wamania\Snowball\Stemmer;

/**
 * Hungarian stemmer.
 *
 * Port of the Snowball hungarian stemming algorithm (Snowball 3.1.0,
 * https://snowballstem.org/).
 *
 * The Snowball algorithms are licensed under the BSD 3-Clause license, see NOTICE.
 */
class Hungarian extends Stem
{
    /**
     * All hungarian vowels
     */
    protected static $vowels = array('a', 'e', 'i', 'o', 'u', 'á', 'é', 'í', 'ó', 'ö', 'ő', 'ú', 'ü', 'ű');

    /**
     * Double consonants (including the doubled digraphs) recognised by undouble
     * @var string[]
     */
    private static $doubles = array(
        'ccs', 'ggy', 'lly', 'nny', 'ssz', 'tty', 'zzs',
        'bb', 'cc', 'dd', 'ff', 'gg', 'jj', 'kk', 'll', 'mm', 'nn', 'pp', 'rr', 'ss', 'tt', 'vv', 'zz',
    );

    /**
     * case: suffixes, all deleted
     * @var string[]
     */
    private static $caseSuffixes = array(
        'ba', 'be', 'ra', 're', 'nak', 'nek', 'val', 'vel', 'tól', 'től', 'ról', 'ről', 'ból', 'ből',
        'hoz', 'hez', 'höz', 'nál', 'nél', 'ig', 'at', 'et', 'ot', 'öt', 'ért', 'képp', 'képpen',
        'kor', 'ul', 'ül', 'vá', 'vé', 'onként', 'enként', 'anként', 'ként', 'en', 'on', 'an', 'ön',
        'ban', 'ben', 'n', 't',
    );

    /**
     * For each routine, the suffixes and their replacement
     * @var array<string, array<string, string>>
     */
    private static $replacements = array(
        'v_ending' => array(
            'á' => 'a', 'é' => 'e',
        ),
        'case_special' => array(
            'én' => 'e', 'án' => 'a', 'ánként' => 'a',
        ),
        'case_other' => array(
            'astul' => '', 'estül' => '', 'stul' => '', 'stül' => '', 'ástul' => 'a', 'éstül' => 'e',
        ),
        'plural' => array(
            'ák' => 'a', 'ék' => 'e', 'ök' => '', 'ak' => '', 'ok' => '', 'ek' => '', 'k' => '',
        ),
        'owned' => array(
            'oké' => '', 'öké' => '', 'aké' => '', 'eké' => '', 'éké' => 'e', 'áké' => 'a', 'ké' => '',
            'ééi' => 'e', 'áéi' => 'a', 'éi' => '', 'éé' => 'e', 'é' => '',
        ),
        'sing_owner' => array(
            'ünk' => '', 'unk' => '', 'ánk' => 'a', 'énk' => 'e', 'nk' => '',
            'ájuk' => 'a', 'éjük' => 'e', 'juk' => '', 'jük' => '', 'uk' => '', 'ük' => '',
            'em' => '', 'om' => '', 'am' => '', 'ám' => 'a', 'ém' => 'e', 'm' => '',
            'od' => '', 'ed' => '', 'ad' => '', 'öd' => '', 'ád' => 'a', 'éd' => 'e', 'd' => '',
            'ja' => '', 'je' => '', 'a' => '', 'e' => '', 'o' => '', 'á' => 'a', 'é' => 'e',
        ),
        'plur_owner' => array(
            'jaim' => '', 'jeim' => '', 'áim' => 'a', 'éim' => 'e', 'aim' => '', 'eim' => '', 'im' => '',
            'jaid' => '', 'jeid' => '', 'áid' => 'a', 'éid' => 'e', 'aid' => '', 'eid' => '', 'id' => '',
            'jai' => '', 'jei' => '', 'ái' => 'a', 'éi' => 'e', 'ai' => '', 'ei' => '', 'i' => '',
            'jaink' => '', 'jeink' => '', 'eink' => '', 'aink' => '', 'áink' => 'a', 'éink' => 'e', 'ink' => '',
            'jaitok' => '', 'jeitek' => '', 'aitok' => '', 'eitek' => '', 'áitok' => 'a', 'éitek' => 'e',
            'itek' => '',
            'jeik' => '', 'jaik' => '', 'aik' => '', 'eik' => '', 'áik' => 'a', 'éik' => 'e', 'ik' => '',
        ),
    );

    /**
     * For each routine, its suffixes sorted longest first
     * @var array<string, string[]>
     */
    private $suffixes = array();

    public function __construct()
    {
        parent::__construct();

        $byLength = function ($a, $b) {
            return mb_strlen($b, 'UTF-8') - mb_strlen($a, 'UTF-8');
        };

        $caseSuffixes = self::$caseSuffixes;
        usort($caseSuffixes, $byLength);
        $this->suffixes['case'] = $caseSuffixes;

        foreach (self::$replacements as $routine => $replacements) {
            $suffixes = array_keys($replacements);
            usort($suffixes, $byLength);
            $this->suffixes[$routine] = $suffixes;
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

        $this->markRegions();

        $this->instrum();
        $this->caseEnding();
        $this->caseSpecial();
        $this->caseOther();
        $this->factive();
        $this->owned();
        $this->singOwner();
        $this->plurOwner();
        $this->plural();

        return $this->word;
    }

    /**
     * mark_regions
     * If the word begins with a vowel, R1 is the region after the first non-vowel in the word.
     * If the word begins with a non-vowel, R1 is the region after the first vowel in the word.
     * R1 is the end of the word if these positions cannot be found.
     */
    private function markRegions()
    {
        $letters = $this->letters($this->word);
        $length = count($letters);

        $this->r1Index = $length;
        if ($length === 0) {
            return;
        }

        $startsWithVowel = isset($this->vowelSet[$letters[0]]);
        for ($i = 1; $i < $length; $i++) {
            if (isset($this->vowelSet[$letters[$i]]) !== $startsWithVowel) {
                $this->r1Index = $i + 1;

                return;
            }
        }
    }

    /**
     * instrum
     * Search for the longest among the following suffixes in R1:
     *      al   el
     * and, if preceded by a double consonant, delete it and undouble the consonant.
     */
    private function instrum()
    {
        $this->removeAndUndouble(array('al', 'el'));
    }

    /**
     * case
     * Search for the longest among the following suffixes in R1:
     *      ban   ben   ba   be   ra   re   nak   nek   val   vel   tól   től   ról   ről   ból   ből
     *      hoz   hez   höz   nál   nél   ig   at   et   ot   öt   ért   képp   képpen   kor   ul   ül
     *      vá   vé   onként   enként   anként   ként   en   on   an   ön   n   t
     * delete it, then do v_ending:
     *      á   é
     *      replace with a   e   if in R1
     */
    private function caseEnding()
    {
        $position = $this->search($this->suffixes['case']);
        if ($position === false || !$this->inR1($position)) {
            return;
        }

        $this->word = mb_substr($this->word, 0, $position, 'UTF-8');

        $this->replaceSuffix('v_ending');
    }

    /**
     * case_special
     * Search for the longest among the following suffixes in R1 and replace it:
     *      én   (<- e)   án   (<- a)   ánként   (<- a)
     */
    private function caseSpecial()
    {
        $this->replaceSuffix('case_special');
    }

    /**
     * case_other
     * Search for the longest among the following suffixes in R1 and perform the action indicated:
     *      astul   estül   stul   stül
     *          delete
     *      ástul   (<- a)   éstül   (<- e)
     */
    private function caseOther()
    {
        $this->replaceSuffix('case_other');
    }

    /**
     * factive
     * Search for the longest among the following suffixes in R1:
     *      á   é
     * and, if preceded by a double consonant, delete it and undouble the consonant.
     */
    private function factive()
    {
        $this->removeAndUndouble(array('á', 'é'));
    }

    /**
     * owned
     * Search for the longest among the following suffixes in R1 and perform the action indicated:
     *      oké   öké   aké   eké   ké   éi   é
     *          delete
     *      éké   (<- e)   áké   (<- a)   ééi   (<- e)   áéi   (<- a)   éé   (<- e)
     */
    private function owned()
    {
        $this->replaceSuffix('owned');
    }

    /**
     * sing_owner
     * Search for the longest among the following suffixes in R1 and perform the action indicated:
     *      ünk   unk   nk   juk   jük   uk   ük   em   om   am   m   od   ed   ad   öd   d   ja   je
     *      a   e   o
     *          delete
     *      ánk   (<- a)   énk   (<- e)   ájuk   (<- a)   éjük   (<- e)   ám   (<- a)   ém   (<- e)
     *      ád   (<- a)   éd   (<- e)   á   (<- a)   é   (<- e)
     */
    private function singOwner()
    {
        $this->replaceSuffix('sing_owner');
    }

    /**
     * plur_owner
     * Search for the longest among the following suffixes in R1 and perform the action indicated:
     *      jaim   jeim   aim   eim   im   jaid   jeid   aid   eid   id   jai   jei   ai   ei   i
     *      jaink   jeink   eink   aink   ink   jaitok   jeitek   aitok   eitek   itek
     *      jeik   jaik   aik   eik   ik
     *          delete
     *      áim   áid   ái   áink   áitok   áik   (<- a)
     *      éim   éid   éi   éink   éitek   éik   (<- e)
     */
    private function plurOwner()
    {
        $this->replaceSuffix('plur_owner');
    }

    /**
     * plural
     * Search for the longest among the following suffixes in R1 and perform the action indicated:
     *      ák   (<- a)   ék   (<- e)
     *      ök   ak   ok   ek   k
     *          delete
     */
    private function plural()
    {
        $this->replaceSuffix('plural');
    }

    /**
     * Searches the longest suffix of the routine and, if it is in R1, replaces it.
     * Nothing is done if the longest suffix is not in R1.
     *
     * @param string $routine
     */
    private function replaceSuffix($routine)
    {
        $position = $this->search($this->suffixes[$routine]);
        if ($position === false || !$this->inR1($position)) {
            return;
        }

        $suffix = mb_substr($this->word, $position, null, 'UTF-8');
        $this->word = mb_substr($this->word, 0, $position, 'UTF-8').self::$replacements[$routine][$suffix];
    }

    /**
     * Searches the longest of the given suffixes and, if it is in R1 and preceded by a double
     * consonant (double), deletes it and removes the next to last letter of the word (undouble):
     *      bb   cc   ccs   dd   ff   gg   ggy   jj   kk   ll   lly   mm   nn   nny   pp   rr   ss
     *      ssz   tt   tty   vv   zz   zzs
     *
     * @param string[] $suffixes
     */
    private function removeAndUndouble(array $suffixes)
    {
        $position = $this->search($suffixes);
        if ($position === false || !$this->inR1($position)) {
            return;
        }

        $word = mb_substr($this->word, 0, $position, 'UTF-8');
        foreach (self::$doubles as $double) {
            if (str_ends_with($word, $double)) {
                // undouble: next [hop 1] delete
                $this->word = mb_substr($word, 0, $position - 2, 'UTF-8').mb_substr($word, $position - 1, null, 'UTF-8');

                return;
            }
        }
    }
}
