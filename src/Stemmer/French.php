<?php

namespace Wamania\Snowball\Stemmer;

/**
 * French stemmer.
 *
 * Port of the Snowball french stemming algorithm (Snowball 3.1.0,
 * https://snowballstem.org/).
 *
 * The Snowball algorithms are licensed under the BSD 3-Clause license, see NOTICE.
 *
 * @link https://snowballstem.org/algorithms/french/stemmer.html
 * @author wamania
 *
 */
class French extends Stem
{
    /**
     * All french vowels
     */
    protected static $vowels = array('a', 'e', 'i', 'o', 'u', 'y', 'â', 'à', 'ë', 'é', 'ê', 'è', 'ï', 'î', 'ô', 'û', 'ù');

    /**
     * {@inheritdoc}
     */
    public function stem($word)
    {
        if (preg_match('//u', $word) !== 1) {
            return $word;
        }

        $this->word = mb_strtolower($word, 'UTF-8');

        $this->elisions();
        $this->step0();

        $this->rv();
        $this->r1();
        $this->r2();

        // Do step 2a if step 1 removed no ending (or only handled amment, emment, ment, ments),
        // and step 2b if step 2a removed no ending either.
        // If one of them removed an ending do step 3, otherwise step 4.
        if ($this->step1() || $this->step2a() || $this->step2b()) {
            $this->step3();
        } else {
            $this->step4();
        }

        $this->step5();
        $this->step6();
        $this->finish();

        return $this->word;
    }

    /**
     * Elisions
     * If the word begins with c', d', j', l', m', n', s', t' or qu' followed by at least one letter, remove it.
     *     [ (elision_char or 'qu') ''' ] not atlimit delete
     */
    private function elisions()
    {
        $this->word = preg_replace("#^(?:[cdjlmnst]|qu)'(?=.)#su", '', $this->word);
    }

    /**
     *  Assume the word is in lower case.
     *  Then, working from left to right, put into upper case u or i preceded and followed by a vowel,
     *  and y preceded or followed by a vowel. u after q is also put into upper case.
     *  Replace ë and ï with He and Hi (the H marks a diaeresis). For example,
     *      jouer       ->      joUer
     *      ennuie      ->      ennuIe
     *      yeux        ->      Yeux
     *      quand       ->      qUand
     *      croÿez      ->      croYez
     *      naïve       ->      naHive
     */
    private function step0()
    {
        $letters = $this->letters($this->word);

        // After a replacement the same position is checked again, like Snowball's "repeat goto"
        $i = 0;
        while ($i < count($letters)) {
            $letter = $letters[$i];
            $next = isset($letters[$i + 1]) ? $letters[$i + 1] : '';

            if (isset($this->vowelSet[$letter])) {
                // u or i preceded and followed by a vowel
                if ( (($next === 'u') || ($next === 'i')) && isset($letters[$i + 2]) && isset($this->vowelSet[$letters[$i + 2]]) ) {
                    $letters[$i + 1] = strtoupper($next);
                    continue;
                }

                // y preceded by a vowel
                if ($next === 'y') {
                    $letters[$i + 1] = 'Y';
                    continue;
                }
            }

            // ë -> He, ï -> Hi
            if ($letter === 'ë') {
                array_splice($letters, $i, 1, array('H', 'e'));
                continue;
            }
            if ($letter === 'ï') {
                array_splice($letters, $i, 1, array('H', 'i'));
                continue;
            }

            // y followed by a vowel
            if ( ($letter === 'y') && isset($this->vowelSet[$next]) ) {
                $letters[$i] = 'Y';
                continue;
            }

            // u after q
            if ( ($letter === 'q') && ($next === 'u') ) {
                $letters[$i + 1] = 'U';
                continue;
            }

            $i++;
        }

        $this->word = implode('', $letters);
    }

    /**
     * Step 1: Standard suffix removal
     * Search for the longest among the following suffixes, and perform the action indicated.
     *
     * @return boolean True if an ending was removed (amment, emment, ment and ments always return false)
     */
    private function step1()
    {
        $position = $this->search(array(
            'issements', 'issement', 'atrices',
            'atrice', 'ateurs', 'ations', 'logies', 'usions', 'utions', 'ements', 'amment', 'emment',
            'ances', 'iqUes', 'ismes', 'ables', 'istes', 'ateur', 'ation', 'logie', 'usion', 'ution', 'ences',
            'ement', 'euses', 'ments',
            'ance', 'iqUe', 'isme', 'able', 'iste', 'ence', 'ités', 'ives', 'eaux', 'euse', 'ment',
            'eux', 'ité', 'ive', 'ifs', 'aux', 'oux',
            'if'));

        if ($position === false) {
            return false;
        }

        $suffix = mb_substr($this->word, $position, null, 'UTF-8');

        // ance   iqUe   isme   able   iste   eux   ances   iqUes   ismes   ables   istes
        //     delete if in R2
        if (in_array($suffix, array('ances', 'iqUes', 'ismes', 'ables', 'istes', 'ance', 'iqUe', 'isme', 'able', 'iste', 'eux'))) {
            if (!$this->inR2($position)) {
                return false;
            }
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8');

            return true;
        }

        // atrice   ateur   ation   atrices   ateurs   ations
        //      delete if in R2
        //      if preceded by ic, delete if in R2, else replace by iqU
        if (in_array($suffix, array('atrices', 'ateurs', 'ations', 'atrice', 'ateur', 'ation'))) {
            if (!$this->inR2($position)) {
                return false;
            }
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8');

            if ( ($position2 = $this->search(array('ic'))) !== false) {
                if ($this->inR2($position2)) {
                    $this->word = mb_substr($this->word, 0, $position2, 'UTF-8');
                } else {
                    $this->word = mb_substr($this->word, 0, $position2, 'UTF-8') . 'iqU';
                }
            }

            return true;
        }

        // logie   logies
        //      replace with log if in R2
        if (in_array($suffix, array('logies', 'logie'))) {
            if (!$this->inR2($position)) {
                return false;
            }
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8') . 'log';

            return true;
        }

        // usion   ution   usions   utions
        //      replace with u if in R2
        if (in_array($suffix, array('usions', 'utions', 'usion', 'ution'))) {
            if (!$this->inR2($position)) {
                return false;
            }
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8') . 'u';

            return true;
        }

        // ence   ences
        //      replace with ent if in R2
        if (in_array($suffix, array('ences', 'ence'))) {
            if (!$this->inR2($position)) {
                return false;
            }
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8') . 'ent';

            return true;
        }

        // ement   ements
        //      delete if in RV
        //      if preceded by iv, delete if in R2 (and if further preceded by at, delete if in R2), otherwise,
        //      if preceded by eus, delete if in R2, else replace by eux if in R1, otherwise,
        //      if preceded by abl or iqU, delete if in R2, otherwise,
        //      if preceded by ièr or Ièr, replace by i if in RV
        if (in_array($suffix, array('ements', 'ement'))) {
            if (!$this->inRv($position)) {
                return false;
            }
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8');

            // if preceded by iv, delete if in R2 (and if further preceded by at, delete if in R2), otherwise,
            if ( ($position = $this->searchIfInR2(array('iv'))) !== false) {
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
                if ( ($position2 = $this->searchIfInR2(array('at'))) !== false) {
                    $this->word = mb_substr($this->word, 0, $position2, 'UTF-8');
                }

            // if preceded by eus, delete if in R2, else replace by eux if in R1, otherwise,
            } elseif ( ($position = $this->search(array('eus'))) !== false) {
                if ($this->inR2($position)) {
                    $this->word = mb_substr($this->word, 0, $position, 'UTF-8');

                } elseif ($this->inR1($position)) {
                    $this->word = mb_substr($this->word, 0, $position, 'UTF-8') . 'eux';
                }

            // if preceded by abl or iqU, delete if in R2, otherwise,
            } elseif ( ($position = $this->searchIfInR2(array('abl', 'iqU'))) !== false) {
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8');

            // if preceded by ièr or Ièr, replace by i if in RV
            } elseif ( ($position = $this->searchIfInRv(array('ièr', 'Ièr'))) !== false) {
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8') . 'i';
            }

            return true;
        }

        // ité   ités
        //      delete if in R2
        //      if preceded by abil, delete if in R2, else replace by abl, otherwise,
        //      if preceded by ic, delete if in R2, else replace by iqU, otherwise,
        //      if preceded by iv, delete if in R2
        if (in_array($suffix, array('ités', 'ité'))) {
            if (!$this->inR2($position)) {
                return false;
            }
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8');

            // if preceded by abil, delete if in R2, else replace by abl, otherwise,
            if ( ($position = $this->search(array('abil'))) !== false) {
                if ($this->inR2($position)) {
                    $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
                } else {
                    $this->word = mb_substr($this->word, 0, $position, 'UTF-8') . 'abl';
                }

            // if preceded by ic, delete if in R2, else replace by iqU, otherwise,
            } elseif ( ($position = $this->search(array('ic'))) !== false) {
                if ($this->inR2($position)) {
                    $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
                } else {
                    $this->word = mb_substr($this->word, 0, $position, 'UTF-8') . 'iqU';
                }

            // if preceded by iv, delete if in R2
            } elseif ( ($position = $this->searchIfInR2(array('iv'))) !== false) {
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
            }

            return true;
        }

        // if   ive   ifs   ives
        //      delete if in R2
        //      if preceded by at, delete if in R2 (and if further preceded by ic, delete if in R2, else replace by iqU)
        if (in_array($suffix, array('ives', 'ifs', 'ive', 'if'))) {
            if (!$this->inR2($position)) {
                return false;
            }
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8');

            if ( ($position = $this->searchIfInR2(array('at'))) !== false) {
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8');

                if ( ($position2 = $this->search(array('ic'))) !== false) {
                    if ($this->inR2($position2)) {
                        $this->word = mb_substr($this->word, 0, $position2, 'UTF-8');
                    } else {
                        $this->word = mb_substr($this->word, 0, $position2, 'UTF-8') . 'iqU';
                    }
                }
            }

            return true;
        }

        // eaux
        //      replace with eau
        if ($suffix === 'eaux') {
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8') . 'eau';

            return true;
        }

        // aux
        //      replace with al if in R1
        if ($suffix === 'aux') {
            if (!$this->inR1($position)) {
                return false;
            }
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8') . 'al';

            return true;
        }

        // oux
        //      replace with ou if preceded by b, h, j, l, n or p
        if ($suffix === 'oux') {
            if (!preg_match('#[bhjlnp]oux$#u', $this->word)) {
                return false;
            }
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8') . 'ou';

            return true;
        }

        // euse   euses
        //      delete if in R2, else replace by eux if in R1
        if (in_array($suffix, array('euses', 'euse'))) {
            if ($this->inR2($position)) {
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8');

                return true;
            }
            if ($this->inR1($position)) {
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8') . 'eux';

                return true;
            }

            return false;
        }

        // issement   issements
        //      delete if in R1 and preceded by a non-vowel
        if (in_array($suffix, array('issements', 'issement'))) {
            if ( (!$this->inR1($position)) || ($position === 0) ) {
                return false;
            }
            $letter = mb_substr($this->word, $position - 1, 1, 'UTF-8');
            if (isset($this->vowelSet[$letter])) {
                return false;
            }
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8');

            return true;
        }

        // The following endings are handled, but step 2a is done anyway.

        // amment
        //      replace with ant if in RV
        if ($suffix === 'amment') {
            if ($this->inRv($position)) {
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8') . 'ant';
            }

            return false;
        }

        // emment
        //      replace with ent if in RV
        if ($suffix === 'emment') {
            if ($this->inRv($position)) {
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8') . 'ent';
            }

            return false;
        }

        // ment   ments
        //      delete if preceded by a vowel in RV
        if ($position > 0) {
            $before = $position - 1;
            $letter = mb_substr($this->word, $before, 1, 'UTF-8');
            if ( $this->inRv($before) && (isset($this->vowelSet[$letter])) ) {
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
            }
        }

        return false;
    }

    /**
     * Step 2a: Verb suffixes beginning i
     *  In steps 2a and 2b all tests are confined to the RV region.
     *  Search for the longest among the following suffixes and if found, delete if preceded by a non-vowel
     *  other than H.
     *      îmes   ît   îtes   i   ie   ies   ir   ira   irai   iraIent   irais   irait   iras   irent   irez   iriez
     *      irions   irons   iront   is   issaIent   issais   issait   issant   issante   issantes   issants   isse
     *      issent   isses   issez   issiez   issions   issons   it
     *  (Note that the non-vowel itself must also be in RV.)
     *
     * @return boolean True if an ending was removed
     */
    private function step2a()
    {
        if ( ($position = $this->searchIfInRv(array(
            'issaIent', 'issantes',
            'iraIent', 'issante', 'issants', 'issions',
            'irions', 'issais', 'issait', 'issant', 'issent', 'issiez', 'issons',
            'irais', 'irait', 'irent', 'iriez', 'irons', 'iront', 'isses', 'issez',
            'îmes', 'îtes', 'irai', 'iras', 'irez', 'isse',
            'ies', 'ira',
            'ît', 'ie', 'ir', 'is', 'it',
            'i'))) !== false) {

            $before = $position - 1;
            $letter = mb_substr($this->word, $before, 1, 'UTF-8');
            if ( $this->inRv($before) && ($letter !== 'H') && (!isset($this->vowelSet[$letter])) ) {
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8');

                return true;
            }
        }

        return false;
    }

    /**
     * Do step 2b if step 2a was done, but failed to remove a suffix.
     * Step 2b: Other verb suffixes
     * Search for the longest among all the following suffixes, and perform the action indicated.
     *
     * @return boolean True if an ending was removed
     */
    private function step2b()
    {
        $position = $this->searchIfInRv(array(
            'eraIent', 'assions',
            'erions', 'assent', 'assiez',
            'èrent', 'erais', 'erait', 'eriez', 'erons', 'eront', 'aIent', 'antes', 'asses', 'aises',
            'ions', 'erai', 'eras', 'erez', 'âmes', 'âtes', 'ante', 'ants', 'asse', 'aise', 'eais',
            'ées', 'era', 'iez', 'ait', 'ant', 'ais',
            'ée', 'és', 'er', 'ez', 'ât', 'ai', 'as',
            'é', 'a'));

        if ($position === false) {
            return false;
        }

        $suffix = mb_substr($this->word, $position, null, 'UTF-8');

        // ions
        //      delete if in R2
        if ($suffix === 'ions') {
            if (!$this->inR2($position)) {
                return false;
            }
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8');

            return true;
        }

        // é   ée   ées   és   èrent   er   era   erai   eraIent   erais   erait   eras   erez   eriez   erions   erons   eront   ez   iez
        // eais
        //      delete
        if (in_array($suffix, array(
            'ées', 'èrent', 'erais', 'erait', 'erai', 'eraIent', 'eras', 'erez', 'eriez',
            'erions', 'erons', 'eront', 'era', 'er', 'iez', 'ez', 'és', 'ée', 'é', 'eais'))) {

            $this->word = mb_substr($this->word, 0, $position, 'UTF-8');

            return true;
        }

        // ais   aise   aises
        //      delete, unless preceded by auv or épl, or by al which is preceded by just one letter
        //      (balais, mauvais, déplais)
        if (in_array($suffix, array('aises', 'aise', 'ais'))) {
            $before = mb_substr($this->word, 0, $position, 'UTF-8');
            if ( str_ends_with($before, 'auv') || str_ends_with($before, 'épl') ) {
                return false;
            }
            if ( str_ends_with($before, 'al') && ($position === 3) ) {
                return false;
            }
            $this->word = $before;

            return true;
        }

        // âmes   ât   âtes   a   ai   aIent   ait   ant   ante   antes   ants   as   asse   assent   asses   assiez   assions
        //      delete
        //      if preceded by e, delete
        $before = $position - 1;
        $letter = mb_substr($this->word, $before, 1, 'UTF-8');
        if ( $this->inRv($before) && ($letter === 'e') ) {
            $this->word = mb_substr($this->word, 0, $before, 'UTF-8');

        } else {
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
        }

        return true;
    }

    /**
     * Step 3: Replace final Y with i or final ç with c
     */
    private function step3()
    {
        $this->word = preg_replace('#(Y)$#u', 'i', $this->word);
        $this->word = preg_replace('#(ç)$#u', 'c', $this->word);
    }

    /**
     * Step 4: Residual suffix
     */
    private function step4()
    {
        // If the word ends s, not preceded by a, i, o, u, è or s, delete it.
        // (Hi counts as a non-vowel here, so naïs becomes naï.)
        if (preg_match('#(?:[^aiouès]|Hi)s$#u', $this->word)) {
            $this->word = mb_substr($this->word, 0, -1, 'UTF-8');
        }

        // In the rest of step 4, all tests are confined to the RV region.
        $position = $this->searchIfInRv(array('ière', 'Ière', 'ier', 'Ier', 'ion', 'e'));
        if ($position === false) {
            return false;
        }

        $suffix = mb_substr($this->word, $position, null, 'UTF-8');

        // ion
        //      delete if in R2 and preceded by s or t
        if ($suffix === 'ion') {
            if (!$this->inR2($position)) {
                return false;
            }
            $before = $position - 1;
            $letter = mb_substr($this->word, $before, 1, 'UTF-8');
            if ( $this->inRv($before) && (($letter === 's') || ($letter === 't')) ) {
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8');

                return true;
            }

            return false;
        }

        // ier   ière   Ier   Ière
        //      replace with i
        if ($suffix !== 'e') {
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8') . 'i';

            return true;
        }

        // e
        //      delete
        $this->word = mb_substr($this->word, 0, $position, 'UTF-8');

        return true;
    }

    /**
     * Step 5: Undouble
     * If the word ends enn, onn, ett, ell or eill, delete the last letter
     */
    private function step5()
    {
        if ($this->search(array('eill', 'enn', 'onn', 'ett', 'ell')) !== false) {
            $this->word = mb_substr($this->word, 0, -1, 'UTF-8');
        }
    }

    /**
     * Step 6: Un-accent
     * If the words ends é or è followed by at least one non-vowel, remove the accent from the e.
     */
    private function step6()
    {
        $this->word = preg_replace('#(é|è)([^'.$this->plainVowels.']+)$#u', 'e$2', $this->word);
    }

    /**
     * And finally:
     * Turn any remaining I, U and Y letters in the word back into lower case,
     * replace He by ë and Hi by ï, and delete any other H.
     */
    private function finish()
    {
        $this->word = str_replace(array('He', 'Hi', 'H', 'I', 'U', 'Y'), array('ë', 'ï', '', 'i', 'u', 'y'), $this->word);
    }

    /**
     *  If the word begins with two vowels, RV is the region after the third letter,
     *  otherwise the region after the first vowel not at the beginning of the word,
     *  or the end of the word if these positions cannot be found.
     *  (Exceptionally, par, col or tap, at the beginning of a word is also taken to define RV as the region to their right,
     *  and so is ni followed by a vowel, so RV starts after that vowel.)
     */
    protected function rv()
    {
        $letters = $this->letters($this->word);
        $length = count($letters);

        $this->rv = '';
        $this->rvIndex = $length;

        if ($length < 3) {
            return true;
        }

        // If the word begins with two vowels, RV is the region after the third letter
        if ( (isset($this->vowelSet[$letters[0]])) && (isset($this->vowelSet[$letters[1]])) ) {
            $this->rv = mb_substr($this->word, 3, null, 'UTF-8');
            $this->rvIndex = 3;
            return true;
        }

        // (Exceptionally, par, col or tap, at the beginning of a word is also taken to define RV as the region to their right.)
        // (ni followed by a vowel: niais, nierais, nié, niâmes, nièrent)
        $begin3 = $letters[0] . $letters[1] . $letters[2];
        $begin2 = $letters[0] . $letters[1];
        if ( in_array($begin3, array('par', 'col', 'tap')) || (($begin2 === 'ni') && isset($this->vowelSet[$letters[2]])) ) {
            $this->rv = mb_substr($this->word, 3, null, 'UTF-8');
            $this->rvIndex = 3;
            return true;
        }

        //  otherwise the region after the first vowel not at the beginning of the word,
        for ($i=1; $i<$length; $i++) {
            if (isset($this->vowelSet[$letters[$i]])) {
                $this->rv = mb_substr($this->word, ($i + 1), null, 'UTF-8');
                $this->rvIndex = $i + 1;
                return true;
            }
        }

        return false;
    }
}
