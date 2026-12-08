<?php

namespace Wamania\Snowball\Stemmer;

use Wamania\Snowball\Transliterate;

/**
 * Spanish stemmer.
 *
 * Port of the Snowball spanish stemming algorithm (Snowball 3.1.0,
 * https://snowballstem.org/).
 *
 * The Snowball algorithms are licensed under the BSD 3-Clause license, see NOTICE.
 */
class Spanish extends Stem
{
    /**
     * All spanish vowels
     */
    protected static $vowels = array('a', 'e', 'i', 'o', 'u', 'á', 'é', 'í', 'ó', 'ú', 'ü');

    /**
     * {@inheritdoc}
     */
    public function stem($word)
    {
        if (preg_match('//u', $word) !== 1) {
            return $word;
        }

        $this->word = mb_strtolower($word, 'UTF-8');

        $this->markRv();
        $this->r1();
        $this->r2();

        $this->step0();

        $word = $this->word;
        $this->step1();

        // Do step 2a if no ending was removed by step 1.
        if ($this->word == $word) {
            $this->step2a();

            // Do Step 2b if step 2a was done, but failed to remove a suffix.
            if ($this->word == $word) {
                $this->step2b();
            }
        }

        $this->step3();
        $this->finish();

        return $this->word;
    }

    /**
     * RV:
     * If the second letter is a consonant, RV is the region after the next following vowel,
     * or if the first two letters are vowels, RV is the region after the next consonant,
     * and otherwise (consonant-vowel case) RV is the region after the third letter.
     * If the word begins with a vowel followed by a consonant, but no vowel follows, RV is the region
     * after that consonant.
     * But RV is the end of the word if these positions cannot be found.
     */
    private function markRv()
    {
        $letters = $this->letters($this->word);
        $length = count($letters);

        $this->rvIndex = $length;

        if ($length < 2) {
            return;
        }

        $firstIsVowel = isset($this->vowelSet[$letters[0]]);
        $secondIsVowel = isset($this->vowelSet[$letters[1]]);

        // If the second letter is a consonant, RV is the region after the next following vowel
        if (!$secondIsVowel) {
            for ($i = 2; $i < $length; $i++) {
                if (isset($this->vowelSet[$letters[$i]])) {
                    $this->rvIndex = $i + 1;
                    return;
                }
            }
        }

        // if the word begins with a vowel, RV is the region after the next consonant
        if ($firstIsVowel) {
            for ($i = 1; $i < $length; $i++) {
                if (!isset($this->vowelSet[$letters[$i]])) {
                    $this->rvIndex = $i + 1;
                    return;
                }
            }
            return;
        }

        // consonant-vowel case: RV is the region after the third letter
        if ($secondIsVowel && $length >= 3) {
            $this->rvIndex = 3;
        }
    }

    /**
     * Step 0: Attached pronoun
     *
     * Search for the longest among the following suffixes
     *      me   se   sela   selo   selas   selos   la   le   lo   las   les   los   nos
     *
     * and delete it, if comes after one of
     *      (a) iéndo   ándo   ár   ér   ír
     *      (b) ando   iendo   ar   er   ir
     *      (c) yendo following u
     *
     *  in RV. In the case of (c), yendo must lie in RV, but the preceding u can be outside it.
     *  In the case of (a), deletion is followed by removing the acute accent (for example, haciéndola -> haciendo).
     */
    private function step0()
    {
        if ( ($position = $this->search(array('selas', 'selos', 'las', 'los', 'les', 'nos', 'selo', 'sela', 'me', 'se', 'la', 'le', 'lo' ))) !== false) {
            $suffixe = mb_substr($this->word, $position, null, 'UTF-8');

            // a
            $a = array('iéndo', 'ándo', 'ár', 'ér', 'ír');
            $a = array_map(function($item) use ($suffixe) {
                return $item . $suffixe;
            }, $a);

            if ( ($position2 = $this->searchIfInRv($a)) !== false) {
                $suffixe2 = mb_substr($this->word, $position2, null, 'UTF-8');
                $suffixe2 = Transliterate::utf8_latin_to_ascii($suffixe2); // unaccent
                $this->word = mb_substr($this->word, 0, $position2, 'UTF-8');
                $this->word .= $suffixe2;
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
                return true;
            }

            // b
            $b = array('iendo', 'ando', 'ar', 'er', 'ir');
            $b = array_map(function($item) use ($suffixe) {
                return $item . $suffixe;
            }, $b);

            if ( ($position2 = $this->searchIfInRv($b)) !== false) {
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
                return true;
            }

            // c
            if ( ($position2 = $this->searchIfInRv(array('yendo' . $suffixe))) !== false) {
                $before = mb_substr($this->word, ($position2-1), 1, 'UTF-8');
                if ($before == 'u') {
                    $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Step 1: Standard suffix removal
     *      Search for the longest among the following suffixes, and perform the action indicated.
     */
    private function step1()
    {
        // anza   anzas   ico   ica   icos   icas   ismo   ismos   able   ables   ible   ibles   ista
        // istas   oso   osa   osos   osas   amiento   amientos   imiento   imientos
        //      delete if in R2
        if ( ($position = $this->search(array(
            'imientos', 'imiento', 'amientos', 'amiento', 'osas', 'osos', 'osa', 'oso', 'istas', 'ista', 'ibles',
            'ible', 'ables', 'able', 'ismos', 'ismo', 'icas', 'icos', 'ica', 'ico', 'anzas', 'anza'))) !== false) {

            if ($this->inR2($position)) {
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
            }
            return true;
        }

        // adora   ador   ación   adoras   adores   aciones   ante   antes   ancia   ancias
        // acion (misspelling of ación)
        //      delete if in R2
        //      if preceded by ic, delete if in R2
        if ( ($position = $this->search(array(
            'adoras', 'adora', 'aciones', 'ación', 'acion', 'adores', 'ador', 'antes', 'ante', 'ancias', 'ancia'))) !== false) {

            if ($this->inR2($position)) {
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8');

                if ( ($position2 = $this->searchIfInR2(array('ic'))) !== false) {
                    $this->word = mb_substr($this->word, 0, $position2, 'UTF-8');
                }
            }
            return true;
        }

        // logía   logías
        //      replace with log if in R2
        if ( ($position = $this->search(array('logías', 'logía'))) !== false) {
            if ($this->inR2($position)) {
                $this->word = preg_replace('#(logías|logía)$#u', 'log', $this->word);
            }
            return true;
        }

        // ución   uciones
        // ucion (misspelling of ución)
        //      replace with u if in R2
        if ( ($position = $this->search(array('uciones', 'ución', 'ucion'))) !== false) {
            if ($this->inR2($position)) {
                $this->word = preg_replace('#(uciones|ución|ucion)$#u', 'u', $this->word);
            }
            return true;
        }

        // encia   encias
        //      replace with ente if in R2
        if ( ($position = $this->search(array('encias', 'encia'))) !== false) {
            if ($this->inR2($position)) {
                $this->word = preg_replace('#(encias|encia)$#u', 'ente', $this->word);
            }
            return true;
        }

        // amente
        //      delete if in R1
        //      if preceded by iv, delete if in R2 (and if further preceded by at, delete if in R2), otherwise,
        //      if preceded by os, ic or ad, delete if in R2
        if ( ($position = $this->search(array('amente'))) !== false) {

            // delete if in R1
            if ($this->inR1($position)) {
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8');

                // if preceded by iv, delete if in R2 (and if further preceded by at, delete if in R2), otherwise,
                if ( ($position2 = $this->searchIfInR2(array('iv'))) !== false) {
                    $this->word = mb_substr($this->word, 0, $position2, 'UTF-8');
                    if ( ($position3 = $this->searchIfInR2(array('at'))) !== false) {
                        $this->word = mb_substr($this->word, 0, $position3, 'UTF-8');
                    }

                // if preceded by os, ic or ad, delete if in R2
                } elseif ( ($position4 = $this->searchIfInR2(array('os', 'ic', 'ad'))) !== false) {
                    $this->word = mb_substr($this->word, 0, $position4, 'UTF-8');
                }
            }
            return true;
        }

        // mente
        //      delete if in R2
        //      if preceded by ante, able or ible, delete if in R2
        if ( ($position = $this->search(array('mente'))) !== false) {

            // delete if in R2
            if ($this->inR2($position)) {
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8');

                // if preceded by ante, able or ible, delete if in R2
                if ( ($position2 = $this->searchIfInR2(array('ante', 'able', 'ible'))) !== false) {
                    $this->word = mb_substr($this->word, 0, $position2, 'UTF-8');
                }
            }
            return true;
        }

        // idad   idades
        //      delete if in R2
        //      if preceded by abil, ic or iv, delete if in R2
        if ( ($position = $this->search(array('idades', 'idad'))) !== false) {

            // delete if in R2
            if ($this->inR2($position)) {
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8');

                // if preceded by abil, ic or iv, delete if in R2
                if ( ($position2 = $this->searchIfInR2(array('abil', 'ic', 'iv'))) !== false) {
                    $this->word = mb_substr($this->word, 0, $position2, 'UTF-8');
                }
            }
            return true;
        }

        // iva   ivo   ivas   ivos
        //      delete if in R2
        //      if preceded by at, delete if in R2
        if ( ($position = $this->search(array('ivas', 'ivos', 'iva', 'ivo'))) !== false) {

            // delete if in R2
            if ($this->inR2($position)) {
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8');

                // if preceded by at, delete if in R2
                if ( ($position2 = $this->searchIfInR2(array('at'))) !== false) {
                    $this->word = mb_substr($this->word, 0, $position2, 'UTF-8');
                }
            }
            return true;
        }

        return false;
    }

    /**
     * Step 2a: Verb suffixes beginning y
     *      Search for the longest among the following suffixes in RV, and if found, delete if preceded by u.
     *      ya   ye   yan   yen   yeron   yendo   yo   yó   yas   yes   yais   yamos
     *      (Note that the preceding u need not be in RV.)
     */
    private function step2a()
    {
        if ( ($position = $this->searchIfInRv(array(
            'yamos', 'yendo', 'yeron', 'yan', 'yen', 'yais', 'yas', 'yes', 'yo', 'yó', 'ya', 'ye'))) !== false) {

            $before = mb_substr($this->word, ($position-1), 1, 'UTF-8');
            if ($before == 'u') {
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
                return true;
            }
        }

        return false;
    }

    /**
     * Step 2b: Other verb suffixes
     *      Search for the longest among the following suffixes in RV, and perform the action indicated.
     *
     *      en   es   éis   emos
     *          delete, and if preceded by gu delete the u (the gu need not be in RV)
     *
     *      arían   arías   arán   arás   aríais   aría   aréis   aríamos   aremos   ará   aré
     *      erían   erías   erán   erás   eríais   ería   eréis   eríamos   eremos   erá   eré
     *      irían   irías   irán   irás   iríais   iría   iréis   iríamos   iremos   irá   iré
     *      aba   ada   ida   ía   ara   iera   ad   ed   id   ase   iese   aste   iste   an   aban   ían
     *      aran   ieran   asen   iesen   aron   ieron   ado   ido   ando   iendo   ió   ar   er   ir   as
     *      abas   adas   idas   ías   aras   ieras   ases   ieses   ís   áis   abais   íais   arais
     *      ierais   aseis   ieseis   asteis   isteis   ados   idos   amos   ábamos   íamos   imos
     *      áramos   iéramos   iésemos   ásemos
     *          delete
     */
    private function step2b()
    {
        $position = $this->searchIfInRv(array(
            'aríamos', 'eríamos', 'iríamos', 'iéramos', 'iésemos',
            'aríais', 'aremos', 'eríais', 'eremos', 'iríais', 'iremos', 'ierais', 'ieseis', 'asteis', 'isteis',
            'ábamos', 'áramos', 'ásemos',
            'arían', 'arías', 'aréis', 'erían', 'erías', 'eréis', 'irían', 'irías', 'iréis', 'ieran', 'iesen',
            'ieron', 'iendo', 'ieras', 'ieses', 'abais', 'arais', 'aseis', 'íamos',
            'emos', 'arán', 'arás', 'aría', 'erán', 'erás', 'ería', 'irán', 'irás', 'iría', 'iera', 'iese', 'aste',
            'iste', 'aban', 'aran', 'asen', 'aron', 'ando', 'abas', 'adas', 'idas', 'aras', 'ases', 'íais', 'ados',
            'idos', 'amos', 'imos',
            'éis', 'ará', 'aré', 'erá', 'eré', 'irá', 'iré', 'aba', 'ada', 'ida', 'ara', 'ase', 'ían', 'ado', 'ido',
            'ías', 'áis',
            'en', 'es', 'ía', 'ad', 'ed', 'id', 'an', 'ió', 'ar', 'er', 'ir', 'as', 'ís'
        ));
        if ($position === false) {
            return false;
        }

        $suffix = mb_substr($this->word, $position, null, 'UTF-8');
        $this->word = mb_substr($this->word, 0, $position, 'UTF-8');

        // en   es   éis   emos
        //      delete, and if preceded by gu delete the u (the gu need not be in RV)
        if (in_array($suffix, array('en', 'es', 'éis', 'emos'), true) && str_ends_with($this->word, 'gu')) {
            $this->word = mb_substr($this->word, 0, -1, 'UTF-8');
        }

        return true;
    }

    /**
     * Step 3: residual suffix
     * Search for the longest among the following suffixes in RV, and perform the action indicated.
     */
    private function step3()
    {
        // os   a   o   á   í   ó
        //      delete if in RV
        if ( ($position = $this->searchIfInRv(array('os', 'a', 'o', 'á', 'í', 'ó'))) !== false) {
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
            return true;
        }

        // e   é
        //      delete if in RV, and if preceded by gu with the u in RV delete the u
        if ( ($position = $this->searchIfInRv(array('e', 'é'))) !== false) {
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8');

            if ( ($position2 = $this->searchIfInRv(array('u'))) !== false) {
                $before = mb_substr($this->word, ($position2-1), 1, 'UTF-8');
                if ($before == 'g') {
                    $this->word = mb_substr($this->word, 0, $position2, 'UTF-8');
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * And finally:
     * Remove acute accents
     */
    private function finish()
    {
        $this->word = str_replace(array('á', 'í', 'ó', 'é', 'ú'), array('a', 'i', 'o', 'e', 'u'), $this->word);
    }
}
