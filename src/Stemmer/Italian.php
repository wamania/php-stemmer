<?php

namespace Wamania\Snowball\Stemmer;

/**
 * Italian stemmer.
 *
 * Port of the Snowball italian stemming algorithm (Snowball 3.1.0,
 * https://snowballstem.org/).
 *
 * The Snowball algorithms are licensed under the BSD 3-Clause license, see NOTICE.
 */
class Italian extends Stem
{
    /**
     * All Italian vowels
     */
    protected static $vowels = array('a', 'e', 'i', 'o', 'u', 'à', 'è', 'ì', 'ò', 'ù');

    /**
     * Elided articles, prepositions and pronouns at the start of a word
     * @var string[]
     */
    private static $elisions = array(
        "quell'", "quest'", "dall'", "dell'", "nell'", "sull'", "tutt'", "all'", "gl'", "un'",
        "d'", "l'", "m'", "s'", "t'", "v'",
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

        $this->elisions();
        $this->prelude();

        $this->rv();
        // Otherwise "divano" stems to "div" and collides with "diva".
        if (str_starts_with($this->word, 'divan')) {
            $this->rvIndex = 5;
            $this->rv = mb_substr($this->word, 5, null, 'UTF-8');
        }
        $this->r1();
        $this->r2();

        $this->step0();

        $word = $this->word;
        $this->step1();

        //Do step 2 if no ending was removed by step 1.
        if ($word == $this->word) {
            $this->step2();
        }

        $this->step3a();
        $this->step3b();
        $this->finish();

        return $this->word;
    }

    /**
     * Elisions
     * Remove one of d' l' m' s' t' v' all' dall' dell' gl' nell' quell' quest' sull' tutt' un'
     * at the start of the word, unless it is the whole word.
     */
    private function elisions()
    {
        foreach (self::$elisions as $elision) {
            if (str_starts_with($this->word, $elision)) {
                if ($this->word !== $elision) {
                    $this->word = substr($this->word, strlen($elision));
                }
                return;
            }
        }
    }

    /**
     * Prelude
     * First, replace all acute accents by grave accents, and put u after q into upper case.
     * Then, in one pass from left to right, put u or i preceded and followed by a vowel into upper
     * case. (See note on vowel marking.)
     */
    private function prelude()
    {
        $this->word = str_replace(
            array('á', 'é', 'í', 'ó', 'ú', 'qu'),
            array('à', 'è', 'ì', 'ò', 'ù', 'qU'),
            $this->word
        );

        $letters = $this->letters($this->word);
        $length = count($letters);
        $changed = false;
        for ($i = 0; $i < $length - 2; $i++) {
            if (isset($this->vowelSet[$letters[$i]])
                && ($letters[$i + 1] === 'u' || $letters[$i + 1] === 'i')
                && isset($this->vowelSet[$letters[$i + 2]])) {
                $letters[$i + 1] = strtoupper($letters[$i + 1]);
                $changed = true;
            }
        }
        if ($changed) {
            $this->word = implode('', $letters);
        }
    }

    /**
     * Step 0: Attached pronoun
     * Search for the longest among the following suffixes
     *     ci gli la le li lo mi ne si ti vi sene gliela gliele glieli glielo gliene
     *     mela mele meli melo mene tela tele teli telo tene cela cele celi celo cene
     *     vela vele veli velo vene
     * following one of (in RV)
     *     (a) ando endo
     *     (b) ar er ir
     * In case of (a) the suffix is deleted, in case (b) it is replaced by e.
     */
    private function step0()
    {
        $position = $this->search(array(
            'gliela', 'gliele', 'glieli', 'glielo', 'gliene',
            'sene', 'mela', 'mele', 'meli', 'melo', 'mene', 'tela', 'tele', 'teli', 'telo', 'tene', 'cela',
            'cele', 'celi', 'celo', 'cene', 'vela', 'vele', 'veli', 'velo', 'vene',
            'gli', 'la', 'le', 'li', 'lo', 'mi', 'ne', 'si', 'ti', 'vi', 'ci'));
        if ($position === false) {
            return;
        }

        $before = mb_substr($this->word, 0, $position, 'UTF-8');

        // (a) ando endo: delete
        if (str_ends_with($before, 'ando') || str_ends_with($before, 'endo')) {
            if ($this->inRv($position - 4)) {
                $this->word = $before;
            }

        // (b) ar er ir: replace by e
        } elseif (str_ends_with($before, 'ar') || str_ends_with($before, 'er') || str_ends_with($before, 'ir')) {
            if ($this->inRv($position - 2)) {
                $this->word = $before . 'e';
            }
        }
    }

    /**
     * Step 1: Standard suffix removal
     * Search for the longest among the following suffixes, and perform the action indicated.
     */
    private function step1()
    {
        // amente
        //      delete if in R1
        //      if preceded by iv, delete if in R2 (and if further preceded by at, delete if in R2), otherwise,
        //      if preceded by os, ic or abil, delete if in R2
        if ( ($position = $this->search(array('amente'))) !== false) {
            if (!$this->inR1($position)) {
                return false;
            }
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8');

            // if preceded by iv, delete if in R2 (and if further preceded by at, delete if in R2), otherwise,
            if ( ($position2 = $this->searchIfInR2(array('iv'))) !== false) {
                $this->word = mb_substr($this->word, 0, $position2, 'UTF-8');
                if ( ($position3 = $this->searchIfInR2(array('at'))) !== false) {
                    $this->word = mb_substr($this->word, 0, $position3, 'UTF-8');
                }

                // if preceded by os, ic or abil, delete if in R2
            } elseif ( ($position4 = $this->searchIfInR2(array('abil', 'os', 'ic'))) !== false) {
                $this->word = mb_substr($this->word, 0, $position4, 'UTF-8');
            }
            return true;
        }

        // anza anze ico ici ica ice iche ichi ismo ismi abile abili ibile ibili ista iste isti istà istè istì
        // oso osi osa ose mente atrice atrici ante anti
        //      delete if in R2
        if ( ($position = $this->search(array(
            'atrice', 'atrici',
            'abile', 'abili', 'ibile', 'ibili', 'mente',
            'anza', 'anze', 'iche', 'ichi', 'ismo', 'ismi', 'ista', 'iste', 'isti', 'istà', 'istè', 'istì', 'ante', 'anti',
            'ico', 'ici', 'ica', 'ice', 'oso', 'osi', 'osa', 'ose'
        ))) !== false) {

            if ($this->inR2($position)) {
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
            }
            return true;
        }

        // azione   azioni   atore   atori
        //      delete if in R2
        //      if preceded by ic, delete if in R2
        if ( ($position = $this->search(array('azione', 'azioni', 'atore', 'atori'))) !== false) {
            if ($this->inR2($position)) {
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8');

                if ( ($position2 = $this->searchIfInR2(array('ic'))) !== false) {
                    $this->word = mb_substr($this->word, 0, $position2, 'UTF-8');
                }
            }
            return true;
        }

        // logia   logie
        //      replace with log if in R2
        if ( ($position = $this->search(array('logia', 'logie'))) !== false) {
            if ($this->inR2($position)) {
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8') . 'log';
            }
            return true;
        }

        // uzione   uzioni   usione   usioni
        //      replace with u if in R2
        if ( ($position = $this->search(array('uzione', 'uzioni', 'usione', 'usioni'))) !== false) {
            if ($this->inR2($position)) {
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8') . 'u';
            }
            return true;
        }

        // enza   enze
        //      replace with ente if in R2
        if ( ($position = $this->search(array('enza', 'enze'))) !== false) {
            if ($this->inR2($position)) {
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8') . 'ente';
            }
            return true;
        }

        // amento   amenti   imento   imenti
        //      delete if in RV
        if ( ($position = $this->search(array('amento', 'amenti', 'imento', 'imenti'))) !== false) {
            if ($this->inRv($position)) {
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
            }
            return true;
        }

        // ità
        //      delete if in R2
        //      if preceded by abil, ic or iv, delete if in R2
        if ( ($position = $this->search(array('ità'))) !== false) {
            if (!$this->inR2($position)) {
                return false;
            }
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8');

            if ( ($position2 = $this->searchIfInR2(array('abil', 'ic', 'iv'))) !== false) {
                $this->word = mb_substr($this->word, 0, $position2, 'UTF-8');
            }
            return true;
        }

        // ivo   ivi   iva   ive
        //      delete if in R2
        //      if preceded by at, delete if in R2 (and if further preceded by ic, delete if in R2)
        if ( ($position = $this->search(array('ivo', 'ivi', 'iva', 'ive'))) !== false) {
            if (!$this->inR2($position)) {
                return false;
            }
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8');

            if ( ($position2 = $this->searchIfInR2(array('at'))) !== false) {
                $this->word = mb_substr($this->word, 0, $position2, 'UTF-8');
                if ( ($position3 = $this->searchIfInR2(array('ic'))) !== false) {
                    $this->word = mb_substr($this->word, 0, $position3, 'UTF-8');
                }
            }
            return true;
        }

        return false;
    }

    /**
     * Step 2: Verb suffixes
     * Search for the longest among the following suffixes in RV, and if found, delete.
     */
    private function step2()
    {
        if ( ($position = $this->searchIfInRv(array(
            'erebbero', 'irebbero',
            'assero', 'assimo', 'eranno', 'erebbe', 'eremmo', 'ereste', 'eresti', 'essero', 'iranno', 'irebbe',
            'iremmo', 'ireste', 'iresti', 'iscano', 'iscono', 'issero',
            'arono', 'avamo', 'avano', 'avate', 'eremo', 'erete', 'erono', 'evamo', 'evano', 'evate', 'iremo',
            'irete', 'irono', 'ivamo', 'ivano', 'ivate',
            'ammo', 'ando', 'asse', 'assi', 'emmo', 'enda', 'ende', 'endi', 'endo', 'erai', 'erei', 'Yamo', 'iamo',
            'immo', 'irai', 'irei', 'isca', 'isce', 'isci', 'isco',
            'ano', 'are', 'ata', 'ate', 'ati', 'ato', 'ava', 'avi', 'avo', 'erà', 'ere', 'erò', 'ete', 'eva',
            'evi', 'evo', 'irà', 'ire', 'irò', 'ita', 'ite', 'iti', 'ito', 'iva', 'ivi', 'ivo', 'ono', 'uta', 'ute',
            'uti', 'uto',
            'ar', 'ir'))) !== false) {

            $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
        }
    }

    /**
     * Step 3a
     * Delete a final a, e, i, o, à, è, ì or ò if it is in RV, and a preceding i if it is in RV
     */
    private function step3a()
    {
        if ($this->searchIfInRv(array('a', 'e', 'i', 'o', 'à', 'è', 'ì', 'ò')) !== false) {
            $this->word = mb_substr($this->word, 0, -1, 'UTF-8');

            if ($this->searchIfInRv(array('i')) !== false) {
                $this->word = mb_substr($this->word, 0, -1, 'UTF-8');
            }
            return true;
        }
        return false;
    }

    /**
     * Step 3b
     * Replace final ch (or gh) with c (or g) if in RV (crocch -> crocc)
     */
    private function step3b()
    {
        if ($this->searchIfInRv(array('ch', 'gh')) !== false) {
            $this->word = substr($this->word, 0, -1);
        }
    }

    /**
     * Finally
     * turn I and U back into lower case
     */
    private function finish()
    {
        $this->word = str_replace(array('I', 'U'), array('i', 'u'), $this->word);
    }
}
