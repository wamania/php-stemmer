<?php

namespace Wamania\Snowball\Stemmer;

/**
 * Nepali stemmer.
 *
 * Port of the Snowball nepali stemming algorithm (Snowball 3.1.0,
 * https://snowballstem.org/), by Ingroj Shrestha, Oleg Bartunov and Shreeya Singh Dhakal.
 *
 * The Snowball algorithms are licensed under the BSD 3-Clause license, see NOTICE.
 */
class Nepali extends Stem
{
    /**
     * {@inheritdoc}
     */
    public function stem($word)
    {
        if (preg_match('//u', $word) !== 1) {
            return $word;
        }

        $this->word = mb_strtolower($word, 'UTF-8');

        // There are no regions: all suffixes are removed from the whole word.
        $this->removeCategory1();

        // repeat ( do remove_category_2  remove_category_3 )
        do {
            $this->removeCategory2();
        } while ($this->removeCategory3());

        return $this->word;
    }

    /**
     * Category 1 suffixes (postpositions), search for the longest of
     * मार्फत   द्वारा   सँगै   संग   सँग   लाइ   लाई   पछि   ले   रत   मै   मा
     *      delete
     * को   का   कि   की   कै
     *      delete if not preceded by ए or े
     */
    private function removeCategory1()
    {
        $position = $this->search(array(
            'मार्फत', 'द्वारा',
            'सँगै',
            'संग', 'सँग', 'लाइ', 'लाई', 'पछि',
            'ले', 'रत', 'मै', 'मा', 'को', 'का', 'कि', 'की', 'कै',
        ));
        if ($position === false) {
            return;
        }

        $word = mb_substr($this->word, 0, $position, 'UTF-8');
        $suffix = mb_substr($this->word, $position, null, 'UTF-8');

        if (str_starts_with($suffix, 'क') && (str_ends_with($word, 'ए') || str_ends_with($word, 'े'))) {
            return;
        }

        $this->word = $word;
    }

    /**
     * Category 2 suffixes
     * ँ   ं
     *      delete if preceded by यौ, छौ, नौ or थे
     * ै
     *      delete if preceded by त्र
     */
    private function removeCategory2()
    {
        if (str_ends_with($this->word, 'ँ') || str_ends_with($this->word, 'ं')) {
            $word = mb_substr($this->word, 0, -1, 'UTF-8');
            if (str_ends_with($word, 'यौ') || str_ends_with($word, 'छौ') || str_ends_with($word, 'नौ') || str_ends_with($word, 'थे')) {
                $this->word = $word;
            }

            return;
        }

        if (str_ends_with($this->word, 'ै')) {
            $word = mb_substr($this->word, 0, -1, 'UTF-8');
            if (str_ends_with($word, 'त्र')) {
                $this->word = $word;
            }
        }
    }

    /**
     * Category 3 suffixes (verb endings and plural), search for the longest of
     * थिइस्   हुनेछ   हुन्छ   नेछस्   नेछन्   इएकी   इएका   इएको   िएकी   िएका   िएको   इछन्   िछन्   इछस्
     * िछस्   एछन्   ेछन्   एछस्   ेछस्   छिन्   छेस्   छ्यौ   थिन्   थियो   थियौ   थिस्   थ्यो   थ्यौ
     * दियो   देखि   देखी   लान्   माथि   नेकै   नेका   नेको   नेछौ   होस्   इन्छ   िन्छ   नेछु   इछौ   िछौ
     * इस्   िस्   ियो   इयो   एका   ेका   एकी   ेकी   एकै   ेकै   एको   ेको   एछु   ेछु   एछौ   ेछौ   छन्
     * छस्   थिए   पर्   भयो   हरु   हरू   िदा   इदा   िदो   इदो   िदै   इदै   नेछ   इछ   िछ   एछ   ेछ   छु
     * छे   छौ   थी   थे   दा   दी   दै   दो   नु   ने   यो   यौ   छ
     *      delete
     *
     * @return bool true if a suffix was removed
     */
    private function removeCategory3()
    {
        $position = $this->search(array(
            'थिइस्', 'हुनेछ', 'हुन्छ', 'नेछस्', 'नेछन्',
            'इएकी', 'इएका', 'इएको', 'िएकी', 'िएका', 'िएको', 'इछन्', 'िछन्', 'इछस्', 'िछस्', 'एछन्',
            'ेछन्', 'एछस्', 'ेछस्', 'छिन्', 'छेस्', 'छ्यौ', 'थिन्', 'थियो', 'थियौ', 'थिस्', 'थ्यो',
            'थ्यौ', 'दियो', 'देखि', 'देखी', 'लान्', 'माथि', 'नेकै', 'नेका', 'नेको', 'नेछौ', 'होस्',
            'इन्छ', 'िन्छ', 'नेछु',
            'इछौ', 'िछौ', 'इस्', 'िस्', 'ियो', 'इयो', 'एका', 'ेका', 'एकी', 'ेकी', 'एकै', 'ेकै', 'एको',
            'ेको', 'एछु', 'ेछु', 'एछौ', 'ेछौ', 'छन्', 'छस्', 'थिए', 'पर्', 'भयो', 'हरु', 'हरू', 'िदा',
            'इदा', 'िदो', 'इदो', 'िदै', 'इदै', 'नेछ',
            'इछ', 'िछ', 'एछ', 'ेछ', 'छु', 'छे', 'छौ', 'थी', 'थे', 'दा', 'दी', 'दै', 'दो', 'नु', 'ने',
            'यो', 'यौ',
            'छ',
        ));
        if ($position === false) {
            return false;
        }

        $this->word = mb_substr($this->word, 0, $position, 'UTF-8');

        return true;
    }
}
