<?php

namespace Wamania\Snowball\Stemmer;

/**
 * Hindi stemmer.
 *
 * Port of the Snowball hindi stemming algorithm (Snowball 3.1.0,
 * https://snowballstem.org/), an implementation of "A Lightweight Stemmer for
 * Hindi" (http://www.kbcs.in/downloads/papers/StmmerHindi.pdf).
 *
 * The Snowball algorithms are licensed under the BSD 3-Clause license, see NOTICE.
 */
class Hindi extends Stem
{
    /**
     * The algorithm does not use vowels
     */
    protected static $vowels = array();

    /**
     * The suffixes of figure 3 of the paper, in Devanagari, longest first.
     * Each suffix starting with a vowel is included with the independent vowel
     * and with the dependent vowel sign, plus the virama and the independent 'अ'.
     */
    protected static $suffixes = array(
        // 5 letters
        'आऊंगी', 'ाऊंगी', 'आएंगी', 'ाएंगी', 'आइयाँ', 'ाइयाँ', 'आइयों', 'ाइयों', 'अताएं', 'अनाएं',
        'अताओं', 'अनाओं', 'आइयां', 'ाइयां', 'आएंगे', 'ाएंगे', 'आऊंगा', 'ाऊंगा',
        // 4 letters
        'ूंगी', 'ेंगी', 'ऊंगी', 'एंगी', 'आएगी', 'ाएगी', 'आओगी', 'ाओगी', 'इयाँ', 'ियाँ',
        'अतीं', 'आतीं', 'ातीं', 'इयों', 'ियों', 'ताएं', 'नाएं', 'ताओं', 'नाओं', 'इयां',
        'ियां', 'ेंगे', 'एंगे', 'आओगे', 'ाओगे', 'ूंगा', 'ऊंगा', 'आएगा', 'ाएगा',
        // 3 letters
        'ेगी', 'ोगी', 'एगी', 'ओगी', 'अती', 'आती', 'ाती', 'अनी', 'तीं', 'ुआं',
        'उआं', 'आईं', 'ाईं', 'ुएं', 'आएं', 'उएं', 'ाएं', 'ुओं', 'आओं', 'उओं',
        'ाओं', 'ोगे', 'ओगे', 'अते', 'आते', 'ाते', 'अने', 'आने', 'ाने', 'आइए',
        'ाइए', 'अकर', 'आकर', 'ाकर', 'ेगा', 'एगा', 'अता', 'आता', 'ाता', 'अना',
        'आना', 'ाना', 'आया', 'ाया',
        // 2 letters
        'ती', 'नी', 'आँ', 'ाँ', 'ीं', 'आं', 'ें', 'ईं', 'ों', 'एं',
        'ओं', 'ां', 'ते', 'ने', 'आई', 'ाई', 'आए', 'इए', 'ाए', 'िए',
        'आओ', 'ाओ', 'कर', 'ता', 'ना',
        // 1 letter
        'ी', 'ु', 'ू', 'अ', 'आ', 'इ', 'े', 'ई', 'उ', 'ऊ',
        'ो', '्', 'ए', 'ओ', 'ा', 'ि',
    );

    /**
     * Suffixes with a leading implicit 'a': only removed when preceded by a consonant
     * @var array<string, int>
     */
    protected static $afterConsonant = array(
        'ताएं' => 1, 'ताओं' => 1, 'नाएं' => 1, 'नाओं' => 1, 'तीं' => 1, 'ती' => 1,
        'नी' => 1, 'ते' => 1, 'ने' => 1, 'कर' => 1, 'ता' => 1, 'ना' => 1,
    );

    /**
     * The consonants, including the nukta and the precomposed letters with nukta
     * @var array<string, int>
     */
    protected static $consonants = array(
        'क' => 1, 'ख' => 1, 'ग' => 1, 'घ' => 1, 'ङ' => 1,
        'च' => 1, 'छ' => 1, 'ज' => 1, 'झ' => 1, 'ञ' => 1,
        'ट' => 1, 'ठ' => 1, 'ड' => 1, 'ढ' => 1, 'ण' => 1,
        'त' => 1, 'थ' => 1, 'द' => 1, 'ध' => 1, 'न' => 1,
        'प' => 1, 'फ' => 1, 'ब' => 1, 'भ' => 1, 'म' => 1,
        'य' => 1, 'र' => 1, 'ल' => 1, 'व' => 1,
        'श' => 1, 'ष' => 1, 'स' => 1, 'ह' => 1,
        'ळ' => 1,
        '़' => 1,
        // precomposed letters with nukta, escaped to avoid Unicode normalisation
        "\u{0929}" => 1, "\u{0931}" => 1, "\u{0934}" => 1, "\u{0958}" => 1, "\u{0959}" => 1, "\u{095A}" => 1,
        "\u{095B}" => 1, "\u{095C}" => 1, "\u{095D}" => 1, "\u{095E}" => 1, "\u{095F}" => 1,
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

        $this->removeSuffix();

        return $this->word;
    }

    /**
     * Delete the longest suffix of the list which leaves at least one letter.
     * The suffixes with a leading implicit 'a' (ताएं ताओं नाएं नाओं तीं ती नी ते ने कर ता ना)
     * must be preceded by a consonant, which is not the first letter; otherwise the
     * next shorter matching suffix is tried.
     */
    private function removeSuffix()
    {
        $letters = $this->letters($this->word);
        $length = count($letters);

        foreach (static::$suffixes as $suffix) {
            if (!str_ends_with($this->word, $suffix)) {
                continue;
            }
            $position = $length - mb_strlen($suffix, 'UTF-8');
            if ($position < 1) {
                continue;
            }
            if (isset(static::$afterConsonant[$suffix])
                && ($position < 2 || !isset(static::$consonants[$letters[$position - 1]]))) {
                continue;
            }

            $this->word = implode('', array_slice($letters, 0, $position));

            return;
        }
    }
}
