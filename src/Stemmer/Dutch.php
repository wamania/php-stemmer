<?php

namespace Wamania\Snowball\Stemmer;

/**
 * Dutch stemmer.
 *
 * Port of the Snowball dutch stemming algorithm (Snowball 3.1.0,
 * https://snowballstem.org/), developed by Wessel Kraaij and Renée Pohlmann.
 *
 * The Snowball algorithms are licensed under the BSD 3-Clause license, see NOTICE.
 */
class Dutch extends Stem
{
    /**
     * All dutch vowels (grouping v): a, e, i, o, u, y and their accented forms
     */
    protected static $vowels = array(
        'a', 'e', 'i', 'o', 'u', 'y',
        'à', 'á', 'â', 'ä', 'è', 'é', 'ê', 'ë', 'ì', 'í', 'î', 'ï',
        'ò', 'ó', 'ô', 'ö', 'ù', 'ú', 'û', 'ü',
    );

    /**
     * Grouping AEIOU: the vowels without y
     * @var array<string, int>
     */
    private $aeiouSet;

    /**
     * Grouping AIOU: a, i, o, u and their accented forms
     * @var array<string, int>
     */
    private $aiouSet;

    /**
     * a, o, u and their accented forms (the first group of lengthen_V)
     * @var array<string, int>
     */
    private $aouSet;

    /**
     * Grouping E: e and its accented forms
     * @var array<string, int>
     */
    private $eSet;

    /**
     * Grouping v_WX: the vowels plus w and x
     * @var array<string, int>
     */
    private $vowelWxSet;

    public function __construct()
    {
        parent::__construct();

        $e = array('e', 'è', 'é', 'ê', 'ë');
        $aou = array('a', 'à', 'á', 'â', 'ä', 'o', 'ò', 'ó', 'ô', 'ö', 'u', 'ù', 'ú', 'û', 'ü');
        $aiou = array_merge($aou, array('i', 'ì', 'í', 'î', 'ï'));

        $this->eSet = array_flip($e);
        $this->aouSet = array_flip($aou);
        $this->aiouSet = array_flip($aiou);
        $this->aeiouSet = array_flip(array_merge($aiou, $e));
        $this->vowelWxSet = array_flip(array_merge(static::$vowels, array('w', 'x')));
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

        $this->measure();

        // do (Step_1 set stemmed) ... do (Step_4 set stemmed)
        $stemmed = false;
        if ($this->step1()) {
            $stemmed = true;
        }
        if ($this->step2()) {
            $stemmed = true;
        }
        if ($this->step3()) {
            $stemmed = true;
        }
        if ($this->step4()) {
            $stemmed = true;
        }

        // do (Lose_prefix and measure)
        // do (GE_removed set stemmed Step_1c)
        if ($this->losePrefix()) {
            $this->measure();
            $stemmed = true;
            $this->step1c();
        }

        // do (Lose_infix and measure)
        // do (GE_removed set stemmed Step_1c)
        if ($this->loseInfix()) {
            $this->measure();
            $stemmed = true;
            $this->step1c();
        }

        // do (Step_7 set stemmed)
        // do (stemmed Step_6)
        if ($this->step7()) {
            $stemmed = true;
        }
        if ($stemmed) {
            $this->step6();
        }

        return $this->word;
    }

    /**
     * R1 and R2 are set up in the standard way, but 'ij' counts as a vowel:
     * repeat non-v  atleast 1 ('ij' or v)  non-v  setmark p1
     * repeat non-v  atleast 1 ('ij' or v)  non-v  setmark p2
     */
    private function measure()
    {
        $letters = $this->letters($this->word);
        $length = count($letters);

        $this->r1Index = $length;
        $this->r2Index = $length;

        $i = 0;
        for ($region = 1; $region <= 2; $region++) {
            while ($i < $length && !isset($this->vowelSet[$letters[$i]])) {
                $i++;
            }

            $vowels = 0;
            while ($i < $length) {
                if ($this->isIjAt($letters, $i)) {
                    $i += 2;
                } elseif (isset($this->vowelSet[$letters[$i]])) {
                    $i++;
                } else {
                    break;
                }
                $vowels++;
            }

            // the loop stopped on a non-vowel, or at the end of the word
            if ($vowels === 0 || $i >= $length) {
                return;
            }
            $i++;

            if ($region === 1) {
                $this->r1Index = $i;
            } else {
                $this->r2Index = $i;
            }
        }
    }

    /**
     * Step 1
     * 'nde' (<-'nd')
     * 'en'  (('hed' R1 ] <-'heid') or
     *        ('nd' delete) or
     *        ('d' R1 C ] delete) or
     *        ('i' or 'j' V delete) or
     *        (R1 C delete lengthen_V))
     * ''s'  (delete)
     * 's'   (R1 not ('t' R1) C delete)
     * 'ies' (R1 <-'ie')
     * 'es'  ((test ('ar' R1 C) delete lengthen_V) or
     *        (test ('er' R1 C) delete) or
     *        (R1 C <-'e'))
     * 'és'  (R1 <-'é')
     * 'aus' (R1 V <-'au')
     *
     * @return bool
     */
    private function step1()
    {
        $position = $this->search(array('nde', 'ies', 'aus', '\'s', 'es', 'és', 'en', 's'));
        if ($position === false) {
            return false;
        }
        $letters = $this->letters($this->word);

        switch (mb_substr($this->word, $position, null, 'UTF-8')) {
            case 'nde':
                $this->replace($position, 'nd');
                return true;

            case 'en':
                if ($this->precededBy($position, 'hed') && $this->inR1($position - 3)) {
                    $this->replace($position - 3, 'heid');
                    return true;
                }
                if ($this->precededBy($position, 'nd')) {
                    $this->replace($position, '');
                    return true;
                }
                if ($this->precededBy($position, 'd') && $this->inR1($position - 1) && $this->isC($letters, $position - 1)) {
                    $this->replace($position - 1, '');
                    return true;
                }
                if (($this->precededBy($position, 'i') || $this->precededBy($position, 'j')) && $this->isV($letters, $position - 1)) {
                    $this->replace($position, '');
                    return true;
                }
                if ($this->inR1($position) && $this->isC($letters, $position)) {
                    $this->replace($position, '');
                    $this->lengthenV();
                    return true;
                }
                return false;

            case '\'s':
                $this->replace($position, '');
                return true;

            case 's':
                if (!$this->inR1($position)) {
                    return false;
                }
                if ($this->precededBy($position, 't') && $this->inR1($position - 1)) {
                    return false;
                }
                if (!$this->isC($letters, $position)) {
                    return false;
                }
                $this->replace($position, '');
                return true;

            case 'ies':
                if (!$this->inR1($position)) {
                    return false;
                }
                $this->replace($position, 'ie');
                return true;

            case 'es':
                if ($this->precededBy($position, 'ar') && $this->inR1($position - 2) && $this->isC($letters, $position - 2)) {
                    $this->replace($position, '');
                    $this->lengthenV();
                    return true;
                }
                if ($this->precededBy($position, 'er') && $this->inR1($position - 2) && $this->isC($letters, $position - 2)) {
                    $this->replace($position, '');
                    return true;
                }
                if ($this->inR1($position) && $this->isC($letters, $position)) {
                    $this->replace($position, 'e');
                    return true;
                }
                return false;

            case 'és':
                if (!$this->inR1($position)) {
                    return false;
                }
                $this->replace($position, 'é');
                return true;

            default: // 'aus'
                if (!$this->inR1($position) || !$this->isV($letters, $position)) {
                    return false;
                }
                $this->replace($position, 'au');
                return true;
        }
    }

    /**
     * Step 2
     * 'je'    (('{'}t' ] delete) or
     *          ('et'   ] R1 C delete) or
     *          ('rnt'  ] <-'rn') or
     *          ('t'    ] R1 VX delete) or
     *          ('ink'  ] <-'ing') or
     *          ('mp'   ] <-'m') or
     *          ('{'}'  ] R1 delete) or
     *          (] R1 C delete))
     * 'ge'    (R1 <-'g')
     * 'lijke' (R1 <-'lijk')
     * 'ische' (R1 <-'isch')
     * 'de'    (R1 C delete)
     * 'te'    (R1 <-'t')
     * 'se'    (R1 <-'s')
     * 're'    (R1 <-'r')
     * 'le'    (R1 delete attach 'l' lengthen_V)
     * 'ene'   (R1 C delete attach 'en' lengthen_V)
     * 'ieve'  (R1 C <-'ief')
     *
     * @return bool
     */
    private function step2()
    {
        $position = $this->search(array('lijke', 'ische', 'ieve', 'ene', 'je', 'ge', 'de', 'te', 'se', 're', 'le'));
        if ($position === false) {
            return false;
        }
        $letters = $this->letters($this->word);
        $suffix = mb_substr($this->word, $position, null, 'UTF-8');

        if ($suffix === 'je') {
            if ($this->precededBy($position, '\'t')) {
                $this->replace($position - 2, '');
                return true;
            }
            if ($this->precededBy($position, 'et') && $this->inR1($position - 2) && $this->isC($letters, $position - 2)) {
                $this->replace($position - 2, '');
                return true;
            }
            if ($this->precededBy($position, 'rnt')) {
                $this->replace($position - 3, 'rn');
                return true;
            }
            if ($this->precededBy($position, 't') && $this->inR1($position - 1) && $this->isVX($letters, $position - 1)) {
                $this->replace($position - 1, '');
                return true;
            }
            if ($this->precededBy($position, 'ink')) {
                $this->replace($position - 3, 'ing');
                return true;
            }
            if ($this->precededBy($position, 'mp')) {
                $this->replace($position - 2, 'm');
                return true;
            }
            if ($this->precededBy($position, '\'') && $this->inR1($position - 1)) {
                $this->replace($position - 1, '');
                return true;
            }
            if ($this->inR1($position) && $this->isC($letters, $position)) {
                $this->replace($position, '');
                return true;
            }
            return false;
        }

        if (!$this->inR1($position)) {
            return false;
        }

        switch ($suffix) {
            case 'ge':
                $this->replace($position, 'g');
                return true;

            case 'lijke':
                $this->replace($position, 'lijk');
                return true;

            case 'ische':
                $this->replace($position, 'isch');
                return true;

            case 'de':
                if (!$this->isC($letters, $position)) {
                    return false;
                }
                $this->replace($position, '');
                return true;

            case 'te':
                $this->replace($position, 't');
                return true;

            case 'se':
                $this->replace($position, 's');
                return true;

            case 're':
                $this->replace($position, 'r');
                return true;

            case 'le':
                $this->replace($position, 'l');
                $this->lengthenV();
                return true;

            case 'ene':
                if (!$this->isC($letters, $position)) {
                    return false;
                }
                $this->replace($position, 'en');
                $this->lengthenV();
                return true;

            default: // 'ieve'
                if (!$this->isC($letters, $position)) {
                    return false;
                }
                $this->replace($position, 'ief');
                return true;
        }
    }

    /**
     * Step 3
     * 'atie'  (R1 <-'eer')
     * 'iteit' (R1 delete lengthen_V)
     * 'heid'
     * 'sel'
     * 'ster'  (R1 delete)
     * 'rder'  (<-'r')
     * 'ing'
     * 'isme'
     * 'erij'  (('ild' <- 'er') or
     *          (R1 delete lengthen_V))
     * 'arij'  (R1 C <-'aar')
     * 'fie'   (R2 delete attach 'f' lengthen_V)
     * 'gie'   (R2 delete attach 'g' lengthen_V)
     * 'tst'   (R1 C <-'t')
     * 'dst'   (R1 C <-'d')
     *
     * @return bool
     */
    private function step3()
    {
        $position = $this->search(array(
            'iteit', 'atie', 'heid', 'ster', 'rder', 'isme', 'erij', 'arij', 'sel', 'ing', 'fie', 'gie', 'tst', 'dst',
        ));
        if ($position === false) {
            return false;
        }
        $letters = $this->letters($this->word);

        switch (mb_substr($this->word, $position, null, 'UTF-8')) {
            case 'atie':
                if (!$this->inR1($position)) {
                    return false;
                }
                $this->replace($position, 'eer');
                return true;

            case 'iteit':
                if (!$this->inR1($position)) {
                    return false;
                }
                $this->replace($position, '');
                $this->lengthenV();
                return true;

            case 'heid':
            case 'sel':
            case 'ster':
                if (!$this->inR1($position)) {
                    return false;
                }
                $this->replace($position, '');
                return true;

            case 'rder':
                $this->replace($position, 'r');
                return true;

            case 'ing':
            case 'isme':
            case 'erij':
                // Exception added to avoid conflating `schilderij` (painting) and `schild` (shield).
                if ($this->precededBy($position, 'ild')) {
                    $this->replace($position, 'er');
                    return true;
                }
                if (!$this->inR1($position)) {
                    return false;
                }
                $this->replace($position, '');
                $this->lengthenV();
                return true;

            case 'arij':
                if (!$this->inR1($position) || !$this->isC($letters, $position)) {
                    return false;
                }
                $this->replace($position, 'aar');
                return true;

            case 'fie':
                if (!$this->inR2($position)) {
                    return false;
                }
                $this->replace($position, 'f');
                $this->lengthenV();
                return true;

            case 'gie':
                if (!$this->inR2($position)) {
                    return false;
                }
                $this->replace($position, 'g');
                $this->lengthenV();
                return true;

            case 'tst':
                if (!$this->inR1($position) || !$this->isC($letters, $position)) {
                    return false;
                }
                $this->replace($position, 't');
                return true;

            default: // 'dst'
                if (!$this->inR1($position) || !$this->isC($letters, $position)) {
                    return false;
                }
                $this->replace($position, 'd');
                return true;
        }
    }

    /**
     * Step 4
     * (
     *     'ioneel'  (R1 <-'ie')
     *     'atief'   (R1 <-'eer')
     *     'baar'    (R1 delete)
     *     'naar'    (R1 V <-'n')
     *     'laar'    (R1 V <-'l')
     *     'raar'    (R1 V <-'r')
     *     'tant'    (R1 <-'teer')
     *     'lijker'
     *     'lijkst'  (R1 <-'lijk')
     *     'achtig'
     *     'achtiger'
     *     'achtigst'(R1 delete)
     *     'eriger'
     *     'erigst'
     *     'erig'
     *     'end'     (R1 C delete lengthen_V)
     * )
     * or
     * (
     *     'iger'
     *     'igst'
     *     'ig'      (R1 not ('inn' atlimit) C delete lengthen_V)
     * )
     *
     * @return bool
     */
    private function step4()
    {
        $position = $this->search(array(
            'achtiger', 'achtigst', 'ioneel', 'lijker', 'lijkst', 'achtig', 'eriger', 'erigst',
            'atief', 'baar', 'naar', 'laar', 'raar', 'tant', 'erig', 'end',
        ));
        if ($position !== false && $this->inR1($position)) {
            $letters = $this->letters($this->word);

            switch (mb_substr($this->word, $position, null, 'UTF-8')) {
                case 'ioneel':
                    $this->replace($position, 'ie');
                    return true;

                case 'atief':
                    $this->replace($position, 'eer');
                    return true;

                case 'baar':
                case 'achtig':
                case 'achtiger':
                case 'achtigst':
                    $this->replace($position, '');
                    return true;

                case 'naar':
                case 'laar':
                case 'raar':
                    if ($this->isV($letters, $position)) {
                        $this->replace($position + 1, '');
                        return true;
                    }
                    break;

                case 'tant':
                    $this->replace($position, 'teer');
                    return true;

                case 'lijker':
                case 'lijkst':
                    $this->replace($position, 'lijk');
                    return true;

                default: // 'eriger', 'erigst', 'erig', 'end'
                    if ($this->isC($letters, $position)) {
                        $this->replace($position, '');
                        $this->lengthenV();
                        return true;
                    }
                    break;
            }
        }

        $position = $this->search(array('iger', 'igst', 'ig'));
        if ($position === false || !$this->inR1($position)) {
            return false;
        }

        // Exception added to avoid conflating `innig` (intimate) and `in` (in).
        if ($position === 3 && str_starts_with($this->word, 'inn')) {
            return false;
        }
        if (!$this->isC($this->letters($this->word), $position)) {
            return false;
        }
        $this->replace($position, '');
        $this->lengthenV();

        return true;
    }

    /**
     * Step 7
     * 'kt' (<-'k')
     * 'ft' (<-'f')
     * 'pt' (<-'p')
     *
     * @return bool
     */
    private function step7()
    {
        if ($this->search(array('kt', 'ft', 'pt')) === false) {
            return false;
        }
        $this->word = mb_substr($this->word, 0, -1, 'UTF-8');

        return true;
    }

    /**
     * Step 6
     * 'bb' (<-'b') 'cc' (<-'c') ... 'zz' (<-'z'): undouble the final consonant
     * 'nn' (not ('i' atlimit) <-'n')
     * 'v'  (<-'f')
     * 'z'  (<-'s')
     */
    private function step6()
    {
        $position = $this->search(array(
            'bb', 'cc', 'dd', 'ff', 'gg', 'hh', 'jj', 'kk', 'll', 'mm', 'nn',
            'pp', 'qq', 'rr', 'ss', 'tt', 'vv', 'ww', 'xx', 'zz', 'v', 'z',
        ));
        if ($position === false) {
            return;
        }

        $suffix = mb_substr($this->word, $position, null, 'UTF-8');
        if ($suffix === 'v') {
            $this->replace($position, 'f');
        } elseif ($suffix === 'z') {
            $this->replace($position, 's');
        } elseif ($suffix !== 'nn' || $this->word !== 'inn') {
            // Exception added to avoid conflating `innen` (to collect/cash) and `in` (in).
            $this->replace($position + 1, '');
        }
    }

    /**
     * Step 1c (only after a ge- prefix or infix has been removed)
     * [substring] R1 C among (
     *     'd' (not ('n' R1)
     *          ('in' atlimit <-'n') or
     *          delete)
     *     't' (not ('h' R1)
     *          not ('en' atlimit)
     *          delete)
     * )
     */
    private function step1c()
    {
        $position = $this->search(array('d', 't'));
        if ($position === false || !$this->inR1($position) || !$this->isC($this->letters($this->word), $position)) {
            return;
        }

        if (str_ends_with($this->word, 'd')) {
            if ($this->precededBy($position, 'n') && $this->inR1($position - 1)) {
                return;
            }
            // Exception added to avoid conflating `geïnd` (collected/cashed) and `in` (in).
            // Instead we conflate `geïnd` with `innen`.
            if ($this->word === 'ind') {
                $this->word = 'inn';
                return;
            }
        } else {
            if ($this->precededBy($position, 'h') && $this->inR1($position - 1)) {
                return;
            }
            // Exception added to avoid conflating `geënt` (grafted) and `en` (and).
            if ($this->word === 'ent') {
                return;
            }
        }

        $this->replace($position, '');
    }

    /**
     * Lose_prefix
     * ['ge'] test hop 3 test (gopast ('ij' or v) repeat ('ij' or v) not atlimit)
     * among (
     *     'eft' (false)
     *     'val' (false)
     *     'vali' (true)
     *     'vaa' 'vare' (false)
     *     '' (true)
     * )
     * set GE_removed
     * delete
     * do ( [substring] among ( 'ë' (<-'e') 'ï' (<-'i') ) )
     *
     * @return bool true if the prefix was removed (GE_removed)
     */
    private function losePrefix()
    {
        if (!str_starts_with($this->word, 'ge')) {
            return false;
        }
        $letters = $this->letters($this->word);
        if (count($letters) < 5 || !$this->hasVowelBeforeEnd($letters, 2)) {
            return false;
        }

        // Exceptions added: avoid conflating `geeft` and `effen`, `gevallen`/`geval` and `vallen`,
        // `gevaren`/`gevaar`/`gevaarten` and `varen`.
        $rest = substr($this->word, 2);
        $cursor = 0;
        if (str_starts_with($rest, 'vali')) {
            $cursor = 4;
        } elseif (str_starts_with($rest, 'eft') || str_starts_with($rest, 'val')
            || str_starts_with($rest, 'vaa') || str_starts_with($rest, 'vare')) {
            return false;
        }

        $this->word = $this->removeDiaeresisAt($rest, $cursor);

        return true;
    }

    /**
     * Lose_infix
     * next
     * gopast (['ge']) test hop 3 test (gopast ('ij' or v) repeat ('ij' or v) not atlimit)
     * set GE_removed
     * delete
     * do ( [substring] among ( 'ë' (<-'e') 'ï' (<-'i') ) )
     *
     * @return bool true if the infix was removed (GE_removed)
     */
    private function loseInfix()
    {
        $letters = $this->letters($this->word);
        $length = count($letters);

        // at least one letter, 'ge' and three letters
        if ($length < 6) {
            return false;
        }

        // the first 'ge' after the first letter
        $i = mb_strpos($this->word, 'ge', 1, 'UTF-8');
        if ($i === false || $i + 5 > $length || !$this->hasVowelBeforeEnd($letters, $i + 2)) {
            return false;
        }

        $before = implode('', array_slice($letters, 0, $i));
        $after = implode('', array_slice($letters, $i + 2));
        $this->word = $before . $this->removeDiaeresisAt($after, 0);

        return true;
    }

    /**
     * Replace everything from the letter $position to the end of the word by $replacement
     *
     * @param int $position
     * @param string $replacement
     */
    private function replace($position, $replacement)
    {
        $this->word = mb_substr($this->word, 0, $position, 'UTF-8') . $replacement;
    }

    /**
     * Whether the letters before the letter $position are $string
     *
     * @param int $position
     * @param string $string
     * @return bool
     */
    private function precededBy($position, $string)
    {
        return str_ends_with(mb_substr($this->word, 0, $position, 'UTF-8'), $string);
    }

    /**
     * Whether the letters $i and $i + 1 are 'ij'
     *
     * @param string[] $letters
     * @param int $i
     * @return bool
     */
    private function isIjAt(array $letters, $i)
    {
        return $letters[$i] === 'i' && isset($letters[$i + 1]) && $letters[$i + 1] === 'j';
    }

    /**
     * C: test (not 'ij' non-v) before the letter $position
     *
     * @param string[] $letters
     * @param int $position
     * @return bool
     */
    private function isC(array $letters, $position)
    {
        if ($position < 1 || isset($this->vowelSet[$letters[$position - 1]])) {
            return false;
        }

        return !($position >= 2 && $letters[$position - 2] === 'i' && $letters[$position - 1] === 'j');
    }

    /**
     * V: test (v or 'ij') before the letter $position
     *
     * @param string[] $letters
     * @param int $position
     * @return bool
     */
    private function isV(array $letters, $position)
    {
        if ($position < 1) {
            return false;
        }
        if (isset($this->vowelSet[$letters[$position - 1]])) {
            return true;
        }

        return $position >= 2 && $letters[$position - 2] === 'i' && $letters[$position - 1] === 'j';
    }

    /**
     * VX: test (next v or 'ij') before the letter $position
     *
     * @param string[] $letters
     * @param int $position
     * @return bool
     */
    private function isVX(array $letters, $position)
    {
        return $position >= 1 && $this->isV($letters, $position - 1);
    }

    /**
     * gopast ('ij' or v) repeat ('ij' or v) not atlimit, starting at $start
     *
     * @param string[] $letters
     * @param int $start
     * @return bool
     */
    private function hasVowelBeforeEnd(array $letters, $start)
    {
        $length = count($letters);

        $i = $start;
        while (true) {
            if ($i >= $length) {
                return false;
            }
            if ($this->isIjAt($letters, $i)) {
                $i += 2;
                break;
            }
            if (isset($this->vowelSet[$letters[$i]])) {
                $i++;
                break;
            }
            $i++;
        }

        while ($i < $length) {
            if ($this->isIjAt($letters, $i)) {
                $i += 2;
            } elseif (isset($this->vowelSet[$letters[$i]])) {
                $i++;
            } else {
                break;
            }
        }

        return $i < $length;
    }

    /**
     * [substring] among ( 'ë' (<-'e') 'ï' (<-'i') ) at the letter $index of $word
     *
     * @param string $word
     * @param int $index
     * @return string
     */
    private function removeDiaeresisAt($word, $index)
    {
        $letter = mb_substr($word, $index, 1, 'UTF-8');
        if ($letter !== 'ë' && $letter !== 'ï') {
            return $word;
        }

        return mb_substr($word, 0, $index, 'UTF-8')
            . ($letter === 'ë' ? 'e' : 'i')
            . mb_substr($word, $index + 1, null, 'UTF-8');
    }

    /**
     * lengthen_V
     * do (
     *     non-v_WX
     *     [substring] among (
     *         'a' 'ä' 'á' 'à' 'â'
     *         'o' 'ö' 'ó' 'ò' 'ô'
     *         'u' 'ü' 'ú' 'ù' 'û'
     *             (test (non-AEIOU or atlimit)
     *              ->ch insert ch)
     *         'e' 'é' 'è' 'ê'
     *             (test (non-AEIOU or atlimit
     *                            not (AIOU or (E atlimit))
     *                            not (next AIOU non-AEIOU))
     *              ->ch insert ch)
     *         'eë'
     *             (<-'eëe')
     *         'ië'
     *             (<-'iee')
     *     )
     * )
     */
    private function lengthenV()
    {
        $letters = $this->letters($this->word);
        $length = count($letters);

        // non-v_WX
        if ($length < 2 || isset($this->vowelWxSet[$letters[$length - 1]])) {
            return;
        }

        // position of the vowel before the final consonant
        $i = $length - 2;
        $vowel = $letters[$i];

        if ($vowel === 'ë') {
            if ($i >= 1 && ($letters[$i - 1] === 'e' || $letters[$i - 1] === 'i')) {
                $letters[$i] = $letters[$i - 1] === 'e' ? 'ëe' : 'ee';
                $this->word = implode('', $letters);
            }
            return;
        }

        if (isset($this->eSet[$vowel])) {
            // test (non-AEIOU or atlimit ...)
            if ($i > 0) {
                if (isset($this->aeiouSet[$letters[$i - 1]])) {
                    return;
                }
                // cursor is now before the non-AEIOU letter $i - 1
                $c = $i - 1;
                // not (AIOU or (E atlimit))
                if ($c >= 1 && (isset($this->aiouSet[$letters[$c - 1]]) || ($c === 1 && isset($this->eSet[$letters[0]])))) {
                    return;
                }
                // not (next AIOU non-AEIOU)
                if ($c >= 3 && isset($this->aiouSet[$letters[$c - 2]]) && !isset($this->aeiouSet[$letters[$c - 3]])) {
                    return;
                }
            }
        } elseif (isset($this->aouSet[$vowel])) {
            // test (non-AEIOU or atlimit)
            if ($i > 0 && isset($this->aeiouSet[$letters[$i - 1]])) {
                return;
            }
        } else {
            return;
        }

        // ->ch insert ch
        $letters[$i] = $vowel . $vowel;
        $this->word = implode('', $letters);
    }
}
