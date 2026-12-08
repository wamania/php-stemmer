<?php

namespace Wamania\Snowball\Stemmer;

/**
 * Basque stemmer.
 *
 * Port of the Snowball basque stemming algorithm (Snowball 3.1.0,
 * https://snowballstem.org/).
 *
 * The Snowball algorithms are licensed under the BSD 3-Clause license, see NOTICE.
 */
class Basque extends Stem
{
    /**
     * All basque vowels
     */
    protected static $vowels = array('a', 'e', 'i', 'o', 'u');

    /**
     * Conditions on the position of a matched suffix
     */
    private const ALWAYS = 0;
    private const IN_RV = 1;
    private const IN_R1 = 2;
    private const IN_R2 = 3;

    /**
     * aditzak (verbal suffixes): groups of suffixes with the condition and the replacement
     * (null keeps the suffix) of each group
     * @var array<int, array{int, string|null, string[]}>
     */
    private static $aditzak = array(
        // ( RV delete )
        array(self::IN_RV, '', array(
            'le', 'la', 'tzaile', 'aldatu', 'atu', 'tzailea', 'taile', 'tailea', 'pera', 'gale', 'galea',
            'gura', 'kura', 'kor', 'korra', 'or', 'orra', 'tun', 'tuna', 'gaitz', 'gaitza',
            'kaitz', 'kaitza', 'ezin', 'ezina', 'tezin', 'tezina', 'errez', 'erreza',
            'karri', 'karria', 'tzaga', 'tzaka', 'tzake', 'tzeke', 'ez', 'eza', 'tzez',
            'keta', 'eta', 'etan', 'pen', 'pena', 'tze', 'atze', 'kuntza', 'kunde', 'kundea',
            'kune', 'kunea', 'kuna', 'kera', 'era', 'kizun', 'kizuna', 'dura', 'tura', 'men', 'mena',
            'go', 'ago', 'tio', 'taldi', 'taldia', 'aldi', 'aldia', 'gune', 'gunea', 'bide', 'bidea',
            'pide', 'pidea', 'gai', 'gaia', 'ki', 'kin', 'rekin', 'kina', 'kari', 'karia', 'ari', 'tari', 'etari',
            'gailu', 'gailua', 'kide', 'kidea', 'ide', 'idea', 'du', 'ka', 'kan', 'an', 'ean', 'tu', 'lari', 'tatu',
            'rean', 'tarazi', 'arazi', 'tzat', 'bera', 'dako',
        )),
        // ( R2 delete )
        array(self::IN_R2, '', array('garri', 'garria', 'tza')),
        // ( )
        array(self::ALWAYS, null, array('atseden', 'arabera', 'baditu')),
    );

    /**
     * izenak (nominal suffixes): groups of suffixes with the condition and the replacement
     * (null keeps the suffix) of each group
     * @var array<int, array{int, string|null, string[]}>
     */
    private static $izenak = array(
        // ( RV delete )
        array(self::IN_RV, '', array(
            'ari', 'aria', 'bizia', 'kari', 'karia', 'lari', 'laria', 'tari', 'taria', 'zain', 'zaina',
            'tzain', 'tzaina', 'zale', 'zalea', 'tzale', 'tzalea', 'aizun', 'orde', 'ordea',
            'burua', 'ohi', 'ohia', 'kintza', 'gintzo', 'gintzu', 'tzu', 'tzua',
            'tzo', 'tzoa', 'kuntza', 'talde', 'taldea', 'eria', 'keria', 'teria', 'di',
            'za', 'ada', 'tara', 'etara', 'tra', 'ta', 'tegi', 'tegia', 'keta', 'z', 'zko', 'zkoa',
            'ti', 'tia', 'tsu', 'tsua', 'zu', 'zua', 'bera', 'pera', 'zto', 'ztoa', 'asi', 'asia',
            'gile', 'gilea', 'estu', 'estua', 'larri', 'larria', 'nahi', 'nahia',
            'koi', 'koia', 'oi', 'oia', 'goi', 'min', 'mina', 'dun', 'duna', 'duru', 'durua',
            'duri', 'duria', 'os', 'osa', 'oso', 'osoa', 'ar', 'ara', 'tar', 'dar', 'dara',
            'tiar', 'tiara', 'liar', 'liara', 'gabe', 'gabea', 'kabe', 'kabea', 'ga', 'ge',
            'kada', 'tasun', 'tasuna', 'asun', 'asuna', 'go', 'mendu', 'mendua', 'mentu', 'mentua',
            'mendi', 'mendia', 'zio', 'zioa', 'zino', 'zinoa', 'zione', 'zionea', 'ezia',
            'degi', 'degia', 'egi', 'egia', 'toki', 'tokia', 'leku', 'lekua', 'gintza', 'alde',
            'aldea', 'kalde', 'kaldea', 'gune', 'gunea', 'une', 'unea', 'una', 'pe', 'pea',
            'gibel', 'gibela', 'ondo', 'ondoa', 'arte', 'artea', 'aurre', 'aurrea',
            'etxe', 'etxea', 'ola', 'ontzi', 'ontzia', 'gela', 'denda', 'taldi', 'taldia',
            'aldi', 'aldia', 'te', 'tea', 'zaro', 'zaroa', 'taro', 'taroa', 'oro', 'oroa',
            'aro', 'aroa', 'ero', 'eroa', 'eroz', 'eroza', 'ka', 'kan', 'kana', 'tako', 'etako', 'takoa',
            'kote', 'kotea', 'tzar', 'tzarra', 'handi', 'handia', 'kondo', 'kondoa', 'skila',
            'no', 'noa', 'ño', 'ñoa', 'ska', 'xka', 'zka', 'tila', 'to', 'toa', 'tto', 'ttoa',
            'txo', 'txoa', 'txu', 'txua', 'anda', 'anga', 'urren', 'urrena', 'gai', 'gaia',
            'gei', 'geia', 'eme', 'emea', 'kume', 'kumea', 'sa', 'ko', 'eko', 'koa', 'ena',
            'enea', 'ne', 'nea', 'kor', 'korra', 'ez', 'eza', 'eta', 'etan',
            'ki', 'kia', 'kin', 'kina', 'tu', 'tua', 'du', 'dua', 'ek',
            'tarik', 'tariko', 'tan', 'ordu', 'ordua', 'oste', 'ostea', 'tzara',
            'ra', 'antza', 'behar', 'ro', 'giro', 'ak', 'zp', 'ket',
            'kail', 'kaila', 'ail', 'kirri', 'kirria', 'ngo', 'ngoa', 'ñi', 'sko',
            'sta', 'koitz', 'koitza', 'na', 'garren', 'garrena', 'kera',
            'gerren', 'gerrena', 'garna', 'kide', 'tz', 'tuko',
        )),
        // ( R2 delete )
        array(self::IN_R2, '', array('ora', 'garri', 'garria', 'or', 'buru', 'ren', 'tza')),
        // (<- 'jok')
        array(self::ALWAYS, 'jok', array('joka')),
        // ( R1 delete )
        array(self::IN_R1, '', array('tzen', 'ten', 'en', 'tatu')),
        // (<- 'tra')
        array(self::ALWAYS, 'tra', array('trako')),
        // (<- 'minutu')
        array(self::ALWAYS, 'minutu', array('minutuko')),
        // ( )
        array(self::ALWAYS, null, array('zehar', 'geldi', 'igaro', 'aurka')),
    );

    /**
     * adjetiboak (adjectival suffixes): groups of suffixes with the condition and the replacement
     * (null keeps the suffix) of each group
     * @var array<int, array{int, string|null, string[]}>
     */
    private static $adjetiboak = array(
        // ( RV delete )
        array(self::IN_RV, '', array(
            'era', 'ero', 'go', 'tate', 'tade', 'date', 'dade', 'keria',
            'ki', 'to', 'ro', 'la', 'gi', 'larik', 'lanik', 'ik', 'ztik', 'rik',
        )),
        // (<- 'z')
        array(self::ALWAYS, 'z', array('zlea')),
    );

    /**
     * For each routine, its suffixes sorted longest first
     * @var array<string, string[]>
     */
    private $suffixes = array();

    /**
     * For each routine, the condition and replacement of each suffix
     * @var array<string, array<string, array{int, string|null}>>
     */
    private $actions = array();

    public function __construct()
    {
        parent::__construct();

        foreach (array('aditzak' => self::$aditzak, 'izenak' => self::$izenak, 'adjetiboak' => self::$adjetiboak) as $routine => $groups) {
            $suffixes = array();
            $actions = array();
            foreach ($groups as $group) {
                foreach ($group[2] as $suffix) {
                    $suffixes[] = $suffix;
                    $actions[$suffix] = array($group[0], $group[1]);
                }
            }
            usort($suffixes, function ($a, $b) {
                return mb_strlen($b, 'UTF-8') - mb_strlen($a, 'UTF-8');
            });
            $this->suffixes[$routine] = $suffixes;
            $this->actions[$routine] = $actions;
        }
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

        // mark_regions: RV, R1 and R2 are defined as in the Spanish stemmer
        $this->rv();
        $this->r1();
        $this->r2();

        // The routines work backwards from a cursor that only moves left: a matched suffix
        // (deleted, replaced or kept) is moved from $this->word to $tail and is never looked at again.
        $tail = '';

        // repeat aditzak
        while ($this->aditzak($tail)) {
        }

        // repeat izenak
        while ($this->izenak($tail)) {
        }

        // do adjetiboak
        $this->adjetiboak($tail);

        return $this->word.$tail;
    }

    /**
     * aditzak
     * Search for the longest among the following suffixes, and perform the action indicated.
     *
     * le   la   tzaile   aldatu   atu   tzailea   taile   tailea   pera   gale   galea   gura   kura
     * kor   korra   or   orra   tun   tuna   gaitz   gaitza   kaitz   kaitza   ezin   ezina   tezin
     * tezina   errez   erreza   karri   karria   tzaga   tzaka   tzake   tzeke   ez   eza   tzez
     * keta   eta   etan   pen   pena   tze   atze   kuntza   kunde   kundea   kune   kunea   kuna
     * kera   era   kizun   kizuna   dura   tura   men   mena   go   ago   tio   taldi   taldia   aldi
     * aldia   gune   gunea   bide   bidea   pide   pidea   gai   gaia   ki   kin   rekin   kina   kari
     * karia   ari   tari   etari   gailu   gailua   kide   kidea   ide   idea   du   ka   kan   an
     * ean   tu   lari   tatu   rean   tarazi   arazi   tzat   bera   dako
     *      delete if in RV
     * garri   garria   tza
     *      delete if in R2
     * atseden   arabera   baditu
     *      leave unchanged
     *
     * @param string $tail
     * @return bool
     */
    private function aditzak(&$tail)
    {
        return $this->removeSuffix('aditzak', $tail);
    }

    /**
     * izenak
     * Search for the longest among the following suffixes, and perform the action indicated.
     *
     * ari   aria   bizia   kari   karia   lari   laria   tari   taria   zain   zaina   tzain   tzaina
     * zale   zalea   tzale   tzalea   aizun   orde   ordea   burua   ohi   ohia   kintza   gintzo
     * gintzu   tzu   tzua   tzo   tzoa   kuntza   talde   taldea   eria   keria   teria   di   za
     * ada   tara   etara   tra   ta   tegi   tegia   keta   z   zko   zkoa   ti   tia   tsu   tsua   zu
     * zua   bera   pera   zto   ztoa   asi   asia   gile   gilea   estu   estua   larri   larria   nahi
     * nahia   koi   koia   oi   oia   goi   min   mina   dun   duna   duru   durua   duri   duria   os
     * osa   oso   osoa   ar   ara   tar   dar   dara   tiar   tiara   liar   liara   gabe   gabea   kabe
     * kabea   ga   ge   kada   tasun   tasuna   asun   asuna   go   mendu   mendua   mentu   mentua
     * mendi   mendia   zio   zioa   zino   zinoa   zione   zionea   ezia   degi   degia   egi   egia
     * toki   tokia   leku   lekua   gintza   alde   aldea   kalde   kaldea   gune   gunea   une   unea
     * una   pe   pea   gibel   gibela   ondo   ondoa   arte   artea   aurre   aurrea   etxe   etxea
     * ola   ontzi   ontzia   gela   denda   taldi   taldia   aldi   aldia   te   tea   zaro   zaroa
     * taro   taroa   oro   oroa   aro   aroa   ero   eroa   eroz   eroza   ka   kan   kana   tako
     * etako   takoa   kote   kotea   tzar   tzarra   handi   handia   kondo   kondoa   skila   no   noa
     * ño   ñoa   ska   xka   zka   tila   to   toa   tto   ttoa   txo   txoa   txu   txua   anda   anga
     * urren   urrena   gai   gaia   gei   geia   eme   emea   kume   kumea   sa   ko   eko   koa   ena
     * enea   ne   nea   kor   korra   ez   eza   eta   etan   ki   kia   kin   kina   tu   tua   du   dua
     * ek   tarik   tariko   tan   ordu   ordua   oste   ostea   tzara   ra   antza   behar   ro   giro
     * ak   zp   ket   kail   kaila   ail   kirri   kirria   ngo   ngoa   ñi   sko   sta   koitz   koitza
     * na   garren   garrena   kera   gerren   gerrena   garna   kide   tz   tuko
     *      delete if in RV
     * ora   garri   garria   or   buru   ren   tza
     *      delete if in R2
     * joka
     *      replace with jok
     * tzen   ten   en   tatu
     *      delete if in R1
     * trako
     *      replace with tra
     * minutuko
     *      replace with minutu
     * zehar   geldi   igaro   aurka
     *      leave unchanged
     *
     * @param string $tail
     * @return bool
     */
    private function izenak(&$tail)
    {
        return $this->removeSuffix('izenak', $tail);
    }

    /**
     * adjetiboak
     * Search for the longest among the following suffixes, and perform the action indicated.
     *
     * era   ero   go   tate   tade   date   dade   keria   ki   to   ro   la   gi   larik   lanik   ik
     * ztik   rik
     *      delete if in RV
     * zlea
     *      replace with z
     *
     * @param string $tail
     * @return bool
     */
    private function adjetiboak(&$tail)
    {
        return $this->removeSuffix('adjetiboak', $tail);
    }

    /**
     * Searches the longest suffix of the routine and, if its condition holds, moves it from the
     * word to the beginning of $tail, deleted, replaced or unchanged.
     * Fails (without changing anything) if no suffix is found or the condition does not hold.
     *
     * @param string $routine
     * @param string $tail
     * @return bool
     */
    private function removeSuffix($routine, &$tail)
    {
        if (($position = $this->search($this->suffixes[$routine])) === false) {
            return false;
        }

        $suffix = mb_substr($this->word, $position, null, 'UTF-8');
        list($condition, $replacement) = $this->actions[$routine][$suffix];

        if ($condition === self::IN_RV && !$this->inRv($position)) {
            return false;
        }
        if ($condition === self::IN_R1 && !$this->inR1($position)) {
            return false;
        }
        if ($condition === self::IN_R2 && !$this->inR2($position)) {
            return false;
        }

        $tail = ($replacement === null ? $suffix : $replacement).$tail;
        $this->word = mb_substr($this->word, 0, $position, 'UTF-8');

        return true;
    }
}
