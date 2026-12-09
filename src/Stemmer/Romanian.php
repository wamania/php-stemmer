<?php

namespace Wamania\Snowball\Stemmer;

/**
 * Romanian stemmer.
 *
 * Port of the Snowball romanian stemming algorithm (Snowball 3.1.0,
 * https://snowballstem.org/).
 *
 * The Snowball algorithms are licensed under the BSD 3-Clause license, see NOTICE.
 */
class Romanian extends Stem
{
    /**
     * All Romanian vowels
     */
    protected static $vowels = array('a', 'ă', 'â', 'e', 'i', 'î', 'o', 'u');

    /**
     * {@inheritdoc}
     */
    public function stem($word)
    {
        if (preg_match('//u', $word) !== 1) {
            return $word;
        }

        $this->word = mb_strtolower($word, 'UTF-8');

        $this->norm();
        $this->prelude();

        $this->rv();
        $this->r1();
        $this->r2();

        $this->step0();

        // Step 1 is repeated until no replacement occurs, step 3 is only done
        // if no suffix was removed either by step 1 or step 2.
        $standardSuffixRemoved = false;
        while ($this->step1()) {
            $standardSuffixRemoved = true;
        }

        if ($this->step2()) {
            $standardSuffixRemoved = true;
        }

        if (!$standardSuffixRemoved) {
            $this->step3();
        }

        $this->step4();
        $this->finish();

        return $this->word;
    }

    /**
     * Normalize the old cedilla forms ş and ţ to the correct comma-below forms ș and ț.
     */
    private function norm()
    {
        $this->word = str_replace(array('ş', 'ţ'), array('ș', 'ț'), $this->word);
    }

    /**
     * First, i and u between vowels are put into upper case (so that they are treated as consonants).
     * The word is scanned once from left to right, so the leftmost candidate wins
     * when a vowel neighbours two candidates.
     */
    private function prelude()
    {
        $letters = $this->letters($this->word);
        $length = count($letters);
        $changed = false;

        $i = 0;
        while ($i + 2 < $length) {
            $letter = $letters[$i + 1];
            if (
                ($letter === 'u' || $letter === 'i')
                && isset($this->vowelSet[$letters[$i]])
                && isset($this->vowelSet[$letters[$i + 2]])
            ) {
                $letters[$i + 1] = ($letter === 'u') ? 'U' : 'I';
                $changed = true;
                $i += 2;
            } else {
                $i++;
            }
        }

        if ($changed) {
            $this->word = implode('', $letters);
        }
    }

    /**
     * Step 0: Removal of plurals (and other simplifications)
     * Search for the longest among the following suffixes, and, if it is in R1, perform the action indicated.
     * @return boolean
     */
    private function step0()
    {
        // ul   ului
        //      delete
        if ( ($position = $this->search(array('ului', 'ul'))) !== false) {
            if ($this->inR1($position)) {
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
            }
            return true;
        }

        // aua
        //      replace with a
        if ( ($position = $this->search(array('aua'))) !== false) {
            if ($this->inR1($position)) {
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8') . 'a';
            }
            return true;
        }

        // ea   ele   elor
        //      replace with e
        if ( ($position = $this->search(array('elor', 'ele', 'ea'))) !== false) {
            if ($this->inR1($position)) {
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8') . 'e';
            }
            return true;
        }

        // ii   iua   iei   iile   iilor   ilor
        //      replace with i
        if ( ($position = $this->search(array('iilor', 'iile', 'ilor', 'iua', 'iei', 'ii'))) !== false) {
            if ($this->inR1($position)) {
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8') . 'i';
            }
            return true;
        }

        // ile
        //      replace with i if not preceded by ab
        if ( ($position = $this->search(array('ile'))) !== false) {
            if ($this->inR1($position)) {
                $before = ($position >= 2) ? mb_substr($this->word, ($position - 2), 2, 'UTF-8') : '';

                if ($before !== 'ab') {
                    $this->word = mb_substr($this->word, 0, $position, 'UTF-8') . 'i';
                }
            }
            return true;
        }

        // atei
        //      replace with at
        if ( ($position = $this->search(array('atei'))) !== false) {
            if ($this->inR1($position)) {
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8') . 'at';
            }
            return true;
        }

        // ație   ația
        //      replace with ați
        if ( ($position = $this->search(array('ație', 'ația'))) !== false) {
            if ($this->inR1($position)) {
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8') . 'ați';
            }
            return true;
        }

        return false;
    }

    /**
     * Step 1: Reduction of combining suffixes
     * Search for the longest among the following suffixes, and, if it is in R1, preform the replacement action indicated.
     * Then repeat this step until no replacement occurs.
     * @return boolean true if a replacement was done
     */
    private function step1()
    {
        // abilitate   abilitati   abilităi   abilități
        //      replace with abil
        if ( ($position = $this->search(array('abilitate', 'abilitati', 'abilități', 'abilităi'))) !== false) {
            return $this->replaceIfInR1($position, 'abil');
        }

        // ibilitate
        //      replace with ibil
        if ( ($position = $this->search(array('ibilitate'))) !== false) {
            return $this->replaceIfInR1($position, 'ibil');
        }

        // ivitate   ivitati   ivităi   ivități
        //      replace with iv
        if ( ($position = $this->search(array('ivitate', 'ivitati', 'ivități', 'ivităi'))) !== false) {
            return $this->replaceIfInR1($position, 'iv');
        }

        // icitate   icitati   icităi   icități   icator   icatori   iciv   iciva   icive   icivi   icivă   ical   icala   icale   icali   icală
        //      replace with ic
        if ( ($position = $this->search(array(
            'icitate', 'icitati', 'icități', 'icatori', 'icităi', 'icator', 'iciva',
            'icive', 'icivi', 'icivă', 'icala', 'icale', 'icali', 'icală', 'iciv', 'ical'))) !== false) {
            return $this->replaceIfInR1($position, 'ic');
        }

        // ativ   ativa   ative   ativi   ativă   ațiune   atoare   ator   atori   ătoare   ător   ători
        //      replace with at
        if ( ($position = $this->search(array(
            'ațiune', 'atoare', 'ătoare', 'ativa', 'ative', 'ativi', 'ativă', 'atori', 'ători',
            'ativ', 'ator', 'ător'))) !== false) {
            return $this->replaceIfInR1($position, 'at');
        }

        // itiv   itiva   itive   itivi   itivă   ițiune   itoare   itor   itori
        //      replace with it
        if ( ($position = $this->search(array(
            'ițiune', 'itoare', 'itiva', 'itive', 'itivi', 'itivă', 'itori', 'itiv', 'itor'))) !== false) {
            return $this->replaceIfInR1($position, 'it');
        }

        return false;
    }

    /**
     * Replaces the suffix starting at $position by $replacement, if it is in R1.
     * @param int $position
     * @param string $replacement
     * @return boolean true if the suffix was replaced
     */
    private function replaceIfInR1($position, $replacement)
    {
        if (!$this->inR1($position)) {
            return false;
        }

        $this->word = mb_substr($this->word, 0, $position, 'UTF-8') . $replacement;

        return true;
    }

    /**
     * Step 2: Removal of 'standard' suffixes
     * Search for the longest among the following suffixes, and, if it is in R2, perform the action indicated.
     * @return boolean true if a suffix was removed (or replaced)
     */
    private function step2()
    {
        // at   ata   ată   ati   ate   ut   uta   ută   uti   ute   it   ita   ită   iti   ite
        // ic   ica   ice   ici   ică   abil   abila   abile   abili   abilă   ibil   ibila   ibile   ibili   ibilă
        // oasa   oasă   oase   os   osi   oși   ant   anta   ante   anti   antă   ator   atori
        // itate   itati   ităi   ități   iv   iva   ive   ivi   ivă
        //      delete
        if ( ($position = $this->search(array(
            'abila', 'abile', 'abili', 'abilă', 'ibila', 'ibile', 'ibili', 'ibilă', 'atori', 'itate', 'itati', 'ități',
            'abil', 'ibil', 'oasa', 'oasă', 'oase', 'anta', 'ante', 'anti', 'antă', 'ator', 'ităi',
            'ata', 'ată', 'ati', 'ate', 'uta', 'ută', 'uti', 'ute', 'ita', 'ită', 'iti', 'ite',
            'ica', 'ice', 'ici', 'ică', 'osi', 'oși', 'ant', 'iva', 'ive', 'ivi', 'ivă',
            'at', 'ut', 'it', 'ic', 'os', 'iv'
        ))) !== false) {
            if ($this->inR2($position)) {
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
                return true;
            }
            return false;
        }

        // iune   iuni
        //      delete if preceded by ț, and replace the ț by t.
        if ( ($position = $this->search(array('iune', 'iuni'))) !== false) {
            if ($this->inR2($position) && $position >= 1) {
                $before = $position - 1;
                if (mb_substr($this->word, $before, 1, 'UTF-8') === 'ț') {
                    $this->word = mb_substr($this->word, 0, $before, 'UTF-8') . 't';
                    return true;
                }
            }
            return false;
        }

        // ism   isme   ist   ista   iste   isti   istă   iști
        //      replace with ist
        if ( ($position = $this->search(array('isme', 'ista', 'iste', 'isti', 'istă', 'iști', 'ism', 'ist'))) !== false) {
            if ($this->inR2($position)) {
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8') . 'ist';
                return true;
            }
            return false;
        }

        return false;
    }

    /**
     * Step 3: Removal of verb suffixes
     * Do step 3 if no suffix was removed either by step 1 or step 2.
     * Search for the longest among the following suffixes in RV, and perform the action indicated.
     * @return boolean
     */
    private function step3()
    {
        // are   ere   ire   âre   ind   ând   indu   ându   eze   ească   ez   ezi   ează   esc   ești
        // ește   ăsc   ăști   ăște   am   ai   au   eam   eai   ea   eați   eau   iam   iai   ia   iați
        // iau   ui   ași   arăm   arăți   ară   uși   urăm   urăți   ură   iși   irăm   irăți   iră   âi
        // âși   ârăm   ârăți   âră   asem   aseși   ase   aserăm   aserăți   aseră   isem   iseși   ise
        // iserăm   iserăți   iseră   âsem   âseși   âse   âserăm   âserăți   âseră   usem   useși   use   userăm   userăți   useră
        //      delete if preceded in RV by a consonant or u
        if ( ($position = $this->searchIfInRv(array(
            'aserăți', 'iserăți', 'âserăți', 'userăți',
            'aserăm', 'iserăm', 'âserăm', 'userăm',
            'ească', 'arăți', 'urăți', 'irăți', 'ârăți', 'aseși', 'aseră', 'iseși', 'iseră', 'âseși', 'âseră', 'useși', 'useră',
            'indu', 'ându', 'ează', 'ești', 'ește', 'ăști', 'ăște', 'eați', 'iați', 'arăm', 'urăm', 'irăm', 'ârăm',
            'asem', 'isem', 'âsem', 'usem',
            'are', 'ere', 'ire', 'âre', 'ind', 'ând', 'eze', 'ezi', 'esc', 'ăsc', 'eam', 'eai', 'eau', 'iam', 'iai', 'iau',
            'ași', 'ară', 'uși', 'ură', 'iși', 'iră', 'âși', 'âră', 'ase', 'ise', 'âse', 'use',
            'ez', 'am', 'ai', 'au', 'ea', 'ia', 'ui', 'âi'
        ))) !== false) {
            $before = $position - 1;
            if ($this->inRv($before)) {
                $letter = mb_substr($this->word, $before, 1, 'UTF-8');

                if ( (!isset($this->vowelSet[$letter])) || ($letter === 'u') ) {
                    $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
                }
            }
            return true;
        }

        // ăm   ați   em   eți   im   iți   âm   âți   seși   serăm   serăți   seră   sei   se   sesem   seseși   sese   seserăm   seserăți   seseră
        //      delete
        if ( ($position = $this->searchIfInRv(array(
            'seserăți', 'seserăm', 'serăți', 'seseră', 'seseși', 'serăm', 'sesem', 'seși', 'seră', 'sese',
            'ați', 'eți', 'iți', 'âți', 'sei', 'ăm', 'em', 'im', 'âm', 'se'
        ))) !== false) {
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
            return true;
        }

        return false;
    }

    /**
     * Step 4: Removal of final vowel
     */
    private function step4()
    {
        // Search for the longest among the suffixes "a   e   i   ie   ă " and, if it is in RV, delete it.
        if ( ($position = $this->search(array('ie', 'a', 'e', 'i', 'ă'))) !== false) {
            if ($this->inRv($position)) {
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
            }
        }

        return true;
    }

    /**
     * Finally
     * Turn I, U back into i, u
     */
    private function finish()
    {
        // Turn I, U back into i, u
        $this->word = str_replace(array('I', 'U'), array('i', 'u'), $this->word);
    }
}
