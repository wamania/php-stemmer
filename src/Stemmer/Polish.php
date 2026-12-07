<?php

namespace Wamania\Snowball\Stemmer;

/**
 * Polish stemmer.
 *
 * Port of the Snowball polish stemming algorithm (Snowball 3.1.0,
 * https://snowballstem.org/), by Dmitry Shachnev.
 *
 * The Snowball algorithms are licensed under the BSD 3-Clause license, see NOTICE.
 */
class Polish extends Stem
{
    /**
     * All polish vowels
     */
    protected static $vowels = array('a', 'ą', 'e', 'ę', 'i', 'o', 'ó', 'u', 'y');

    /**
     * Endings must leave at least this many letters in front of them.
     */
    const MIN_STEM_LENGTH = 2;

    /**
     * The endings of remove_endings(), longest first, with their action:
     *   delete     : delete
     *   deleteInR1 : delete if in R1 (otherwise try a shorter ending)
     *   s          : replace with s
     *   ł          : replace with ł
     *   szą        : delete if in R1, otherwise replace with s
     *   adjective  : delete, then remove a participle or comparative suffix
     *
     * @var array<string, string>
     */
    private static $endings = array(
        // 8
        'iałyście' => 'delete', 'ieliście' => 'delete',
        // 7
        'aliście' => 'delete', 'ałyście' => 'delete', 'iałyśmy' => 'delete', 'ieliśmy' => 'delete',
        'iliście' => 'delete', 'iłyście' => 'delete',
        // 6
        'aliśmy' => 'delete', 'ałyśmy' => 'delete', 'iejsza' => 'delete', 'iejsze' => 'delete',
        'iejszą' => 'delete', 'iliśmy' => 'delete', 'iłyśmy' => 'delete', 'liście' => 'ł', 'łyście' => 'ł',
        // 5
        'ajcie' => 'delete', 'ająca' => 'delete', 'ające' => 'delete', 'ającą' => 'delete',
        'iałam' => 'delete', 'iałaś' => 'delete', 'iałem' => 'delete', 'iałeś' => 'delete',
        'liśmy' => 'ł', 'sząca' => 's', 'szące' => 's', 'szącą' => 's', 'łyśmy' => 'ł',
        // 4
        'acie' => 'delete', 'ając' => 'delete', 'ałam' => 'delete', 'ałaś' => 'delete',
        'ałem' => 'delete', 'ałeś' => 'delete', 'ecie' => 'delete', 'iach' => 'deleteInR1',
        'iami' => 'deleteInR1', 'iała' => 'delete', 'iało' => 'delete', 'iały' => 'delete',
        'icie' => 'delete', 'iego' => 'adjective', 'ieli' => 'delete', 'iemu' => 'adjective',
        'iowi' => 'deleteInR1', 'iłam' => 'delete', 'iłaś' => 'delete', 'iłem' => 'delete', 'iłeś' => 'delete',
        // 3
        'ach' => 'deleteInR1', 'ają' => 'delete', 'ali' => 'delete', 'ami' => 'deleteInR1',
        'amy' => 'delete', 'asz' => 'delete', 'ała' => 'delete', 'ało' => 'delete', 'ały' => 'delete',
        'aść' => 'delete', 'cie' => 'delete', 'ego' => 'adjective', 'emu' => 'adjective',
        'emy' => 'delete', 'esz' => 'delete', 'eść' => 'delete', 'iał' => 'delete', 'ich' => 'adjective',
        'iej' => 'adjective', 'iem' => 'deleteInR1', 'ieć' => 'delete', 'ili' => 'delete',
        'imi' => 'adjective', 'imy' => 'delete', 'iom' => 'deleteInR1', 'isz' => 'delete',
        'iła' => 'delete', 'iło' => 'delete', 'iły' => 'delete', 'owi' => 'deleteInR1',
        'sza' => 'delete', 'sze' => 'delete', 'szą' => 'szą', 'szę' => 's', 'ych' => 'adjective',
        'ymi' => 'adjective', 'ąca' => 'delete', 'ące' => 'delete', 'ącą' => 'delete',
        'łaś' => 'ł', 'łeś' => 'ł',
        // 2
        'aj' => 'delete', 'am' => 'delete', 'ać' => 'delete', 'ał' => 'delete', 'ej' => 'adjective',
        'em' => 'deleteInR1', 'ia' => 'deleteInR1', 'ie' => 'deleteInR1', 'im' => 'adjective',
        'iu' => 'deleteInR1', 'ią' => 'deleteInR1', 'ić' => 'delete', 'ił' => 'delete',
        'om' => 'deleteInR1', 'ym' => 'adjective', 'ów' => 'deleteInR1', 'ąc' => 'delete', 'ąć' => 'delete',
        // 1
        'a' => 'deleteInR1', 'e' => 'deleteInR1', 'i' => 'deleteInR1', 'o' => 'deleteInR1',
        'u' => 'deleteInR1', 'y' => 'adjective', 'ą' => 'deleteInR1', 'ę' => 'delete',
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

        // R1 is the region after the first non-vowel following a vowel
        $this->r1();

        // Endings are only removed if at least 2 letters remain (hop 2), otherwise
        // (or if no ending is found) a final consonant with kreska is normalised.
        if (mb_strlen($this->word, 'UTF-8') < self::MIN_STEM_LENGTH || !$this->removeEndings()) {
            $this->normalizeConsonant();
        }

        return $this->word;
    }

    /**
     * remove_endings
     *
     * @return bool false if none of the endings was found
     */
    private function removeEndings()
    {
        // Conditionals, in R1:
        // byście   bym   by   byśmy   byś
        //      delete
        if (($position = $this->search(
            array('byście', 'byśmy', 'byś', 'bym', 'by'),
            max($this->r1Index, self::MIN_STEM_LENGTH)
        )) !== false) {
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8');
        }

        // Search for the longest among the endings (see $endings) and perform the action indicated.
        // An ending with an R1 condition that is not in R1 falls back to the next shorter ending.
        // The ending is split into the remaining stem and its replacement (if any).
        $stem = null;
        $replacement = '';
        $length = mb_strlen($this->word, 'UTF-8');
        foreach (self::$endings as $ending => $action) {
            if (!str_ends_with($this->word, $ending)) {
                continue;
            }
            $position = $length - mb_strlen($ending, 'UTF-8');
            if ($position < self::MIN_STEM_LENGTH) {
                continue;
            }
            if ($action === 'deleteInR1' && !$this->inR1($position)) {
                continue;
            }

            $stem = mb_substr($this->word, 0, $position, 'UTF-8');
            switch ($action) {
                case 's':
                case 'ł':
                    $replacement = $action;
                    break;
                case 'szą':
                    // R1 and delete or <- 's'
                    $replacement = $this->inR1($position) ? '' : 's';
                    break;
                case 'adjective':
                    list($stem, $replacement) = $this->removeParticipleSuffix($stem);
                    break;
            }
            break;
        }

        if ($stem === null) {
            return false;
        }

        // '
        //      delete
        // The apostrophe is looked for in front of the replacement, i.e. directly
        // after the stem (at least 2 letters must remain in front of it).
        if (str_ends_with($stem, "'") && mb_strlen($stem, 'UTF-8') > self::MIN_STEM_LENGTH) {
            $stem = mb_substr($stem, 0, -1, 'UTF-8');
        }

        $this->word = $stem . $replacement;

        return true;
    }

    /**
     * After an adjective ending:
     * iejsz   ając   ąc   sz
     *      delete
     * sząc
     *      replace with s
     *
     * @param string $stem
     *
     * @return array{0: string, 1: string} the remaining stem and its replacement
     */
    private function removeParticipleSuffix($stem)
    {
        foreach (array('iejsz', 'ając', 'sząc', 'ąc', 'sz') as $suffix) {
            if (str_ends_with($stem, $suffix)) {
                $position = mb_strlen($stem, 'UTF-8') - mb_strlen($suffix, 'UTF-8');
                if ($position >= self::MIN_STEM_LENGTH) {
                    return array(mb_substr($stem, 0, $position, 'UTF-8'), $suffix === 'sząc' ? 's' : '');
                }
            }
        }

        return array($stem, '');
    }

    /**
     * normalize_consonant
     * Remove the kreska of a final ć, ń, ś, ź (but don't mutate single character inputs):
     * ć -> c   ń -> n   ś -> s   ź -> z
     */
    private function normalizeConsonant()
    {
        if (($position = $this->search(array('ć', 'ń', 'ś', 'ź'), 1)) !== false) {
            $this->word = mb_substr($this->word, 0, $position, 'UTF-8')
                . strtr(mb_substr($this->word, $position, null, 'UTF-8'), array('ć' => 'c', 'ń' => 'n', 'ś' => 's', 'ź' => 'z'));
        }
    }
}
