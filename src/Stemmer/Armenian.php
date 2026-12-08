<?php

namespace Wamania\Snowball\Stemmer;

/**
 * Armenian stemmer.
 *
 * Port of the Snowball armenian stemming algorithm (Snowball 3.1.0,
 * https://snowballstem.org/).
 *
 * The Snowball algorithms are licensed under the BSD 3-Clause license, see NOTICE.
 */
class Armenian extends Stem
{
    /**
     * All armenian vowels: ա է ի օ ւ ե ո ը
     */
    protected static $vowels = array('ա', 'է', 'ի', 'օ', 'ւ', 'ե', 'ո', 'ը');

    /**
     * {@inheritdoc}
     */
    public function stem($word)
    {
        if (preg_match('//u', $word) !== 1) {
            return $word;
        }

        $this->word = mb_strtolower($word, 'UTF-8');

        $this->rv();
        $this->r1();
        $this->r2();

        // All suffixes are removed inside RV only
        $this->ending();
        $this->verb();
        $this->adjective();
        $this->noun();

        return $this->word;
    }

    /**
     * RV (pV in the Snowball algorithm) is the region after the first vowel,
     * or the end of the word if it contains no vowel.
     */
    protected function rv()
    {
        $letters = $this->letters($this->word);

        $this->rvIndex = count($letters);
        foreach ($letters as $i => $letter) {
            if (isset($this->vowelSet[$letter])) {
                $this->rvIndex = $i + 1;
                break;
            }
        }
        $this->rv = mb_substr($this->word, $this->rvIndex, null, 'UTF-8');
    }

    /**
     * Ending
     * Search for the longest among the following suffixes in RV
     *      ությանն   ությանը   ությանս   ությանդ   ության   ներում   ներից   ներին   ներով
     *      երում   անում   վանից   ները   ներն   ների   ներդ   երից   երին   երով   վանս   վանը
     *      վանդ   ոջից   անով   երի   երդ   երն   երը   ուն   ուդ   անը   անդ   վան   ոջը   ոջս
     *      ոջդ   ուց   ցից   վից   վով   ամբ   ներ   ին   սա   ոջ   ից   ոց   վի   ով   ան   եր
     *      վա   ը   ն   դ   ց   ի
     * and delete it if it is in R2
     */
    private function ending()
    {
        $position = $this->searchIfInRv(array(
            'ությանն', 'ությանը', 'ությանս', 'ությանդ', 'ության', 'ներում', 'ներից', 'ներին', 'ներով',
            'երում', 'անում', 'վանից', 'ները', 'ներն', 'ների', 'ներդ', 'երից', 'երին', 'երով', 'վանս', 'վանը',
            'վանդ', 'ոջից', 'անով', 'երի', 'երդ', 'երն', 'երը', 'ուն', 'ուդ', 'անը', 'անդ', 'վան', 'ոջը', 'ոջս',
            'ոջդ', 'ուց', 'ցից', 'վից', 'վով', 'ամբ', 'ներ', 'ին', 'սա', 'ոջ', 'ից', 'ոց', 'վի', 'ով', 'ան', 'եր',
            'վա', 'ը', 'ն', 'դ', 'ց', 'ի',
        ));

        // the longest suffix is chosen first, a shorter one is not tried if it is not in R2
        if ($position !== false && $this->inR2($position)) {
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
        }
    }

    /**
     * Verb
     * Search for the longest among the following suffixes in RV
     *      վեցինք   ացրինք   ելուց   ալուց   ացնալ   եցնել   կոտել   եցվել   ացվել   եցինք   ացինք
     *      վեցիր   վեցիք   վեցին   ացրիր   ացրեց   ացրիք   ացրին   ացանք   վում   ալու   ելու   անալ
     *      ալով   ելով   ալիս   ելիս   ենալ   ցնել   ատել   ոտել   եցիր   ացիր   եցիք   ացիք   եցին
     *      ացին   ացար   ացավ   ացաք   ացան   վեցի   ացրի   եցար   եցավ   ցանք   ում   վել   ըալ   ըել
     *      նել   տել   ված   ցաք   ցան   ացա   ացի   եցա   չել   եցի   անք   ար   ավ   աք   ան   ալ
     *      ել   եց   աց   վե   ա
     * and delete it
     */
    private function verb()
    {
        $this->deleteSuffix(array(
            'վեցինք', 'ացրինք', 'ելուց', 'ալուց', 'ացնալ', 'եցնել', 'կոտել', 'եցվել', 'ացվել', 'եցինք', 'ացինք',
            'վեցիր', 'վեցիք', 'վեցին', 'ացրիր', 'ացրեց', 'ացրիք', 'ացրին', 'ացանք', 'վում', 'ալու', 'ելու', 'անալ',
            'ալով', 'ելով', 'ալիս', 'ելիս', 'ենալ', 'ցնել', 'ատել', 'ոտել', 'եցիր', 'ացիր', 'եցիք', 'ացիք', 'եցին',
            'ացին', 'ացար', 'ացավ', 'ացաք', 'ացան', 'վեցի', 'ացրի', 'եցար', 'եցավ', 'ցանք', 'ում', 'վել', 'ըալ', 'ըել',
            'նել', 'տել', 'ված', 'ցաք', 'ցան', 'ացա', 'ացի', 'եցա', 'չել', 'եցի', 'անք', 'ար', 'ավ', 'աք', 'ան', 'ալ',
            'ել', 'եց', 'աց', 'վե', 'ա',
        ));
    }

    /**
     * Adjective
     * Search for the longest among the following suffixes in RV
     *      երորդ   որէն   ովին   լայն   րորդ   ական   եկեն   որակ   վուն   երեն   արան   ավետ
     *      բար   պես   ակի   ալի   կոտ   գին   եղ   են   իվ   ատ   ին
     * and delete it
     */
    private function adjective()
    {
        $this->deleteSuffix(array(
            'երորդ', 'որէն', 'ովին', 'լայն', 'րորդ', 'ական', 'եկեն', 'որակ', 'վուն', 'երեն', 'արան', 'ավետ',
            'բար', 'պես', 'ակի', 'ալի', 'կոտ', 'գին', 'եղ', 'են', 'իվ', 'ատ', 'ին',
        ));
    }

    /**
     * Noun
     * Search for the longest among the following suffixes in RV
     *      ություն   մունք   անակ   անօց   արան   ստան   եղէն   յուն   վածք   ավոր   ուհի   ույթ
     *      ույք   ուստ   ալիք   անիք   ունք   ածո   արք   պան   ենք   յակ   ոնք   որդ   չեք   վոր
     *      ուկ   ուս   իչք   գար   իկ   իչ   իք   ոց   ցի   իլ   ու   ակ   ան   ք
     * and delete it
     */
    private function noun()
    {
        $this->deleteSuffix(array(
            'ություն', 'մունք', 'անակ', 'անօց', 'արան', 'ստան', 'եղէն', 'յուն', 'վածք', 'ավոր', 'ուհի', 'ույթ',
            'ույք', 'ուստ', 'ալիք', 'անիք', 'ունք', 'ածո', 'արք', 'պան', 'ենք', 'յակ', 'ոնք', 'որդ', 'չեք', 'վոր',
            'ուկ', 'ուս', 'իչք', 'գար', 'իկ', 'իչ', 'իք', 'ոց', 'ցի', 'իլ', 'ու', 'ակ', 'ան', 'ք',
        ));
    }

    /**
     * Deletes the longest of the given suffixes (sorted longest first) that lies in RV
     *
     * @param string[] $suffixes
     */
    private function deleteSuffix($suffixes)
    {
        if (($position = $this->searchIfInRv($suffixes)) !== false) {
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
        }
    }
}
