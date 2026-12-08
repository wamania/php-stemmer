<?php

namespace Wamania\Snowball\Stemmer;

/**
 * Yiddish stemmer.
 *
 * Port of the Snowball yiddish stemming algorithm (Snowball 3.1.0,
 * https://snowballstem.org/), by Assaf Urieli.
 *
 * The Snowball algorithms are licensed under the BSD 3-Clause license, see NOTICE.
 */
class Yiddish extends Stem
{
    /**
     * The letters of the Yiddish (YIVO) alphabet
     */
    private const ALEF = "\u{05D0}";
    private const BEYS = "\u{05D1}";
    private const GIML = "\u{05D2}";
    private const DALET = "\u{05D3}";
    private const HEY = "\u{05D4}";
    private const VOV = "\u{05D5}";
    private const ZAYEN = "\u{05D6}";
    private const KHES = "\u{05D7}";
    private const TES = "\u{05D8}";
    private const YUD = "\u{05D9}";
    private const LANGER_KHOF = "\u{05DA}";
    private const KHOF = "\u{05DB}";
    private const LAMED = "\u{05DC}";
    private const SHLOS_MEM = "\u{05DD}";
    private const MEM = "\u{05DE}";
    private const LANGER_NUN = "\u{05DF}";
    private const NUN = "\u{05E0}";
    private const SAMEKH = "\u{05E1}";
    private const AYEN = "\u{05E2}";
    private const LANGER_FEY = "\u{05E3}";
    private const FEY = "\u{05E4}";
    private const LANGER_TSADEK = "\u{05E5}";
    private const TSADEK = "\u{05E6}";
    private const KUF = "\u{05E7}";
    private const REYSH = "\u{05E8}";
    private const SHIN = "\u{05E9}";
    private const SOF = "\u{05EA}";
    private const TSVEY_VOVN = "\u{05F0}";
    private const VOV_YUD = "\u{05F1}";
    private const TSVEY_YUDN = "\u{05F2}";

    /**
     * Niked (points) that block the forming of a ligature
     */
    private const KHIRIK = "\u{05B4}";
    private const MELUPM = "\u{05BC}";

    /**
     * Markers for the prefixes ge- and tsu-, removed at the end of the stemming.
     * Being uppercase ASCII, they cannot occur in the lowercased word.
     */
    private const GE = 'GE';
    private const TSU = 'TSU';

    /**
     * Actions of the suffixes of the standard_suffix routine
     */
    private const R1_DELETE = 0;
    private const KEEP = 1;
    private const R1_REPLACE = 2;
    private const REPLACE = 3;
    private const R1_DELETE_PARTICIPLE = 4;
    private const TES_ENDING = 5;
    private const IST = 6;

    /**
     * Yiddish vowels
     */
    protected static $vowels = array(self::ALEF, self::VOV, self::YUD, self::AYEN, self::VOV_YUD, self::TSVEY_YUDN);

    /**
     * define consonant alefBeys - vowel
     * @var array<string, bool>
     */
    private static $consonants = array(
        self::BEYS => true, self::GIML => true, self::DALET => true, self::HEY => true, self::ZAYEN => true,
        self::KHES => true, self::TES => true, self::LANGER_KHOF => true, self::KHOF => true, self::LAMED => true,
        self::SHLOS_MEM => true, self::MEM => true, self::LANGER_NUN => true, self::NUN => true, self::SAMEKH => true,
        self::LANGER_FEY => true, self::FEY => true, self::LANGER_TSADEK => true, self::TSADEK => true, self::KUF => true,
        self::REYSH => true, self::SHIN => true, self::SOF => true, self::TSVEY_VOVN => true,
    );

    /**
     * Pairs of letters replaced by a ligature, unless followed by the given niked
     * @var array<string, array{string, string}>
     */
    private static $ligatures = array(
        self::VOV.self::VOV => array(self::TSVEY_VOVN, self::MELUPM),
        self::VOV.self::YUD => array(self::VOV_YUD, self::KHIRIK),
        self::YUD.self::YUD => array(self::TSVEY_YUDN, self::KHIRIK),
    );

    /**
     * Final forms replaced by the normal letter
     * @var array<string, string>
     */
    private static $finalForms = array(
        self::LANGER_KHOF => self::KHOF,
        self::SHLOS_MEM => self::MEM,
        self::LANGER_NUN => self::NUN,
        self::LANGER_FEY => self::FEY,
        self::LANGER_TSADEK => self::TSADEK,
    );

    /**
     * Niked: shvo, khirik, tseyre, segl, reduced segl, pasekh, reduced pasekh, komets,
     * reduced komets, sin dot, shin dot, khoylm, melupm, kubuts, rafe
     * @var string[]
     */
    private static $niked = array(
        "\u{05B0}", "\u{05B4}", "\u{05B5}", "\u{05B6}", "\u{05B1}", "\u{05B7}", "\u{05B2}", "\u{05B8}",
        "\u{05B3}", "\u{05C2}", "\u{05C1}", "\u{05B9}", "\u{05BC}", "\u{05BB}", "\u{05BF}",
    );

    /**
     * Verbal prefixes
     * @var string[]
     */
    private static $verbalPrefixes = array(
        // Free stressed: Adurkh-, Durkh-, Ahin-, Aher-, Avek-, Mit-, Antkegn-, Akegn-, Anider-, Arop-, Aroys-, Aroyf-, Arum-,
        // Arayn-, Arunter-, Ariber-, Nokh-, Farbay-, Aheym-, Afir-, Faroys-, Funander-, Tsuzamen-, Tsunoyf-, Tsurik-
        self::ALEF.self::DALET.self::VOV.self::REYSH.self::KHOF, self::DALET.self::VOV.self::REYSH.self::KHOF,
        self::ALEF.self::HEY.self::YUD.self::NUN, self::ALEF.self::HEY.self::AYEN.self::REYSH,
        self::ALEF.self::TSVEY_VOVN.self::AYEN.self::KUF, self::MEM.self::YUD.self::TES,
        self::ALEF.self::NUN.self::TES.self::KUF.self::AYEN.self::GIML.self::NUN, self::ALEF.self::KUF.self::AYEN.self::GIML.self::NUN,
        self::ALEF.self::NUN.self::YUD.self::DALET.self::AYEN.self::REYSH, self::ALEF.self::REYSH.self::ALEF.self::FEY,
        self::ALEF.self::REYSH.self::VOV_YUD.self::SAMEKH, self::ALEF.self::REYSH.self::VOV_YUD.self::FEY,
        self::ALEF.self::REYSH.self::VOV.self::MEM, self::ALEF.self::REYSH.self::TSVEY_YUDN.self::NUN,
        self::ALEF.self::REYSH.self::VOV.self::NUN.self::TES.self::AYEN.self::REYSH, self::ALEF.self::REYSH.self::YUD.self::BEYS.self::AYEN.self::REYSH,
        self::NUN.self::ALEF.self::KHOF, self::FEY.self::ALEF.self::REYSH.self::BEYS.self::TSVEY_YUDN,
        self::ALEF.self::HEY.self::TSVEY_YUDN.self::MEM, self::ALEF.self::FEY.self::YUD.self::REYSH,
        self::FEY.self::ALEF.self::REYSH.self::VOV_YUD.self::SAMEKH, self::FEY.self::VOV.self::NUN.self::ALEF.self::NUN.self::DALET.self::AYEN.self::REYSH,
        self::TSADEK.self::VOV.self::ZAYEN.self::ALEF.self::MEM.self::AYEN.self::NUN, self::TSADEK.self::VOV.self::NUN.self::VOV_YUD.self::FEY,
        self::TSADEK.self::VOV.self::REYSH.self::YUD.self::KUF,
        // Stressed: Oys-, Oyf-, Um-, Unter-, Iber-, Ayn-, On-, Op-, Bay-, For-, Tsu-
        self::ALEF.self::VOV_YUD.self::SAMEKH, self::ALEF.self::VOV_YUD.self::FEY, self::ALEF.self::VOV.self::MEM,
        self::ALEF.self::VOV.self::NUN.self::TES.self::AYEN.self::REYSH, self::ALEF.self::YUD.self::BEYS.self::AYEN.self::REYSH,
        self::ALEF.self::TSVEY_YUDN.self::NUN, self::ALEF.self::NUN, self::ALEF.self::FEY, self::BEYS.self::TSVEY_YUDN,
        self::FEY.self::ALEF.self::REYSH, self::TSADEK.self::VOV,
        // Unstressed: Ant-, Ba-, Der-, Tse-
        self::ALEF.self::NUN.self::TES, self::BEYS.self::ALEF, self::DALET.self::AYEN.self::REYSH, self::TSADEK.self::AYEN,
    );

    /**
     * Verbs in which tsu- after a verbal prefix is not a prefix ("oys-tsugn")
     * @var string[]
     */
    private static $tsuVerbs = array(
        self::TSADEK.self::VOV.self::GIML.self::NUN,
        self::TSADEK.self::VOV.self::KUF.self::TES,
        self::TSADEK.self::VOV.self::KUF.self::NUN,
    );

    /**
     * Three-consonant combinations that exist in non-Hebraic Yiddish
     * @var string[]
     */
    private static $consonantClusters = array(
        self::SHIN.self::FEY.self::REYSH, self::SHIN.self::TES.self::REYSH,
        self::SHIN.self::TES.self::SHIN, self::DALET.self::ZAYEN.self::SHIN,
    );

    /**
     * Suffixes of the standard_suffix routine: groups of suffixes with their action and replacement
     * @var array<int, array{int, string, string[]}>
     */
    private static $standardSuffixGroups = array(
        // Plural/adjective endings: -er, -ers, -e, -n, -s, -en, -ns, -eners, -ens, -es
        array(self::R1_DELETE, '', array(
            self::AYEN.self::REYSH.self::SAMEKH, self::AYEN.self::NUN, self::NUN.self::SAMEKH,
            self::AYEN.self::NUN.self::AYEN.self::REYSH.self::SAMEKH, self::AYEN.self::SAMEKH, self::AYEN, self::NUN,
            self::SAMEKH, self::AYEN.self::MEM, self::AYEN.self::REYSH,
        )),
        // Exception: don't delete noun endings -ie, like "agitatsie"
        array(self::KEEP, '', array(self::YUD.self::AYEN)),
        // -ies => ie
        array(self::R1_REPLACE, self::YUD.self::AYEN, array(self::YUD.self::AYEN.self::SAMEKH)),
        // Plural/adjective endings: -enem, -ener, -ene, -ens
        array(self::R1_DELETE_PARTICIPLE, '', array(
            self::AYEN.self::NUN.self::AYEN, self::AYEN.self::NUN.self::AYEN.self::MEM,
            self::AYEN.self::NUN.self::AYEN.self::REYSH, self::AYEN.self::NUN.self::SAMEKH,
        )),
        // Verb/past participle ending: -t
        array(self::R1_DELETE, '', array(self::TES)),
        // Noun/adjectives ending in -tn, -te, -ter, -ts and past participles: -tns, -tene, -tenem, -tener
        array(self::TES_ENDING, self::TES, array(
            self::TES.self::NUN, self::TES.self::AYEN, self::TES.self::AYEN.self::REYSH, self::TES.self::SAMEKH,
            self::TES.self::NUN.self::SAMEKH, self::TES.self::AYEN.self::NUN.self::AYEN,
            self::TES.self::AYEN.self::NUN.self::AYEN.self::MEM, self::TES.self::AYEN.self::NUN.self::AYEN.self::REYSH,
        )),
        // Past participles: -et, -etn, -ets, -ete, -eter
        array(self::R1_DELETE, '', array(
            self::AYEN.self::TES, self::AYEN.self::TES.self::NUN, self::AYEN.self::TES.self::SAMEKH,
            self::AYEN.self::TES.self::AYEN, self::AYEN.self::TES.self::AYEN.self::REYSH,
        )),
        // -geyn shorted to -gey
        array(self::REPLACE, self::GIML.self::TSVEY_YUDN, array(self::GIML.self::TSVEY_YUDN.self::NUN)),
        // Noun endings: -ung, -hayt, -kayt, -ikayt, -shaft
        array(self::R1_DELETE, '', array(
            self::VOV.self::NUN.self::GIML, self::HEY.self::TSVEY_YUDN.self::TES, self::KUF.self::TSVEY_YUDN.self::TES,
            self::YUD.self::KUF.self::TSVEY_YUDN.self::TES, self::SHIN.self::ALEF.self::FEY.self::TES,
        )),
        // Noun endings: -izm, izmen
        array(self::R1_DELETE, '', array(self::YUD.self::ZAYEN.self::MEM, self::YUD.self::ZAYEN.self::MEM.self::AYEN.self::NUN)),
        // Plural ending: -im
        array(self::R1_DELETE, '', array(self::YUD.self::MEM)),
        // Plural ending: -os (Hebraic), replace with -h
        array(self::R1_REPLACE, self::HEY, array(self::VOV.self::SOF)),
        // Diminutive endings: -elekh, -ele, -lekh, -eles, -elen
        array(self::R1_DELETE, '', array(
            self::AYEN.self::LAMED.self::AYEN.self::KHOF, self::AYEN.self::LAMED.self::AYEN, self::LAMED.self::AYEN.self::KHOF,
            self::AYEN.self::LAMED.self::AYEN.self::SAMEKH, self::AYEN.self::LAMED.self::AYEN.self::NUN,
        )),
        // Noun ending: -ist
        array(self::IST, self::YUD.self::SAMEKH, array(self::YUD.self::SAMEKH.self::TES)),
        // Noun ending: -istn
        array(self::R1_DELETE, '', array(self::YUD.self::SAMEKH.self::TES.self::NUN)),
        // Verb ending: -stu
        array(self::R1_DELETE, '', array(self::SAMEKH.self::TES.self::VOV)),
        // Superlative ending: -ster, -ste, -stn
        array(self::R1_DELETE, '', array(
            self::SAMEKH.self::TES.self::AYEN.self::REYSH, self::SAMEKH.self::TES.self::AYEN, self::SAMEKH.self::TES.self::NUN,
        )),
        // Ambiguous verb ending: -st
        array(self::R1_DELETE, '', array(self::SAMEKH.self::TES)),
    );

    /**
     * Irregular past participles of the standard_suffix routine (replaced in any region)
     * @var array<string, string>
     */
    private static $irregularParticiples = array(
        // -(ge)gangen (shortened to -gangen after prefixes) => -gey
        self::GIML.self::ALEF.self::NUN.self::GIML.self::AYEN.self::NUN => self::GIML.self::TSVEY_YUDN,
        // -(ge)numen (shortened to -numen after prefixes) => -nem
        self::NUN.self::VOV.self::MEM.self::AYEN.self::NUN => self::NUN.self::AYEN.self::MEM,
        // -(ge)shribn (shortened to -shribn after prefixes) => -shrayb
        self::SHIN.self::REYSH.self::YUD.self::BEYS.self::NUN => self::SHIN.self::REYSH.self::TSVEY_YUDN.self::BEYS,
        // -gemiten => -mayd
        self::GE.self::MEM.self::YUD.self::TES.self::NUN => self::MEM.self::TSVEY_YUDN.self::DALET,
        // -gebiten => -bayt
        self::GE.self::BEYS.self::YUD.self::TES.self::NUN => self::BEYS.self::TSVEY_YUDN.self::TES,
        // -gebisen => -bays
        self::GE.self::BEYS.self::YUD.self::SAMEKH.self::NUN => self::BEYS.self::TSVEY_YUDN.self::SAMEKH,
        // -gevizen => -vayz
        self::TSVEY_VOVN.self::YUD.self::ZAYEN.self::NUN => self::TSVEY_VOVN.self::TSVEY_YUDN.self::ZAYEN,
        // -getriben => -trayb
        self::TES.self::REYSH.self::YUD.self::BEYS.self::NUN => self::TES.self::REYSH.self::TSVEY_YUDN.self::BEYS,
        // -geliten => -layt
        self::GE.self::LAMED.self::YUD.self::TES.self::NUN => self::LAMED.self::TSVEY_YUDN.self::TES,
        // -gekliben => -klayb
        self::KUF.self::LAMED.self::YUD.self::BEYS.self::NUN => self::KUF.self::LAMED.self::TSVEY_YUDN.self::BEYS,
        // -geriben => -rayb
        self::REYSH.self::YUD.self::BEYS.self::NUN => self::REYSH.self::TSVEY_YUDN.self::BEYS,
        // -gerisen => -rays
        self::GE.self::REYSH.self::YUD.self::SAMEKH.self::NUN => self::REYSH.self::TSVEY_YUDN.self::SAMEKH,
        // -geshvigen => -shvayg
        self::SHIN.self::TSVEY_VOVN.self::YUD.self::GIML.self::NUN => self::SHIN.self::TSVEY_VOVN.self::TSVEY_YUDN.self::GIML,
        // -geshmisen => -shmays
        self::SHIN.self::MEM.self::YUD.self::SAMEKH.self::NUN => self::SHIN.self::MEM.self::TSVEY_YUDN.self::SAMEKH,
        // -geshniten => -shnayd
        self::SHIN.self::NUN.self::YUD.self::TES.self::NUN => self::SHIN.self::NUN.self::TSVEY_YUDN.self::DALET,
        // -gebunden => -bind
        self::BEYS.self::VOV.self::NUN.self::DALET.self::NUN => self::BEYS.self::YUD.self::NUN.self::DALET,
        // -gevuntshn => -vintsh
        self::TSVEY_VOVN.self::VOV.self::TES.self::SHIN.self::NUN => self::TSVEY_VOVN.self::YUD.self::TES.self::SHIN,
        // -gezungen => -zing
        self::ZAYEN.self::VOV.self::NUN.self::GIML.self::NUN => self::ZAYEN.self::YUD.self::NUN.self::GIML,
        // -getrunken => -trink
        self::TES.self::REYSH.self::VOV.self::NUN.self::KUF.self::NUN => self::TES.self::REYSH.self::YUD.self::NUN.self::KUF,
        // -getsvungen => -tsving
        self::TSADEK.self::TSVEY_VOVN.self::VOV.self::NUN.self::GIML.self::NUN => self::TSADEK.self::TSVEY_VOVN.self::YUD.self::NUN.self::GIML,
        // -geshlungen => -shling
        self::SHIN.self::LAMED.self::VOV.self::NUN.self::GIML.self::NUN => self::SHIN.self::LAMED.self::YUD.self::NUN.self::GIML,
        // -geboygen => -beyg
        self::BEYS.self::VOV_YUD.self::GIML.self::NUN => self::BEYS.self::TSVEY_YUDN.self::GIML,
        // -gehoyben => -heyb
        self::HEY.self::VOV_YUD.self::BEYS.self::NUN => self::HEY.self::TSVEY_YUDN.self::BEYS,
        // -farloyren => -farlir
        self::FEY.self::ALEF.self::REYSH.self::LAMED.self::VOV_YUD.self::REYSH.self::NUN => self::FEY.self::ALEF.self::REYSH.self::LAMED.self::YUD.self::REYSH,
        // -shtanen => -shtey
        self::SHIN.self::TES.self::ALEF.self::NUN.self::AYEN.self::NUN => self::SHIN.self::TES.self::TSVEY_YUDN,
        // -geshvoyrn => -shver
        self::SHIN.self::TSVEY_VOVN.self::VOV_YUD.self::REYSH.self::NUN => self::SHIN.self::TSVEY_VOVN.self::AYEN.self::REYSH,
        // -(ge)brakht (shortened to -brakht after prefixes) => -breng
        self::BEYS.self::REYSH.self::ALEF.self::KHOF.self::TES => self::BEYS.self::REYSH.self::AYEN.self::NUN.self::GIML,
    );

    /**
     * Irregular past participles once -ene, -enem, -ener or -ens has been removed
     * @var array<string, string>
     */
    private static $participleStems = array(
        // -gegangen => -gey
        self::GIML.self::ALEF.self::NUN.self::GIML => self::GIML.self::TSVEY_YUDN,
        // -genumen => -nem
        self::NUN.self::VOV.self::MEM => self::NUN.self::AYEN.self::MEM,
        // -gemiten => -mayd
        self::MEM.self::YUD.self::TES => self::MEM.self::TSVEY_YUDN.self::DALET,
        // -gebiten => -bayt
        self::BEYS.self::YUD.self::TES => self::BEYS.self::TSVEY_YUDN.self::TES,
        // -gebisen => -bays
        self::BEYS.self::YUD.self::SAMEKH => self::BEYS.self::TSVEY_YUDN.self::SAMEKH,
        // -gevizen => -vayz
        self::TSVEY_VOVN.self::YUD.self::ZAYEN => self::TSVEY_VOVN.self::TSVEY_YUDN.self::ZAYEN,
        // -getriben => -trayb
        self::TES.self::REYSH.self::YUD.self::BEYS => self::TES.self::REYSH.self::TSVEY_YUDN.self::BEYS,
        // -geliten => -layt
        self::LAMED.self::YUD.self::TES => self::LAMED.self::TSVEY_YUDN.self::TES,
        // -gekliben => -klayb
        self::KUF.self::LAMED.self::YUD.self::BEYS => self::KUF.self::LAMED.self::TSVEY_YUDN.self::BEYS,
        // -geriben => -rayb
        self::REYSH.self::YUD.self::BEYS => self::REYSH.self::TSVEY_YUDN.self::BEYS,
        // -gerisen => -rays
        self::REYSH.self::YUD.self::SAMEKH => self::REYSH.self::TSVEY_YUDN.self::SAMEKH,
        // -geshvigen => -shvayg
        self::SHIN.self::TSVEY_VOVN.self::YUD.self::GIML => self::SHIN.self::TSVEY_VOVN.self::TSVEY_YUDN.self::GIML,
        // -geshmisen => -shmays
        self::SHIN.self::MEM.self::YUD.self::SAMEKH => self::SHIN.self::MEM.self::TSVEY_YUDN.self::SAMEKH,
        // -geshniten => -shnayd
        self::SHIN.self::NUN.self::YUD.self::TES => self::SHIN.self::NUN.self::TSVEY_YUDN.self::DALET,
        // -geshriben => -shrayb
        self::SHIN.self::REYSH.self::YUD.self::BEYS => self::SHIN.self::REYSH.self::TSVEY_YUDN.self::BEYS,
        // -gebunden => -bind
        self::BEYS.self::VOV.self::NUN.self::DALET => self::BEYS.self::YUD.self::NUN.self::DALET,
        // -gevuntshn => -vintsh
        self::TSVEY_VOVN.self::VOV.self::TES.self::SHIN => self::TSVEY_VOVN.self::YUD.self::TES.self::SHIN,
        // -gezungen => -zing
        self::ZAYEN.self::VOV.self::NUN.self::GIML => self::ZAYEN.self::YUD.self::NUN.self::GIML,
        // -getrunken => -trink
        self::TES.self::REYSH.self::VOV.self::NUN.self::KUF => self::TES.self::REYSH.self::YUD.self::NUN.self::KUF,
        // -getsvungen => -tsving
        self::TSADEK.self::TSVEY_VOVN.self::VOV.self::NUN.self::GIML => self::TSADEK.self::TSVEY_VOVN.self::YUD.self::NUN.self::GIML,
        // -geshlungen => -shling
        self::SHIN.self::LAMED.self::VOV.self::NUN.self::GIML => self::SHIN.self::LAMED.self::YUD.self::NUN.self::GIML,
        // -geboygen => -beyg
        self::BEYS.self::VOV_YUD.self::GIML => self::BEYS.self::TSVEY_YUDN.self::GIML,
        // -gehoyben => -heyb
        self::HEY.self::VOV_YUD.self::BEYS => self::HEY.self::TSVEY_YUDN.self::BEYS,
        // -farloyren => -farlir
        self::FEY.self::ALEF.self::REYSH.self::LAMED.self::VOV_YUD.self::REYSH => self::FEY.self::ALEF.self::REYSH.self::LAMED.self::YUD.self::REYSH,
        // -shtanen => -shtey
        self::SHIN.self::TES.self::ALEF.self::NUN => self::SHIN.self::TES.self::TSVEY_YUDN,
        // -geshvoyrn => -shver
        self::SHIN.self::TSVEY_VOVN.self::VOV_YUD.self::REYSH => self::SHIN.self::TSVEY_VOVN.self::AYEN.self::REYSH,
    );

    /**
     * Noun endings: -ung, -hayt, -kayt, -ikayt, -shaft (longest first)
     * @var string[]
     */
    private static $nounEndings = array(
        self::YUD.self::KUF.self::TSVEY_YUDN.self::TES, self::SHIN.self::ALEF.self::FEY.self::TES,
        self::VOV.self::NUN.self::GIML, self::HEY.self::TSVEY_YUDN.self::TES, self::KUF.self::TSVEY_YUDN.self::TES,
    );

    /**
     * Adjective endings: -ig, -ik, -ish, -nik, -dik, present participle endings: -ndik, -endik,
     * and the exceptions -blik, -glik (longest first)
     * @var string[]
     */
    private static $adjectiveEndings = array(
        self::AYEN.self::NUN.self::DALET.self::YUD.self::KUF,
        self::NUN.self::DALET.self::YUD.self::KUF, self::BEYS.self::LAMED.self::YUD.self::KUF, self::GIML.self::LAMED.self::YUD.self::KUF,
        self::NUN.self::YUD.self::KUF, self::DALET.self::YUD.self::KUF,
        self::YUD.self::GIML, self::YUD.self::KUF, self::YUD.self::SHIN,
    );

    /**
     * Suffixes of the standard_suffix routine, longest first
     * @var string[]
     */
    private $standardSuffixes = array();

    /**
     * Action and replacement of each suffix of the standard_suffix routine
     * @var array<string, array{int, string}>
     */
    private $standardActions = array();

    /**
     * Verbal prefixes, longest first
     * @var string[]
     */
    private $sortedVerbalPrefixes = array();

    /**
     * Irregular participle stems, longest first
     * @var string[]
     */
    private $sortedParticipleStems = array();

    public function __construct()
    {
        parent::__construct();

        foreach (self::$standardSuffixGroups as $group) {
            foreach ($group[2] as $suffix) {
                $this->standardActions[$suffix] = array($group[0], $group[1]);
            }
        }
        foreach (self::$irregularParticiples as $suffix => $replacement) {
            $this->standardActions[$suffix] = array(self::REPLACE, $replacement);
        }

        $this->standardSuffixes = $this->longestFirst(array_keys($this->standardActions));
        $this->sortedVerbalPrefixes = $this->longestFirst(self::$verbalPrefixes);
        $this->sortedParticipleStems = $this->longestFirst(array_keys(self::$participleStems));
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

        $this->prelude();
        $p1 = $this->markRegions();
        $this->standardSuffix($p1);

        return $this->word;
    }

    /**
     * prelude
     * Replace vov vov by tsvey vovn (unless followed by melupm), vov yud by vov yud ligature and
     * yud yud by tsvey yudn (unless followed by khirik), the final forms by the normal letters,
     * then delete all niked.
     */
    private function prelude()
    {
        $letters = $this->letters($this->word);
        $count = count($letters);
        $word = '';

        for ($i = 0; $i < $count; $i++) {
            $letter = $letters[$i];
            $pair = $letter.($i + 1 < $count ? $letters[$i + 1] : '');

            if (isset(self::$ligatures[$pair])) {
                list($ligature, $niked) = self::$ligatures[$pair];
                if ($i + 2 >= $count || $letters[$i + 2] !== $niked) {
                    $word .= $ligature;
                    $i++;
                    continue;
                }
            }

            $word .= isset(self::$finalForms[$letter]) ? self::$finalForms[$letter] : $letter;
        }

        $this->word = str_replace(self::$niked, '', $word);
    }

    /**
     * mark_regions
     * Replaces the past participle prefix ge- (and ge- or tsu- after a verbal prefix) by a marker,
     * then returns p1: three letters after the prefixes at least, either after three consonants or
     * at the first non-vowel following a vowel.
     *
     * Like in the Snowball reference, positions are byte offsets: each letter of the Hebrew
     * alphabet takes two bytes, each letter of a marker one byte.
     *
     * @return int
     */
    private function markRegions()
    {
        // $p1 = limit
        $p1 = strlen($this->word);
        $cursor = 0;

        // Replace past participle ge- at start of word
        // Unless word starts with gelt- or gebn- or the whole word is ge
        // try ( ['{Giml}{Ayen}'] not ('{Lamed}{Tes}' or '{Beys}{Nun}' or atlimit) <- 'GE' )
        if (str_starts_with($this->word, self::GIML.self::AYEN)) {
            $rest = (string) substr($this->word, strlen(self::GIML.self::AYEN));
            if ($rest !== '' && !str_starts_with($rest, self::LAMED.self::TES) && !str_starts_with($rest, self::BEYS.self::NUN)) {
                $this->word = self::GE.$rest;
                $cursor = strlen(self::GE);
            }
        }

        // try ( skip verbal prefix )
        $prefix = $this->findPrefix($this->sortedVerbalPrefixes, (string) substr($this->word, $cursor));
        if ($prefix !== null) {
            $position = $cursor + strlen($prefix);
            $start = (string) substr($this->word, 0, $position);
            $after = (string) substr($this->word, $position);

            if (in_array($after, self::$tsuVerbs, true)) {
                // Don't mark the TSU- prefix inside verbs like "oys-tsugn"
                $cursor = $position;
            } elseif (str_starts_with($after, self::GIML.self::AYEN.self::BEYS.self::NUN)) {
                // Don't mark the GE- prefix inside verbs like "avek-gebn"
                $cursor = $position;
            } elseif (str_starts_with($after, self::GIML.self::AYEN)) {
                // ( ['{Giml}{Ayen}'] <- 'GE')
                $this->word = $start.self::GE.substr($after, strlen(self::GIML.self::AYEN));
                $cursor = $position + strlen(self::GE);
            } elseif (str_starts_with($after, self::TSADEK.self::VOV)) {
                // (['{Tsadek}{Vov}'] <- 'TSU')
                $this->word = $start.self::TSU.substr($after, strlen(self::TSADEK.self::VOV));
                $cursor = $position + strlen(self::TSU);
            }
        }

        // test(hop 3 setmark x)
        $rest = (string) substr($this->word, $cursor);
        if (mb_strlen($rest, 'UTF-8') < 3) {
            return $p1;
        }
        $x = $cursor + strlen(mb_substr($rest, 0, 3, 'UTF-8'));

        // We want to allow three-consonant Hebrew roots.
        // To this end, we skip three-consonant combinations that exist in non-Hebraic Yiddish.
        $cluster = $this->findPrefix(self::$consonantClusters, $rest);
        if ($cluster !== null) {
            $cursor += strlen($cluster);
        }

        $letters = $this->letters((string) substr($this->word, $cursor));
        $count = count($letters);

        // not (consonant consonant consonant setmark p1)
        if ($count >= 3 && isset(self::$consonants[$letters[0]]) && isset(self::$consonants[$letters[1]])
            && isset(self::$consonants[$letters[2]])) {
            return $cursor + strlen($letters[0].$letters[1].$letters[2]);
        }

        // gopast vowel  goto non-vowel  setmark p1
        $i = 0;
        while ($i < $count && !isset($this->vowelSet[$letters[$i]])) {
            $i++;
        }
        if ($i === $count) {
            return $p1;
        }
        $i++;
        while ($i < $count && isset($this->vowelSet[$letters[$i]])) {
            $i++;
        }
        if ($i === $count) {
            return $p1;
        }
        $p1 = $cursor + strlen(implode('', array_slice($letters, 0, $i)));

        // try($p1 < x  $p1 = x)  // at least 3 past the prefix
        return max($p1, $x);
    }

    /**
     * standard_suffix
     *
     * @param int $p1
     */
    private function standardSuffix($p1)
    {
        // do ( [substring] among ( ... ) )
        $suffix = $this->findSuffix($this->standardSuffixes);
        if ($suffix !== null) {
            $position = strlen($this->word) - strlen($suffix);
            $base = (string) substr($this->word, 0, $position);
            list($action, $replacement) = $this->standardActions[$suffix];

            switch ($action) {
                case self::R1_DELETE:
                    // ( R1 delete )
                    if ($p1 <= $position) {
                        $this->word = $base;
                    }
                    break;

                case self::R1_REPLACE:
                    // -ies => ie, -os => h: ( R1 <- ... )
                    if ($p1 <= $position) {
                        $this->word = $base.$replacement;
                    }
                    break;

                case self::REPLACE:
                    // -geyn and irregular past participles: ( <- ... )
                    $this->word = $base.$replacement;
                    break;

                case self::R1_DELETE_PARTICIPLE:
                    // -enem, -ener, -ene, -ens:
                    // ( R1 delete [substring] among ( irregular past participles ) )
                    if ($p1 <= $position) {
                        $this->word = $base;
                        $stem = $this->findSuffix($this->sortedParticipleStems);
                        if ($stem !== null) {
                            $this->word = substr($base, 0, strlen($base) - strlen($stem)).self::$participleStems[$stem];
                        }
                    }
                    break;

                case self::TES_ENDING:
                    // -tn, -te, -ter, -ts, -tns, -tene, -tenem, -tener:
                    // ( ((R1 delete) or ( <- '{Tes}'))
                    //   ['{Beys}{Reysh}{Alef}{Khof}' try '{Giml}{Ayen}'] <- '{Beys}{Reysh}{Ayen}{Nun}{Giml}' )
                    $tail = $p1 <= $position ? '' : $replacement;
                    if (str_ends_with($base, self::BEYS.self::REYSH.self::ALEF.self::KHOF)) {
                        $base = (string) substr($base, 0, strlen($base) - strlen(self::BEYS.self::REYSH.self::ALEF.self::KHOF));
                        if (str_ends_with($base, self::GIML.self::AYEN)) {
                            $base = (string) substr($base, 0, strlen($base) - strlen(self::GIML.self::AYEN));
                        }
                        $base .= self::BEYS.self::REYSH.self::AYEN.self::NUN.self::GIML;
                    }
                    $this->word = $base.$tail;
                    break;

                case self::IST:
                    // ( ('{Giml}' or '{Shin}') try (R1plus3 <- '{Yud}{Samekh}') ) or ( R1 delete )
                    // R1plus3: $p1 <= cursor + sizeof '{Giml}{Yud}{Samekh}'
                    if (str_ends_with($base, self::GIML) || str_ends_with($base, self::SHIN)) {
                        if ($p1 <= $position - strlen(self::GIML) + strlen(self::GIML.self::YUD.self::SAMEKH)) {
                            $this->word = $base.$replacement;
                        }
                    } elseif ($p1 <= $position) {
                        $this->word = $base;
                    }
                    break;

                default:
                    // -ie: ( true )
                    break;
            }
        }

        // do ( [substring] among (
        //     -ung, -hayt, -kayt, -ikayt, -shaft  ( R1 delete )
        //     -l                                   ( R1 consonant delete )
        // ) )
        $suffix = $this->findSuffix(self::$nounEndings);
        if ($suffix !== null) {
            $position = strlen($this->word) - strlen($suffix);
            if ($p1 <= $position) {
                $this->word = (string) substr($this->word, 0, $position);
            }
        } elseif (str_ends_with($this->word, self::LAMED)) {
            $position = strlen($this->word) - strlen(self::LAMED);
            $base = (string) substr($this->word, 0, $position);
            if ($p1 <= $position && isset(self::$consonants[mb_substr($base, -1, 1, 'UTF-8')])) {
                $this->word = $base;
            }
        }

        // do ( [substring] among (
        //     -ig, -ik, -ish, -nik, -dik, -ndik, -endik  ( R1 delete )
        //     -blik, -glik                               ( true )
        // ) )
        $suffix = $this->findSuffix(self::$adjectiveEndings);
        if ($suffix !== null && $suffix !== self::BEYS.self::LAMED.self::YUD.self::KUF && $suffix !== self::GIML.self::LAMED.self::YUD.self::KUF) {
            $position = strlen($this->word) - strlen($suffix);
            if ($p1 <= $position) {
                $this->word = (string) substr($this->word, 0, $position);
            }
        }

        // do (repeat goto ( ['GE' or 'TSU'] delete ))
        $cursor = strlen($this->word);
        while ($cursor > 0) {
            $before = (string) substr($this->word, 0, $cursor);
            $marker = str_ends_with($before, self::GE) ? self::GE : (str_ends_with($before, self::TSU) ? self::TSU : '');
            if ($marker === '') {
                $cursor--;
                continue;
            }
            $cursor -= strlen($marker);
            $this->word = substr($before, 0, $cursor).substr($this->word, $cursor + strlen($marker));
        }
    }

    /**
     * Returns the first of the (longest first) suffixes the word ends with, or null.
     *
     * @param string[] $suffixes
     * @return string|null
     */
    private function findSuffix(array $suffixes)
    {
        foreach ($suffixes as $suffix) {
            if (str_ends_with($this->word, $suffix)) {
                return $suffix;
            }
        }

        return null;
    }

    /**
     * Returns the first of the (longest first) prefixes $text starts with, or null.
     *
     * @param string[] $prefixes
     * @param string $text
     * @return string|null
     */
    private function findPrefix(array $prefixes, $text)
    {
        foreach ($prefixes as $prefix) {
            if (str_starts_with($text, $prefix)) {
                return $prefix;
            }
        }

        return null;
    }

    /**
     * @param string[] $strings
     * @return string[]
     */
    private function longestFirst(array $strings)
    {
        usort($strings, function ($a, $b) {
            return strlen($b) - strlen($a);
        });

        return $strings;
    }
}
