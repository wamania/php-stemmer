<?php

namespace Wamania\Snowball\Stemmer;

/**
 * Irish stemmer.
 *
 * Port of the Snowball irish stemming algorithm (Snowball 3.1.0, https://snowballstem.org/).
 *
 * The Snowball algorithms are licensed under the BSD 3-Clause license, see NOTICE.
 */
class Irish extends Stem
{
    /**
     * All irish vowels
     */
    protected static $vowels = array('a', 'e', 'i', 'o', 'u', 'á', 'é', 'í', 'ó', 'ú');

    /**
     * {@inheritdoc}
     */
    public function stem($word)
    {
        if (preg_match('//u', $word) !== 1) {
            return $word;
        }

        $this->word = mb_strtolower($word, 'UTF-8');

        $this->initialMorph();

        // RV is the region after the first vowel, R1 and R2 are defined as usual,
        // all of them on the word after the initial mutation has been removed.
        $this->rvIndex = $this->firstVowelEnd();
        $this->r1();
        $this->r2();

        // Do each of the suffix steps.
        $this->nounSuffix();
        $this->derivationalSuffix();
        $this->verbSuffix();

        return $this->word;
    }

    /**
     * Initial mutations, searched at the beginning of the word
     * h-   n-   t-   d'   m'   b'
     *      delete
     * d'fh
     *      replace with f
     * sh   ts
     *      replace with s
     * mb   bh
     *      replace with b
     * gc   ch
     *      replace with c
     * nd   dh
     *      replace with d
     * bhf  fh
     *      replace with f
     * ng   gh
     *      replace with g
     * bp   ph
     *      replace with p
     * dt   th
     *      replace with t
     * mh
     *      replace with m
     */
    private function initialMorph()
    {
        $prefixes = array(
            "d'fh" => 'f', 'bhf' => 'f',
            'h-' => '', 'n-' => '', 't-' => '', "d'" => '', "m'" => '', "b'" => '',
            'sh' => 's', 'ts' => 's', 'mb' => 'b', 'bh' => 'b', 'gc' => 'c', 'ch' => 'c',
            'nd' => 'd', 'dh' => 'd', 'fh' => 'f', 'ng' => 'g', 'gh' => 'g', 'bp' => 'p',
            'ph' => 'p', 'dt' => 't', 'th' => 't', 'mh' => 'm',
        );

        foreach ($prefixes as $prefix => $replacement) {
            if (str_starts_with($this->word, $prefix)) {
                $this->word = $replacement.substr($this->word, strlen($prefix));
                return;
            }
        }
    }

    /**
     * RV is the region after the first vowel, or the end of the word if there is no vowel.
     *
     * @return int
     */
    private function firstVowelEnd()
    {
        $letters = $this->letters($this->word);
        foreach ($letters as $i => $letter) {
            if (isset($this->vowelSet[$letter])) {
                return $i + 1;
            }
        }

        return count($letters);
    }

    /**
     * Noun suffixes
     * Search for the longest among the following suffixes, and perform the action indicated.
     * amh   eamh   abh   eabh   aibh   ibh   aimh   imh   aíocht   íocht   aíochta   íochta
     *      delete if in R1
     * ire   irí   aire   airí
     *      delete if in R2
     */
    private function nounSuffix()
    {
        $position = $this->search(array(
            'aíochta', 'aíocht', 'íochta', 'íocht', 'eamh', 'eabh', 'aibh', 'aimh', 'aire', 'airí',
            'amh', 'abh', 'ibh', 'imh', 'ire', 'irí'
        ));
        if ($position === false) {
            return;
        }

        $suffix = mb_substr($this->word, $position, null, 'UTF-8');
        $inRegion = in_array($suffix, array('ire', 'irí', 'aire', 'airí'), true)
            ? $this->inR2($position)
            : $this->inR1($position);

        if ($inRegion) {
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
        }
    }

    /**
     * Derivational suffixes
     * Search for the longest among the following suffixes, and perform the action indicated.
     * acht   eacht   ach   each   eachtúil   eachta   achtúil   achta
     *      delete if in R2
     * arcacht   arcachtaí   arcachta
     *      replace with arc
     * gineach   gineas   ginis
     *      replace with gin
     * grafaíoch   grafaíocht   grafaíochta   grafaíochtaí
     *      replace with graf
     * paite   patach   pataigh   patacha
     *      replace with paite
     * óideach   óideacha   óidigh
     *      replace with óid
     */
    private function derivationalSuffix()
    {
        // suffix => replacement, null means delete if in R2 (longest suffixes first)
        $suffixes = array(
            'grafaíochtaí' => 'graf', 'grafaíochta' => 'graf', 'grafaíocht' => 'graf',
            'arcachtaí' => 'arc', 'grafaíoch' => 'graf',
            'eachtúil' => null, 'óideacha' => 'óid', 'arcachta' => 'arc',
            'achtúil' => null, 'arcacht' => 'arc', 'óideach' => 'óid', 'gineach' => 'gin',
            'patacha' => 'paite', 'pataigh' => 'paite',
            'eachta' => null, 'gineas' => 'gin', 'óidigh' => 'óid', 'patach' => 'paite',
            'eacht' => null, 'achta' => null, 'ginis' => 'gin', 'paite' => 'paite',
            'acht' => null, 'each' => null,
            'ach' => null,
        );

        foreach ($suffixes as $suffix => $replacement) {
            if (!str_ends_with($this->word, $suffix)) {
                continue;
            }

            $position = mb_strlen($this->word, 'UTF-8') - mb_strlen($suffix, 'UTF-8');
            if ($replacement === null) {
                if ($this->inR2($position)) {
                    $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
                }
            } else {
                $this->word = mb_substr($this->word, 0, $position, 'UTF-8').$replacement;
            }

            return;
        }
    }

    /**
     * Verb suffixes
     * Search for the longest among the following suffixes, and perform the action indicated.
     * imid   aimid   ímid   aímid   faidh   fidh
     *      delete if in RV
     * ain   eadh   adh   áil   tear   tar
     *      delete if in R1
     */
    private function verbSuffix()
    {
        $position = $this->search(array(
            'aimid', 'aímid', 'faidh', 'imid', 'ímid', 'fidh', 'eadh', 'tear',
            'ain', 'adh', 'áil', 'tar'
        ));
        if ($position === false) {
            return;
        }

        $suffix = mb_substr($this->word, $position, null, 'UTF-8');
        $inRegion = in_array($suffix, array('ain', 'eadh', 'adh', 'áil', 'tear', 'tar'), true)
            ? $this->inR1($position)
            : $this->inRv($position);

        if ($inRegion) {
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
        }
    }
}
