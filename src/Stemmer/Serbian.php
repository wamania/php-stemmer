<?php

namespace Wamania\Snowball\Stemmer;

/**
 * Serbian stemmer.
 *
 * Port of the Snowball serbian stemming algorithm (Snowball 3.1.0,
 * https://snowballstem.org/), by Stefan Petković and Dragan Ivanović, based on the
 * Croatian stemmer by Nikola Ljubešić and Ivan Pandžić
 * (http://nlp.ffzg.hr/resources/tools/stemmer-for-croatian/).
 *
 * The Snowball algorithms are licensed under the BSD 3-Clause license, see NOTICE.
 */
class Serbian extends Stem
{
    /**
     * All serbian vowels
     */
    protected static $vowels = array('a', 'e', 'i', 'o', 'u');

    /**
     * Serbian Cyrillic letters and their Latin transliteration
     * @var array<string, string>
     */
    private static $cyrillicToLatin = array(
        "\u{0430}" => 'a', "\u{0431}" => 'b', "\u{0432}" => 'v', "\u{0433}" => 'g', "\u{0434}" => 'd',
        "\u{0452}" => "\u{0111}", "\u{0435}" => 'e', "\u{0436}" => "\u{017E}", "\u{0437}" => 'z',
        "\u{0438}" => 'i', "\u{0458}" => 'j', "\u{043A}" => 'k', "\u{043B}" => 'l', "\u{0459}" => 'lj',
        "\u{043C}" => 'm', "\u{043D}" => 'n', "\u{045A}" => 'nj', "\u{043E}" => 'o', "\u{043F}" => 'p',
        "\u{0440}" => 'r', "\u{0441}" => 's', "\u{0442}" => 't', "\u{045B}" => "\u{0107}", "\u{0443}" => 'u',
        "\u{0444}" => 'f', "\u{0445}" => 'h', "\u{0446}" => 'c', "\u{0447}" => "\u{010D}",
        "\u{045F}" => "d\u{017E}", "\u{0448}" => "\u{0161}",
    );

    /**
     * define sa 'čćžšđ' (letters with diacritics)
     */
    private const SA = "\u{010D}\u{0107}\u{017E}\u{0161}\u{0111}";

    /**
     * define ca 'bvgdzjklmnprstfhc' + sa (consonants)
     */
    private const CA = 'bvgdzjklmnprstfhc'.self::SA;

    /**
     * Step_1: groups of suffixes with their replacement and whether the replacement
     * requires a word without diacritics (no_diacritics)
     * @var array<int, array{string, bool, string[]}>
     */
    private static $step1Groups = array(
        array('loga', false, array('lozi', 'lozima')),
        array('peh', false, array('pesi', 'pesima')),
        array('vojka', false, array('vojci')),
        array('bojka', false, array('bojci')),
        array('jak', false, array('jaci', 'jacima')),
        array("\u{010D}ajni", false, array("\u{010D}ajan")),
        array('cajni', true, array('cajan')),
        array('erni', false, array('eran')),
        array('larni', false, array('laran')),
        array('esni', false, array('esan')),
        array('anjca', false, array('anjac')),
        array('ajca', false, array('ajac', 'ajaca')),
        array('ljca', false, array('ljaca', 'ljac')),
        array('ejca', false, array('ejac', 'ejaca')),
        array('ojca', false, array('ojac', 'ojaca')),
        array('ajka', false, array('ajaka')),
        array('ojka', false, array('ojaka')),
        array("\u{0161}ca", false, array("\u{0161}aca", "\u{0161}ac")),
        array('ing', false, array('inzima', 'inzi')),
        array('tvenik', false, array('tvenici')),
        array('tetika', false, array('tetici', 'teticima')),
        array('nstva', false, array('nstava')),
        array('nik', false, array('nicima')),
        array('tik', false, array('ticima')),
        array('zik', false, array('zicima')),
        array('snik', false, array('snici')),
        array('kusi', false, array('kuse')),
        array('kusni', false, array('kusan')),
        array('kustva', false, array('kustava')),
        array("du\u{0161}ni", false, array("du\u{0161}an")),
        array('dusni', true, array('dusan')),
        array('antni', false, array('antan')),
        array('bilni', false, array('bilan')),
        array('tilni', false, array('tilan')),
        array('avilni', false, array('avilan')),
        array('silni', false, array('silan')),
        array('gilni', false, array('gilan')),
        array('rilni', false, array('rilan')),
        array('nilni', false, array('nilan')),
        array('alni', false, array('alan')),
        array('ozni', false, array('ozan')),
        array('ravi', false, array('rave')),
        array('stavni', false, array('stavan')),
        array('pravni', false, array('pravan')),
        array('tivni', false, array('tivan')),
        array('sivni', false, array('sivan')),
        array('atni', false, array('atan')),
        array('enta', false, array('enat')),
        array('tetni', false, array('tetan')),
        array('pletni', false, array('pletan')),
        array("\u{0161}avi", false, array("\u{0161}ave")),
        array('savi', true, array('save')),
        array('anta', false, array('anata')),
        array("a\u{010D}ka", false, array("a\u{010D}ak", "a\u{010D}aka")),
        array('acka', true, array('acak', 'acaka')),
        array("u\u{0161}ka", false, array("u\u{0161}ak")),
        array('uska', true, array('usak')),
        array('atka', false, array('atak', 'ataka', 'atci', 'atcima')),
        array('etka', false, array('etak', 'etaka')),
        array('itka', false, array('itak', 'itaka', 'itci')),
        array('otka', false, array('otak', 'otaka')),
        array('utka', false, array('utak', 'utaka', 'utci', 'utcima')),
        array('eskna', false, array('eskan')),
        array("ti\u{010D}ni", false, array("ti\u{010D}an")),
        array('ticni', true, array('tican')),
        array('ojska', false, array('ojsci')),
        array('esma', false, array('esama')),
        array('metra', false, array('metar', 'metara')),
        array('centra', false, array('centar', 'centara')),
        array('istra', false, array('istar', 'istara')),
        array('osti', false, array("o\u{0161}\u{0107}u")),
        array('osti', true, array('oscu')),
        array('dba', false, array('daba')),
        array("\u{010D}ka", false, array("\u{010D}cima", "\u{010D}ci")),
        array('mca', false, array('mac', 'maca')),
        array('nca', false, array('naca', 'nac')),
        array('voljni', false, array('voljan')),
        array('anki', false, array('anaka')),
        array('vca', false, array('vac', 'vaca')),
        array('sca', false, array('saca', 'sac')),
        array('rca', false, array('raca', 'rac')),
        array('alca', false, array('aoca', 'alaca', 'alac')),
        array('elca', false, array('elaca', 'elac')),
        array('olca', false, array('olaca', 'olac', 'olce')),
        array('njca', false, array('njac', 'njaca')),
        array('ekta', false, array('ekata', 'ekat')),
        array('izma', false, array('izam', 'izama')),
        array('jebi', false, array('jebe')),
        array('baci', false, array('baci')),
        array("a\u{0161}ni", false, array("a\u{0161}an")),
        array('asni', true, array('asan')),
    );

    /**
     * Step_2: groups of suffixes with their replacement and whether the replacement
     * requires a word without diacritics (no_diacritics)
     * @var array<int, array{string, bool, string[]}>
     */
    private static $step2Groups = array(
        array('sk', false, array(
            'skijima', 'skijega', 'skijemu', 'skijem', 'skega', 'skemu', 'skem', 'skijim', 'skijih', 'skijoj',
            'skijeg', 'skiji', 'skije', 'skija', 'skoga', 'skome', 'skomu', 'skima', 'skog', 'skom', 'skim', 'skih',
            'skoj', 'ski', 'ske', 'sko', 'ska', 'sku',
        )),
        array("\u{0161}k", false, array(
            "\u{0161}kijima", "\u{0161}kijega", "\u{0161}kijemu", "\u{0161}kijem", "\u{0161}kega", "\u{0161}kemu",
            "\u{0161}kem", "\u{0161}kijim", "\u{0161}kijih", "\u{0161}kijoj", "\u{0161}kijeg", "\u{0161}kiji",
            "\u{0161}kije", "\u{0161}kija", "\u{0161}koga", "\u{0161}kome", "\u{0161}komu", "\u{0161}kima",
            "\u{0161}kog", "\u{0161}kom", "\u{0161}kim", "\u{0161}kih", "\u{0161}koj", "\u{0161}ki", "\u{0161}ke",
            "\u{0161}ko", "\u{0161}ka", "\u{0161}ku",
        )),
        array('stv', false, array('stvima', 'stvom', 'stvo', 'stva', 'stvu')),
        array("\u{0161}tv", false, array("\u{0161}tvima", "\u{0161}tvom", "\u{0161}tvo", "\u{0161}tva", "\u{0161}tvu")),
        array('tanij', false, array('tanijama', 'tanijima', 'tanijom', 'tanija', 'taniju', 'tanije', 'taniji')),
        array('manij', false, array('manijama', 'manijima', 'manijom', 'manija', 'maniju', 'manije', 'maniji')),
        array('panij', false, array('panijama', 'panijima', 'panijom', 'panija', 'paniju', 'panije', 'paniji')),
        array('ranij', false, array('ranijama', 'ranijima', 'ranijom', 'ranija', 'raniju', 'ranije', 'raniji')),
        array('ganij', false, array('ganijama', 'ganijima', 'ganijom', 'ganija', 'ganiju', 'ganije', 'ganiji')),
        array('an', false, array(
            'aninom', 'anina', 'aninu', 'anine', 'anima', 'anin', 'anom', 'anu', 'ani', 'ana', 'ane',
        )),
        array('in', false, array('inima', 'inama', 'inom', 'ina', 'ine', 'ini', 'inu', 'ino')),
        array('on', false, array('onovima', 'onova', 'onove', 'onovi', 'onima', 'onom', 'ona', 'one', 'oni', 'onu')),
        array('n', false, array(
            'nijima', 'nijega', 'nijemu', 'nijeg', 'nijem', 'nega', 'nemu', 'neg', 'nem', 'nijim', 'nijih', 'nijoj',
            'niji', 'nije', 'nija', 'niju', 'nima', 'nome', 'nomu', 'noga', 'noj', 'nom', 'nih', 'nim', 'nog', 'no',
            'ne', 'na', 'nu', 'ni',
        )),
        array("a\u{0107}", false, array(
            "a\u{0107}oga", "a\u{0107}ome", "a\u{0107}omu", "a\u{0107}ega", "a\u{0107}emu", "a\u{0107}ima",
            "a\u{0107}oj", "a\u{0107}ih", "a\u{0107}om", "a\u{0107}eg", "a\u{0107}em", "a\u{0107}og", "a\u{0107}uh",
            "a\u{0107}im", "a\u{0107}e", "a\u{0107}a",
        )),
        array("e\u{0107}", false, array(
            "e\u{0107}oga", "e\u{0107}ome", "e\u{0107}omu", "e\u{0107}ega", "e\u{0107}emu", "e\u{0107}ima",
            "e\u{0107}oj", "e\u{0107}ih", "e\u{0107}om", "e\u{0107}eg", "e\u{0107}em", "e\u{0107}og", "e\u{0107}uh",
            "e\u{0107}im", "e\u{0107}e", "e\u{0107}a",
        )),
        array("u\u{0107}", false, array(
            "u\u{0107}oga", "u\u{0107}ome", "u\u{0107}omu", "u\u{0107}ega", "u\u{0107}emu", "u\u{0107}ima",
            "u\u{0107}oj", "u\u{0107}ih", "u\u{0107}om", "u\u{0107}eg", "u\u{0107}em", "u\u{0107}og", "u\u{0107}uh",
            "u\u{0107}im", "u\u{0107}e", "u\u{0107}a",
        )),
        array('ugov', false, array('ugovima', 'ugovi', 'ugove', 'ugova')),
        array('ug', false, array('ugama', 'ugom', 'uga', 'uge', 'ugi', 'ugu', 'ugo')),
        array('log', false, array('logama', 'logom', 'loga', 'logu', 'loge')),
        array('g', false, array('govima', 'gama', 'govi', 'gove', 'gova', 'gom', 'ga', 'ge', 'gi', 'gu', 'go')),
        array('rari', false, array('rarijem', 'rarija', 'rariju', 'rario')),
        array('oti', false, array('otijem', 'otija', 'otiju', 'otio')),
        array('si', false, array('sijem', 'sija', 'siju', 'sio')),
        array('li', false, array('lijem', 'lija', 'liju', 'lio')),
        array('uj', false, array("uju\u{0107}i", 'ujemo', 'ujete', 'ujmo', 'ujem', "uje\u{0161}", 'uje', 'uju')),
        array('caj', false, array(
            'cajevima', 'cajevi', 'cajeva', 'cajeve', 'cajama', 'cajima', 'cajem', 'caja', 'caje', 'caji', 'caju',
        )),
        array("\u{010D}aj", false, array(
            "\u{010D}ajevima", "\u{010D}ajevi", "\u{010D}ajeva", "\u{010D}ajeve", "\u{010D}ajama", "\u{010D}ajima",
            "\u{010D}ajem", "\u{010D}aja", "\u{010D}aje", "\u{010D}aji", "\u{010D}aju",
        )),
        array("\u{0107}aj", false, array(
            "\u{0107}ajevima", "\u{0107}ajevi", "\u{0107}ajeva", "\u{0107}ajeve", "\u{0107}ajama", "\u{0107}ajima",
            "\u{0107}ajem", "\u{0107}aja", "\u{0107}aje", "\u{0107}aji", "\u{0107}aju",
        )),
        array("\u{0111}aj", false, array(
            "\u{0111}ajevima", "\u{0111}ajevi", "\u{0111}ajeva", "\u{0111}ajeve", "\u{0111}ajama", "\u{0111}ajima",
            "\u{0111}ajem", "\u{0111}aja", "\u{0111}aje", "\u{0111}aji", "\u{0111}aju",
        )),
        array('laj', false, array(
            'lajevima', 'lajevi', 'lajeva', 'lajeve', 'lajama', 'lajima', 'lajem', 'laja', 'laje', 'laji', 'laju',
        )),
        array('raj', false, array(
            'rajevima', 'rajevi', 'rajeva', 'rajeve', 'rajama', 'rajima', 'rajem', 'raja', 'raje', 'raji', 'raju',
        )),
        array('bij', false, array('bijima', 'bijama', 'bijom', 'bija', 'bije', 'biji', 'biju', 'bijo')),
        array('cij', false, array('cijima', 'cijama', 'cijom', 'cija', 'cije', 'ciji', 'ciju', 'cijo')),
        array('dij', false, array('dijima', 'dijama', 'dijom', 'dija', 'dije', 'diji', 'diju', 'dijo')),
        array('lij', false, array('lijima', 'lijama', 'lijom', 'lije', 'liji', 'lijo')),
        array('nij', false, array('nijama', 'nijom', 'nijo')),
        array('mij', false, array('mijima', 'mijama', 'mijom', 'mija', 'mije', 'miji', 'miju', 'mijo')),
        array("\u{017E}ij", false, array(
            "\u{017E}ijima", "\u{017E}ijama", "\u{017E}ijom", "\u{017E}ija", "\u{017E}ije", "\u{017E}iji",
            "\u{017E}iju", "\u{017E}ijo",
        )),
        array('gij', false, array('gijima', 'gijama', 'gijom', 'gija', 'gije', 'giji', 'giju', 'gijo')),
        array('fij', false, array('fijima', 'fijama', 'fijom', 'fija', 'fije', 'fiji', 'fiju', 'fijo')),
        array('pij', false, array('pijima', 'pijama', 'pijom', 'pija', 'pije', 'piji', 'piju', 'pijo')),
        array('rij', false, array('rijima', 'rijama', 'rijom', 'rija', 'rije', 'riji', 'riju', 'rijo')),
        array('sij', false, array('sijima', 'sijama', 'sijom', 'sije', 'siji', 'sijo')),
        array('tij', false, array('tijima', 'tijama', 'tijom', 'tija', 'tije', 'tiji', 'tiju', 'tijo')),
        array('zij', false, array('zijima', 'zijama', 'zijom', 'zija', 'zije', 'ziji', 'ziju', 'zijo')),
        array('nal', false, array('nalima', 'nalama', 'nalom', 'nala', 'nale', 'nali', 'nalu', 'nalo')),
        array('ijal', false, array('ijalima', 'ijalama', 'ijalom', 'ijala', 'ijale', 'ijali', 'ijalu', 'ijalo')),
        array('ozil', false, array('ozilima', 'ozilom', 'ozila', 'ozile', 'ozilu', 'ozili')),
        array('olov', false, array('olovima', 'olovi', 'olova', 'olove')),
        array('ol', false, array('olima', 'olom', 'ola', 'olu', 'ole', 'oli')),
        array('lem', false, array('lemama', 'lemima', 'lemom', 'lema', 'leme', 'lemi', 'lemu', 'lemo')),
        array('ram', false, array('ramama', 'ramom', 'rama', 'rame', 'rami', 'ramu', 'ramo')),
        array('ar', false, array('arama', 'arima', 'arom', 'aru', 'ara', 'are', 'ari')),
        array('dr', false, array('drama', 'drima', 'drom', 'dru', 'dra', 'dre', 'dri')),
        array('er', false, array('erama', 'erima', 'erom', 'eru', 'era', 'ere', 'eri')),
        array('or', false, array('orama', 'orima', 'orom', 'oru', 'ora', 'ore', 'ori')),
        array('es', false, array('esima', 'esom', 'ese', 'esa', 'esu')),
        array('is', false, array('isima', 'isom', 'ise', 'isa', 'isu')),
        array("ta\u{0161}", false, array(
            "ta\u{0161}ama", "ta\u{0161}ima", "ta\u{0161}om", "ta\u{0161}em", "ta\u{0161}a", "ta\u{0161}u",
            "ta\u{0161}i", "ta\u{0161}e",
        )),
        array("na\u{0161}", false, array(
            "na\u{0161}ama", "na\u{0161}ima", "na\u{0161}om", "na\u{0161}em", "na\u{0161}a", "na\u{0161}u",
            "na\u{0161}i", "na\u{0161}e",
        )),
        array("ja\u{0161}", false, array(
            "ja\u{0161}ama", "ja\u{0161}ima", "ja\u{0161}om", "ja\u{0161}em", "ja\u{0161}a", "ja\u{0161}u",
            "ja\u{0161}i", "ja\u{0161}e",
        )),
        array("ka\u{0161}", false, array(
            "ka\u{0161}ama", "ka\u{0161}ima", "ka\u{0161}om", "ka\u{0161}em", "ka\u{0161}a", "ka\u{0161}u",
            "ka\u{0161}i", "ka\u{0161}e",
        )),
        array("ba\u{0161}", false, array(
            "ba\u{0161}ama", "ba\u{0161}ima", "ba\u{0161}om", "ba\u{0161}em", "ba\u{0161}a", "ba\u{0161}u",
            "ba\u{0161}i", "ba\u{0161}e",
        )),
        array("ga\u{0161}", false, array(
            "ga\u{0161}ama", "ga\u{0161}ima", "ga\u{0161}om", "ga\u{0161}em", "ga\u{0161}a", "ga\u{0161}u",
            "ga\u{0161}i", "ga\u{0161}e",
        )),
        array("va\u{0161}", false, array(
            "va\u{0161}ama", "va\u{0161}ima", "va\u{0161}om", "va\u{0161}em", "va\u{0161}a", "va\u{0161}u",
            "va\u{0161}i", "va\u{0161}e",
        )),
        array("e\u{0161}", false, array(
            "e\u{0161}ima", "e\u{0161}ama", "e\u{0161}om", "e\u{0161}em", "e\u{0161}i", "e\u{0161}e", "e\u{0161}a",
            "e\u{0161}u",
        )),
        array("i\u{0161}", false, array(
            "i\u{0161}ima", "i\u{0161}ama", "i\u{0161}om", "i\u{0161}em", "i\u{0161}i", "i\u{0161}e", "i\u{0161}a",
            "i\u{0161}u",
        )),
        array('ikat', false, array('ikatima', 'ikatom', 'ikata', 'ikate', 'ikati', 'ikatu', 'ikato')),
        array('lat', false, array('latima', 'latom', 'lata', 'late', 'lati', 'latu', 'lato')),
        array('et', false, array('etama', 'etima', 'etom', 'eta', 'ete', 'eti', 'etu', 'eto')),
        array('est', false, array('estima', 'estama', 'estom', 'esta', 'este', 'esti', 'estu', 'esto')),
        array('ist', false, array('istima', 'istama', 'istom', 'ista', 'iste', 'isti', 'istu', 'isto')),
        array('kst', false, array('kstima', 'kstama', 'kstom', 'ksta', 'kste', 'ksti', 'kstu', 'ksto')),
        array('ost', false, array('ostima', 'ostama', 'ostom', 'osta', 'oste', 'osti', 'ostu', 'osto')),
        array("i\u{0161}t", false, array("i\u{0161}tima", "i\u{0161}tem", "i\u{0161}ta", "i\u{0161}te", "i\u{0161}tu")),
        array('ova', false, array(
            'ovasmo', 'ovaste', 'ovahu', 'ovati', "ova\u{0161}e", 'ovali', 'ovala', 'ovale', 'ovalo', 'ovat', 'ovah',
            'ovao',
        )),
        array('av', false, array(
            'avijemu', 'avijima', 'avijega', 'avijeg', 'avijem', 'avemu', 'avega', 'aveg', 'avem', 'avijim', 'avijih',
            'avijoj', 'avoga', 'avome', 'avomu', 'avima', 'avama', 'aviji', 'avije', 'avija', 'aviju', 'avim', 'avih',
            'avoj', 'avom', 'avog', 'avi', 'ava', 'avu', 'ave', 'avo',
        )),
        array('ev', false, array(
            'evijemu', 'evijima', 'evijega', 'evijeg', 'evijem', 'evemu', 'evega', 'eveg', 'evem', 'evijim', 'evijih',
            'evijoj', 'evoga', 'evome', 'evomu', 'evima', 'evama', 'eviji', 'evije', 'evija', 'eviju', 'evim', 'evih',
            'evoj', 'evom', 'evog', 'evi', 'eva', 'evu', 'eve', 'evo',
        )),
        array('iv', false, array(
            'ivijemu', 'ivijima', 'ivijega', 'ivijeg', 'ivijem', 'ivemu', 'ivega', 'iveg', 'ivem', 'ivijim', 'ivijih',
            'ivijoj', 'ivoga', 'ivome', 'ivomu', 'ivima', 'ivama', 'iviji', 'ivije', 'ivija', 'iviju', 'ivim', 'ivih',
            'ivoj', 'ivom', 'ivog', 'ivi', 'iva', 'ivu', 'ive', 'ivo',
        )),
        array('ov', false, array(
            'ovijemu', 'ovijima', 'ovijega', 'ovijeg', 'ovijem', 'ovemu', 'ovega', 'oveg', 'ovijim', 'ovijih',
            'ovijoj', 'ovoga', 'ovome', 'ovomu', 'ovima', 'oviji', 'ovije', 'ovija', 'oviju', 'ovim', 'ovih', 'ovoj',
            'ovom', 'ovog', 'ovi', 'ova', 'ovu', 'ove', 'ovo',
        )),
        array('mov', false, array('movima', 'movom', 'mova', 'movu', 'move', 'movi')),
        array('lov', false, array('lovima', 'lovom', 'lova', 'lovu', 'love', 'lovi')),
        array('el', false, array(
            'elijemu', 'elijima', 'elijega', 'elijeg', 'elijem', 'elemu', 'elega', 'eleg', 'elem', 'elijim', 'elijih',
            'elijoj', 'eloga', 'elome', 'elomu', 'elima', 'eliji', 'elije', 'elija', 'eliju', 'elim', 'elih', 'eloj',
            'elom', 'elog', 'eli', 'ela', 'elu', 'ele', 'elo',
        )),
        array('anj', false, array(
            'anjijemu', 'anjijima', 'anjijega', 'anjijeg', 'anjijem', 'anjemu', 'anjega', 'anjeg', 'anjem', 'anjijim',
            'anjijih', 'anjijoj', 'anjoga', 'anjome', 'anjomu', 'anjima', 'anjiji', 'anjije', 'anjija', 'anjiju',
            'anjim', 'anjih', 'anjoj', 'anjom', 'anjog', 'anja', 'anje', 'anji', 'anjo', 'anju',
        )),
        array('enj', false, array(
            'enjijemu', 'enjijima', 'enjijega', 'enjijeg', 'enjijem', 'enjemu', 'enjega', 'enjeg', 'enjem', 'enjijim',
            'enjijih', 'enjijoj', 'enjoga', 'enjome', 'enjomu', 'enjima', 'enjiji', 'enjije', 'enjija', 'enjiju',
            'enjim', 'enjih', 'enjoj', 'enjom', 'enjog', 'enja', 'enje', 'enji', 'enjo', 'enju',
        )),
        array("\u{0161}nj", false, array(
            "\u{0161}njijemu", "\u{0161}njijima", "\u{0161}njijega", "\u{0161}njijeg", "\u{0161}njijem",
            "\u{0161}njemu", "\u{0161}njega", "\u{0161}njeg", "\u{0161}njem", "\u{0161}njijim", "\u{0161}njijih",
            "\u{0161}njijoj", "\u{0161}njoga", "\u{0161}njome", "\u{0161}njomu", "\u{0161}njima", "\u{0161}njiji",
            "\u{0161}njije", "\u{0161}njija", "\u{0161}njiju", "\u{0161}njim", "\u{0161}njih", "\u{0161}njoj",
            "\u{0161}njom", "\u{0161}njog", "\u{0161}nja", "\u{0161}nje", "\u{0161}nji", "\u{0161}njo", "\u{0161}nju",
        )),
        array('an', false, array('anemu', 'anega', 'aneg', 'anem')),
        array('en', false, array('enemu', 'enega', 'eneg', 'enem')),
        array("\u{0161}n", false, array("\u{0161}nemu", "\u{0161}nega", "\u{0161}neg", "\u{0161}nem")),
        array("\u{010D}in", false, array(
            "\u{010D}inama", "\u{010D}inome", "\u{010D}inomu", "\u{010D}inoga", "\u{010D}inima", "\u{010D}inog",
            "\u{010D}inom", "\u{010D}inim", "\u{010D}inih", "\u{010D}inoj", "\u{010D}ina", "\u{010D}inu",
            "\u{010D}ini", "\u{010D}ino", "\u{010D}ine",
        )),
        array("ro\u{0161}i", false, array(
            "ro\u{0161}iv\u{0161}i", "ro\u{0161}ismo", "ro\u{0161}iste", "ro\u{0161}i\u{0161}e", "ro\u{0161}imo",
            "ro\u{0161}ite", "ro\u{0161}iti", "ro\u{0161}ili", "ro\u{0161}ila", "ro\u{0161}ilo", "ro\u{0161}ile",
            "ro\u{0161}im", "ro\u{0161}i\u{0161}", "ro\u{0161}it", "ro\u{0161}ih", "ro\u{0161}io",
        )),
        array("o\u{0161}", false, array(
            "o\u{0161}ijemu", "o\u{0161}ijima", "o\u{0161}ijega", "o\u{0161}ijeg", "o\u{0161}ijem", "o\u{0161}emu",
            "o\u{0161}ega", "o\u{0161}eg", "o\u{0161}em", "o\u{0161}ijim", "o\u{0161}ijih", "o\u{0161}ijoj",
            "o\u{0161}oga", "o\u{0161}ome", "o\u{0161}omu", "o\u{0161}ima", "o\u{0161}iji", "o\u{0161}ije",
            "o\u{0161}ija", "o\u{0161}iju", "o\u{0161}im", "o\u{0161}ih", "o\u{0161}oj", "o\u{0161}om", "o\u{0161}og",
            "o\u{0161}i", "o\u{0161}a", "o\u{0161}u", "o\u{0161}e",
        )),
        array('evit', false, array(
            'evitijima', 'evitijega', 'evitijemu', 'evitijem', 'evitega', 'evitemu', 'evitem', 'evitijim', 'evitijih',
            'evitijoj', 'evitijeg', 'evitiji', 'evitije', 'evitija', 'evitoga', 'evitome', 'evitomu', 'evitima',
            'evitog', 'evitom', 'evitim', 'evitih', 'evitoj', 'eviti', 'evite', 'evito', 'evita', 'evitu',
        )),
        array('ovit', false, array(
            'ovitijima', 'ovitijega', 'ovitijemu', 'ovitijem', 'ovitega', 'ovitemu', 'ovitem', 'ovitijim', 'ovitijih',
            'ovitijoj', 'ovitijeg', 'ovitiji', 'ovitije', 'ovitija', 'ovitoga', 'ovitome', 'ovitomu', 'ovitima',
            'ovitog', 'ovitom', 'ovitim', 'ovitih', 'ovitoj', 'oviti', 'ovite', 'ovito', 'ovita', 'ovitu',
        )),
        array('ast', false, array(
            'astijima', 'astijega', 'astijemu', 'astijem', 'astega', 'astemu', 'astem', 'astijim', 'astijih',
            'astijoj', 'astijeg', 'astiji', 'astije', 'astija', 'astoga', 'astome', 'astomu', 'astima', 'astog',
            'astom', 'astim', 'astih', 'astoj', 'asti', 'aste', 'asto', 'asta', 'astu',
        )),
        array('k', false, array(
            'kijemu', 'kijima', 'kijega', 'kijeg', 'kijem', 'kemu', 'kega', 'keg', 'kem', 'kijim', 'kijih', 'kijoj',
            'koga', 'kome', 'komu', 'kima', 'kiji', 'kije', 'kija', 'kiju', 'kim', 'kih', 'koj', 'kom', 'kog', 'kov',
            'ki', 'ka', 'ku', 'ke', 'ko',
        )),
        array('eva', false, array(
            "evaju\u{0107}i", 'evasmo', 'evaste', 'evajmo', 'evajte', 'evaju', 'evala', 'evale', 'evali', 'evalo',
            'evamo', 'evana', 'evane', 'evani', 'evano', 'evate', 'evati', "eva\u{0161}e", 'evahu', 'evah', 'evaj',
            'evam', 'evan', 'evao', 'evat', 'evav', "eva\u{0161}",
        )),
        array('ava', false, array(
            "avaju\u{0107}i", 'avasmo', 'avaste', 'avajmo', 'avajte', 'avaju', 'avala', 'avale', 'avali', 'avalo',
            'avamo', 'avana', 'avane', 'avani', 'avano', 'avate', 'avati', "ava\u{0161}e", 'avahu', 'avah', 'avaj',
            'avam', 'avan', 'avao', 'avat', 'avav', "ava\u{0161}",
        )),
        array('iva', false, array(
            "ivaju\u{0107}i", 'ivasmo', 'ivaste', 'ivajmo', 'ivajte', 'ivaju', 'ivala', 'ivale', 'ivali', 'ivalo',
            'ivamo', 'ivana', 'ivane', 'ivani', 'ivano', 'ivate', 'ivati', "iva\u{0161}e", 'ivahu', 'ivah', 'ivaj',
            'ivam', 'ivan', 'ivao', 'ivat', 'ivav', "iva\u{0161}",
        )),
        array('uva', false, array(
            "uvaju\u{0107}i", 'uvasmo', 'uvaste', 'uvajmo', 'uvajte', 'uvaju', 'uvala', 'uvale', 'uvali', 'uvalo',
            'uvamo', 'uvana', 'uvane', 'uvani', 'uvano', 'uvate', 'uvati', "uva\u{0161}e", 'uvahu', 'uvah', 'uvaj',
            'uvam', 'uvan', 'uvao', 'uvat', 'uvav', "uva\u{0161}",
        )),
        array('ir', false, array(
            'irujemo', 'irujete', "iruju\u{0107}i", "iraju\u{0107}i", 'irivat', 'irujem', "iruje\u{0161}", 'irujmo',
            'irujte', "irav\u{0161}i", 'irasmo', 'iraste', 'irati', 'iramo', 'irate', 'iraju', "ira\u{0161}e", 'irahu',
            'irala', 'iralo', 'irali', 'irale', 'iruje', 'iruju', 'iruj', 'iral', 'iran', 'iram', "ira\u{0161}",
            'irat', 'irah', 'irao',
        )),
        array("a\u{010D}", false, array(
            "a\u{010D}ismo", "a\u{010D}iste", "a\u{010D}iti", "a\u{010D}imo", "a\u{010D}ite", "a\u{010D}i\u{0161}e",
            "a\u{010D}e\u{0107}i", "a\u{010D}ila", "a\u{010D}ilo", "a\u{010D}ili", "a\u{010D}ile", "a\u{010D}ena",
            "a\u{010D}eno", "a\u{010D}eni", "a\u{010D}ene", "a\u{010D}io", "a\u{010D}im", "a\u{010D}i\u{0161}",
            "a\u{010D}it", "a\u{010D}ih", "a\u{010D}en", "a\u{010D}i", "a\u{010D}e",
        )),
        array("a\u{010D}a", false, array(
            "a\u{010D}av\u{0161}i", "a\u{010D}asmo", "a\u{010D}aste", "a\u{010D}ahu", "a\u{010D}ati", "a\u{010D}amo",
            "a\u{010D}ate", "a\u{010D}a\u{0161}e", "a\u{010D}ala", "a\u{010D}alo", "a\u{010D}ali", "a\u{010D}ale",
            "a\u{010D}aju", "a\u{010D}ana", "a\u{010D}ano", "a\u{010D}ani", "a\u{010D}ane", "a\u{010D}ao",
            "a\u{010D}am", "a\u{010D}a\u{0161}", "a\u{010D}at", "a\u{010D}ah", "a\u{010D}an",
        )),
        array('n', false, array(
            "nuv\u{0161}i", 'nusmo', 'nuste', "nu\u{0107}i", 'nimo', 'nite', 'nemo', 'nete', 'nula', 'nulo', 'nule',
            'nuli', 'nuto', 'nuti', 'nuta', "ne\u{0161}", 'nuo', 'nut',
        )),
        array('ni', false, array(
            "niv\u{0161}i", 'nismo', 'niste', 'niti', 'nila', 'nilo', 'nile', 'nili', "ni\u{0161}", 'nio',
        )),
        array('a', false, array(
            "aju\u{0107}i", "av\u{0161}i", 'asmo', 'ajmo', 'ajte', 'ajem', 'aloj', 'amo', 'ate', 'aje', 'aju', 'ati',
            "a\u{0161}e", 'ahu', 'ala', 'ali', 'ale', 'alo', 'ano', 'at', 'ah', 'ao', 'aj', 'an', 'am', "a\u{0161}",
        )),
        array('ur', false, array(
            "uraju\u{0107}i", 'urasmo', 'uraste', 'urajmo', 'urajte', 'uramo', 'urate', 'uraju', 'urati',
            "ura\u{0161}e", 'urahu', 'urala', 'urali', 'urale', 'uralo', 'urana', 'urano', 'urani', 'urane', 'ural',
            'urat', 'urah', 'urao', 'uraj', 'uran', 'uram', "ura\u{0161}",
        )),
        array('astaj', false, array(
            'astajasmo', 'astajaste', 'astajahu', 'astajati', 'astajemo', 'astajete', "astaja\u{0161}e", 'astajali',
            "astaju\u{0107}i", 'astajala', 'astajalo', 'astajale', 'astajmo', 'astajao', 'astajem', "astaje\u{0161}",
            'astajat', 'astajah', 'astajte', 'astaje', 'astaju',
        )),
        array('istaj', false, array(
            'istajasmo', 'istajaste', 'istajahu', 'istajati', 'istajemo', 'istajete', "istaja\u{0161}e", 'istajali',
            "istaju\u{0107}i", 'istajala', 'istajalo', 'istajale', 'istajmo', 'istajao', 'istajem', "istaje\u{0161}",
            'istajat', 'istajah', 'istajte', 'istaje', 'istaju',
        )),
        array('ostaj', false, array(
            'ostajasmo', 'ostajaste', 'ostajahu', 'ostajati', 'ostajemo', 'ostajete', "ostaja\u{0161}e", 'ostajali',
            "ostaju\u{0107}i", 'ostajala', 'ostajalo', 'ostajale', 'ostajmo', 'ostajao', 'ostajem', "ostaje\u{0161}",
            'ostajat', 'ostajah', 'ostajte', 'ostaje', 'ostaju',
        )),
        array('a', false, array('alama', 'alima', 'alom', 'alu', 'al')),
        array('aj', false, array('ajevima', 'ajevi', 'ajeva', 'ajeve', 'ajama', 'ajima', 'aja', 'aji')),
        array('asta', false, array(
            'astadosmo', 'astadoste', "astado\u{0161}e", 'astanemo', 'astademo', 'astanete', 'astadete', 'astanimo',
            'astanite', 'astanila', "astav\u{0161}i", 'astanem', 'astadem', "astane\u{0161}", "astade\u{0161}",
            'astadoh', 'astade', 'astati', 'astane', 'astanu', 'astadu', 'astala', 'astali', 'astalo', 'astale',
            'astat', 'astao',
        )),
        array('ista', false, array(
            'istadosmo', 'istadoste', "istado\u{0161}e", 'istanemo', 'istademo', 'istanete', 'istadete', 'istanimo',
            'istanite', 'istanila', "istav\u{0161}i", 'istanem', 'istadem', "istane\u{0161}", "istade\u{0161}",
            'istadoh', 'istade', 'istati', 'istane', 'istanu', 'istadu', 'istala', 'istali', 'istalo', 'istale',
            'istat', 'istao',
        )),
        array('osta', false, array(
            'ostadosmo', 'ostadoste', "ostado\u{0161}e", 'ostanemo', 'ostademo', 'ostanete', 'ostadete', 'ostanimo',
            'ostanite', 'ostanila', "ostav\u{0161}i", 'ostanem', 'ostadem', "ostane\u{0161}", "ostade\u{0161}",
            'ostadoh', 'ostade', 'ostati', 'ostane', 'ostanu', 'ostadu', 'ostala', 'ostali', 'ostalo', 'ostale',
            'ostat', 'ostao',
        )),
        array('ta', false, array(
            'tasmo', 'taste', 'tajmo', 'tajte', "tav\u{0161}i", 'tati', 'tamo', 'tate', 'taju', 'tala', 'talo', 'tale',
            'tali', 'tana', 'tano', 'tani', 'tane', 'tan', 'taj', 'tao', 'tam', "ta\u{0161}", 'tat', 'tah',
        )),
        array('inj', false, array(
            'injasmo', 'injaste', 'injati', 'injemo', 'injete', 'injali', 'injala', 'injalo', 'injale',
            "inja\u{0161}e", 'injahu', 'injem', "inje\u{0161}", 'injat', 'injah', 'injao',
        )),
        array('as', false, array(
            'astemo', 'astete', 'astimo', 'astite', "astu\u{0107}i", "aste\u{0161}", 'asli', 'asla', 'aslo', 'asle',
        )),
        array('i', false, array(
            "iv\u{0161}i", "ie\u{0107}i", 'ismo', 'imo', 'ite', 'iti', 'ili', 'ila', 'ilo', 'ile', 'im', "i\u{0161}",
            'it', 'ih', 'io',
        )),
        array('i', false, array('ijemo', 'ijete', 'ijem', "ije\u{0161}", 'ijmo', 'ijte', 'iju', 'ije', 'ij', 'ilu')),
        array("lu\u{010D}", false, array(
            "lu\u{010D}ujete", "lu\u{010D}uju\u{0107}i", "lu\u{010D}ujemo", "lu\u{010D}ujem", "lu\u{010D}uje\u{0161}",
            "lu\u{010D}ismo", "lu\u{010D}iste", "lu\u{010D}ujmo", "lu\u{010D}ujte", "lu\u{010D}uje", "lu\u{010D}uju",
            "lu\u{010D}i\u{0161}e", "lu\u{010D}iti", "lu\u{010D}imo", "lu\u{010D}ite", "lu\u{010D}ila",
            "lu\u{010D}ilo", "lu\u{010D}ili", "lu\u{010D}ile", "lu\u{010D}ena", "lu\u{010D}eno", "lu\u{010D}eni",
            "lu\u{010D}ene", "lu\u{010D}uj", "lu\u{010D}io", "lu\u{010D}en", "lu\u{010D}im", "lu\u{010D}i\u{0161}",
            "lu\u{010D}it", "lu\u{010D}ih", "lu\u{010D}e", "lu\u{010D}i",
        )),
        array('jeti', false, array(
            'jetismo', 'jetiste', "jeti\u{0161}e", 'jetimo', 'jetite', 'jetiti', 'jetili', 'jetila', 'jetilo',
            'jetile', 'jetim', "jeti\u{0161}", 'jetit', 'jetih', 'jetio',
        )),
        array('e', false, array('emo', 'em', "e\u{0161}", 'elama', 'el')),
        array('i', false, array('ilama', 'ilima', 'ilom', 'il')),
        array('at', false, array(
            'atijega', 'atijemu', 'atijima', 'atijeg', 'atijem', 'atega', 'atemu', 'ateg', 'atem', 'atijih', 'atijim',
            'atima', 'atoga', 'atome', 'atomu', 'atiji', 'atije', 'atija', 'atiju', 'atoj', 'atog', 'atom', 'atim',
            'atih', 'ata', 'atu', 'ato',
        )),
        array('et', false, array("etav\u{0161}i", "etu\u{0107}i", 'etemo', 'etimo', 'etem', "ete\u{0161}")),
        array('luc', true, array(
            'lucujuci', 'lucujemo', 'lucujete', 'lucujem', 'lucujes', 'lucujmo', 'lucujte', 'lucismo', 'luciste',
            'luciti', 'lucite', 'lucise', 'lucuje', 'lucuju', 'lucila', 'lucile', 'lucili', 'lucilo', 'lucena',
            'luceni', 'lucene', 'luceno', 'lucimo', 'lucim', 'lucis', 'lucih', 'lucit', 'lucio', 'lucuj', 'lucen',
            'luce', 'luci',
        )),
        array('snj', true, array(
            'snjijima', 'snjijemu', 'snjijega', 'snjijim', 'snjijih', 'snjijeg', 'snjijoj', 'snjiji', 'snjija',
            'snjije', 'snjiju', 'snjima', 'snjemu', 'snjomu', 'snjome', 'snjega', 'snjoga', 'snjih', 'snjim', 'snjem',
            'snjom', 'snjeg', 'snjog', 'snjoj', 'snja', 'snje', 'snji', 'snjo', 'snju',
        )),
        array('os', true, array(
            'osijima', 'osijemu', 'osijega', 'snjijem', 'osijih', 'osijim', 'osijem', 'osijeg', 'osijoj', 'osima',
            'osemu', 'osomu', 'osome', 'osega', 'osoga', 'osija', 'osije', 'osiji', 'osiju', 'osih', 'osim', 'osem',
            'osom', 'oseg', 'osog', 'osoj', 'osa', 'ose', 'osi', 'osu',
        )),
        array('ac', true, array(
            'acismo', 'aciste', 'acima', 'acimo', 'acome', 'acomu', 'acite', 'aciti', 'acise', 'acila', 'acile',
            'acili', 'acilo', 'acega', 'acene', 'aceci', 'aceni', 'acemu', 'acena', 'aceno', 'acoga', 'acoj', 'acih',
            'acem', 'acom', 'acen', 'acog', 'acit', 'acio', 'aceg', 'acim', 'acuh', 'acis', 'ace', 'aca', 'aci',
        )),
        array('ec', true, array(
            'ecome', 'ecoga', 'ecemu', 'ecima', 'ecega', 'ecomu', 'ecoj', 'ecuh', 'ecom', 'ecog', 'eceg', 'ecih',
            'ecem', 'ecim', 'eca', 'ece',
        )),
        array('uc', true, array(
            'ucomu', 'ucome', 'ucima', 'ucoga', 'ucega', 'ucemu', 'ucih', 'ucog', 'uceg', 'ucom', 'ucem', 'ucim',
            'ucuh', 'ucoj', 'uca', 'uce',
        )),
        array('rosi', true, array(
            'rosismo', 'rosivsi', 'rosiste', 'rositi', 'rosili', 'rosise', 'rosite', 'rosilo', 'rosimo', 'rosile',
            'rosila', 'rosit', 'rosis', 'rosio', 'rosim', 'rosih',
        )),
        array('aca', true, array(
            'acavsi', 'acaste', 'acasmo', 'acaju', 'acane', 'acate', 'acali', 'acani', 'acati', 'acale', 'acahu',
            'acase', 'acano', 'acamo', 'acalo', 'acana', 'acala', 'acam', 'acan', 'acao', 'acas', 'acat', 'acah',
        )),
        array('jas', true, array('jasima', 'jasama', 'jasem', 'jasom', 'jase', 'jasi', 'jasa', 'jasu')),
        array('tas', true, array('tasima', 'tasama', 'tasem', 'tasom', 'tase', 'tasa', 'tasu', 'tasi')),
        array('gas', true, array('gasima', 'gasama', 'gasem', 'gasom', 'gasi', 'gasu', 'gase', 'gasa')),
        array('nas', true, array('nasama', 'nasima', 'nasem', 'nasom', 'nasu', 'nasi', 'nase', 'nasa')),
        array('kas', true, array('kasama', 'kasima', 'kasom', 'kasem', 'kasi', 'kasu', 'kase', 'kasa')),
        array('vas', true, array('vasama', 'vasima', 'vasom', 'vasem', 'vasi', 'vase', 'vasa', 'vasu')),
        array('bas', true, array('basama', 'basima', 'basom', 'basem', 'basi', 'base', 'basu', 'basa')),
        array('as', true, array('astuci', 'astes')),
        array('cin', true, array(
            'cinima', 'cinome', 'cinama', 'cinomu', 'cinoga', 'cinom', 'cinih', 'cinim', 'cinog', 'cinoj', 'cino',
            'cini', 'cinu', 'cine', 'cina',
        )),
        array('astaj', true, array('astajase', 'astajuci', 'astajes')),
        array('istaj', true, array('istajase', 'istajuci', 'istajes')),
        array('ostaj', true, array('ostajase', 'ostajuci', 'ostajes')),
        array('asta', true, array('astadose', 'astades', 'astanes', 'astavsi')),
        array('ista', true, array('istadose', 'istades', 'istanes', 'istavsi')),
        array('osta', true, array('ostadose', 'ostades', 'ostanes', 'ostavsi')),
        array('ava', true, array('avajuci', 'avase', 'avas')),
        array('eva', true, array('evajuci', 'evase', 'evas')),
        array('iva', true, array('ivajuci', 'ivase', 'ivas')),
        array('uva', true, array('uvajuci', 'uvase', 'uvas')),
        array('ova', true, array('ovase')),
        array('jeti', true, array('jetise', 'jetis')),
        array('inj', true, array('injase', 'injes')),
        array('ist', true, array('istem')),
        array('es', true, array('esama', 'esem', 'esi')),
        array('et', true, array('etavsi', 'etuci', 'etes')),
        array('is', true, array('isama', 'isem', 'isi')),
        array('ir', true, array('irajuci', 'irujuci', 'irujes', 'iravsi', 'irase', 'iras')),
        array('ur', true, array('urajuci', 'urase', 'uras')),
        array('uj', true, array('ujuci', 'ujes')),
        array('ni', true, array('nivsi', 'nis')),
        array('sn', true, array('snega', 'snemu', 'snem', 'sneg')),
        array('ta', true, array('tavsi', 'tas')),
        array('a', true, array('ajuci', 'avsi', 'ase', 'as')),
        array('i', true, array('ijes', 'ivsi', 'ieci', 'is')),
        array('e', true, array('es')),
        array('n', true, array('nuvsi', 'nuci', 'nes')),
    );

    /**
     * Step_3: groups of suffixes with their replacement (always deleted)
     * @var array<int, array{string, bool, string[]}>
     */
    private static $step3Groups = array(
        array('', false, array(
            'enom', 'enoj', 'enog', 'enim', 'enih', 'anoj', 'anog', 'anim', 'anih', 'ost', 'eno', 'eni', 'oga', 'ima',
            'enu', 'ena', 'ama', 'ano', 'ani', 'om', 'og', 'u', 'o', 'i', 'e', 'a',
        )),
    );

    /**
     * For each step, its suffixes with their replacement and no_diacritics condition
     * @var array<string, array<string, array{string, bool}>>
     */
    private $suffixes = array();

    /**
     * For each step, the distinct byte lengths of its suffixes, longest first
     * @var array<string, int[]>
     */
    private $suffixLengths = array();

    public function __construct()
    {
        parent::__construct();

        foreach (array('step1' => self::$step1Groups, 'step2' => self::$step2Groups, 'step3' => self::$step3Groups) as $step => $groups) {
            $suffixes = array();
            $lengths = array();
            foreach ($groups as $group) {
                foreach ($group[2] as $suffix) {
                    $suffixes[$suffix] = array($group[0], $group[1]);
                    $lengths[strlen($suffix)] = true;
                }
            }
            $lengths = array_keys($lengths);
            rsort($lengths);
            $this->suffixes[$step] = $suffixes;
            $this->suffixLengths[$step] = $lengths;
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

        $this->cyrToLat();
        $this->prelude();

        // mark_regions
        $noDiacritics = $this->noDiacritics();
        $p1 = $this->p1();

        // backwards ( do Step_1  do (Step_2 or Step_3) )
        $this->step1($noDiacritics);
        if (!$this->step2($p1, $noDiacritics)) {
            $this->step3($p1);
        }

        return $this->word;
    }

    /**
     * cyr_to_lat
     * Replace every Serbian Cyrillic letter by its Latin transliteration
     * (љ becomes lj, њ becomes nj, џ becomes dž).
     */
    private function cyrToLat()
    {
        $this->word = strtr($this->word, self::$cyrillicToLatin);
    }

    /**
     * prelude
     * do repeat goto ( ca ['ije'] ca <- 'e' )
     * do repeat goto ( ca ['je'] ca <- 'e' )
     * do repeat goto ( ['dj'] <- 'đ' )
     */
    private function prelude()
    {
        $this->word = (string) preg_replace('/(?<=['.self::CA.'])ije(?=['.self::CA.'])/u', 'e', $this->word);
        $this->word = (string) preg_replace('/(?<=['.self::CA.'])je(?=['.self::CA.'])/u', 'e', $this->word);
        $this->word = str_replace('dj', "\u{0111}", $this->word);
    }

    /**
     * mark_regions (no_diacritics)
     * set no_diacritics, do ( gopast sa unset no_diacritics )
     *
     * @return bool true if the word has no letter with diacritics (č, ć, ž, š, đ)
     */
    private function noDiacritics()
    {
        return preg_match('/['.self::SA.']/u', $this->word) !== 1;
    }

    /**
     * mark_regions (p1)
     * $p1 = limit
     * do ( gopast v setmark p1  ($p1 < 2) ( gopast non-v setmark p1 ) )
     * do ( gopast 'r'  $(cursor >= 2) or (gopast non-rg)  $(p1 - cursor > 1) setmark p1 )
     *
     * As in the Snowball reference, the positions are byte offsets in the UTF-8 string.
     *
     * @return int
     */
    private function p1()
    {
        $length = strlen($this->word);
        $p1 = $length;

        // gopast v setmark p1
        $vowel = strcspn($this->word, $this->plainVowels);
        if ($vowel < $length) {
            $p1 = $vowel + 1;

            // ($p1 < 2) ( gopast non-v setmark p1 )
            if ($p1 < 2) {
                $consonant = $p1 + strspn($this->word, $this->plainVowels, $p1);
                if ($consonant < $length) {
                    $p1 = $consonant + $this->letterLength($consonant);
                }
            }
        }

        // gopast 'r'
        $r = strpos($this->word, 'r');
        if ($r === false) {
            return $p1;
        }
        $cursor = $r + 1;

        // $(cursor >= 2) or (gopast non-rg)
        if ($cursor < 2) {
            $other = $cursor + strspn($this->word, 'r', $cursor);
            if ($other >= $length) {
                return $p1;
            }
            $cursor = $other + $this->letterLength($other);
        }

        // $(p1 - cursor > 1) setmark p1
        if ($p1 - $cursor > 1) {
            $p1 = $cursor;
        }

        return $p1;
    }

    /**
     * Step_1
     * [substring] among ( ... )
     * Search for the longest suffix of $step1Groups and replace it, if the condition
     * (no_diacritics) holds.
     *
     * @param bool $noDiacritics
     */
    private function step1($noDiacritics)
    {
        $this->replaceSuffix('step1', 0, $noDiacritics);
    }

    /**
     * Step_2
     * [substring] R1 among ( ... )
     * Search for the longest suffix of $step2Groups and, if it is in R1 and the condition
     * (no_diacritics) holds, replace it.
     *
     * @param int $p1
     * @param bool $noDiacritics
     * @return bool
     */
    private function step2($p1, $noDiacritics)
    {
        return $this->replaceSuffix('step2', $p1, $noDiacritics);
    }

    /**
     * Step_3
     * [substring] R1 among ( 'enom' ... 'a' (<-'') )
     * Search for the longest suffix of $step3Groups and delete it if in R1.
     *
     * @param int $p1
     */
    private function step3($p1)
    {
        $this->replaceSuffix('step3', $p1, false);
    }

    /**
     * Searches the longest suffix of the step and replaces it if it starts at byte offset $p1
     * or later and its condition holds.
     * Fails (without changing anything) if no suffix is found or a condition does not hold:
     * a shorter suffix is not tried.
     *
     * @param string $step
     * @param int $p1
     * @param bool $noDiacritics
     * @return bool
     */
    private function replaceSuffix($step, $p1, $noDiacritics)
    {
        $length = strlen($this->word);

        foreach ($this->suffixLengths[$step] as $suffixLength) {
            if ($suffixLength > $length) {
                continue;
            }
            $suffix = substr($this->word, -$suffixLength);
            if (!isset($this->suffixes[$step][$suffix])) {
                continue;
            }

            list($replacement, $requiresNoDiacritics) = $this->suffixes[$step][$suffix];
            $position = $length - $suffixLength;
            if ($position < $p1 || ($requiresNoDiacritics && !$noDiacritics)) {
                return false;
            }

            $this->word = substr($this->word, 0, $position).$replacement;

            return true;
        }

        return false;
    }

    /**
     * Byte length of the UTF-8 letter starting at byte offset $offset
     *
     * @param int $offset
     * @return int
     */
    private function letterLength($offset)
    {
        return strlen(mb_substr(substr($this->word, $offset, 4), 0, 1, 'UTF-8'));
    }
}
