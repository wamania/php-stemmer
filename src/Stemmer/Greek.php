<?php

namespace Wamania\Snowball\Stemmer;

/**
 * Greek stemmer.
 *
 * Port of the Snowball greek stemming algorithm (Snowball 3.1.0,
 * https://snowballstem.org/), based on Georgios Ntais, "Development of a Stemmer
 * for the Greek Language" (2006) and Spyridon Saroukos, "Enhancing a Greek
 * language stemmer" (2008).
 *
 * The Snowball algorithms are licensed under the BSD 3-Clause license, see NOTICE.
 */
class Greek extends Stem
{
    /**
     * define v 'αεηιουω'
     */
    protected static $vowels = array('α', 'ε', 'η', 'ι', 'ο', 'υ', 'ω');

    /**
     * define v2 'αεηιοω'
     * @var array<string, bool>
     */
    private static $v2 = array('α' => true, 'ε' => true, 'η' => true, 'ι' => true, 'ο' => true, 'ω' => true);

    /**
     * tolower: uppercase letters, letters with tonos or dialytika and the final sigma are
     * replaced by the plain lowercase letter
     * @var array<string, string>
     */
    private static $toLower = array(
        "\u{0391}" => 'α', // Alpha
        "\u{0392}" => 'β', // Beta
        "\u{0393}" => 'γ', // Gamma
        "\u{0394}" => 'δ', // Delta
        "\u{0395}" => 'ε', // Epsilon
        "\u{0396}" => 'ζ', // Zeta
        "\u{0397}" => 'η', // Eta
        "\u{0398}" => 'θ', // Theta
        "\u{0399}" => 'ι', // Iota
        "\u{039A}" => 'κ', // Kappa
        "\u{039B}" => 'λ', // Lambda
        "\u{039C}" => 'μ', // Mu
        "\u{039D}" => 'ν', // Nu
        "\u{039E}" => 'ξ', // Xi
        "\u{039F}" => 'ο', // Omicron
        "\u{03A0}" => 'π', // Pi
        "\u{03A1}" => 'ρ', // Rho
        "\u{03A3}" => 'σ', // Sigma
        "\u{03A4}" => 'τ', // Tau
        "\u{03A5}" => 'υ', // Upsilon
        "\u{03A6}" => 'φ', // Phi
        "\u{03A7}" => 'χ', // Chi
        "\u{03A8}" => 'ψ', // Psi
        "\u{03A9}" => 'ω', // Omega
        "\u{03AA}" => 'ι', // Iota with dialytika
        "\u{03AB}" => 'υ', // Upsilon with dialytika
        "\u{03AC}" => 'α', // alpha with tonos
        "\u{03AD}" => 'ε', // epsilon with tonos
        "\u{03AE}" => 'η', // eta with tonos
        "\u{03AF}" => 'ι', // iota with tonos
        "\u{03CC}" => 'ο', // omicron with tonos
        "\u{03CD}" => 'υ', // upsilon with tonos
        "\u{03CE}" => 'ω', // omega with tonos
        // the Snowball algorithm replaces the iota with dialytika (and tonos) by eta, not iota
        "\u{0390}" => 'η', // iota with dialytika and tonos
        "\u{03B0}" => 'υ', // upsilon with dialytika and tonos
        "\u{03CA}" => 'η', // iota with dialytika
        "\u{03CB}" => 'υ', // upsilon with dialytika
        "\u{0386}" => 'α', // Alpha with tonos
        "\u{0388}" => 'ε', // Epsilon with tonos
        "\u{0389}" => 'η', // Eta with tonos
        "\u{038A}" => 'ι', // Iota with tonos
        "\u{038C}" => 'ο', // Omicron with tonos
        "\u{038E}" => 'υ', // Upsilon with tonos
        "\u{038F}" => 'ω', // Omega with tonos
        "\u{03C2}" => 'σ', // sigma final
    );

    /**
     * step_1: suffixes and their replacement
     * @var array<string, string>
     */
    private static $step1 = array(
        'φαγια' => 'φα', 'φαγιου' => 'φα', 'φαγιων' => 'φα',
        'σκαγια' => 'σκα', 'σκαγιου' => 'σκα', 'σκαγιων' => 'σκα',
        'ολογιου' => 'ολο', 'ολογια' => 'ολο', 'ολογιων' => 'ολο',
        'σογιου' => 'σο', 'σογια' => 'σο', 'σογιων' => 'σο',
        'τατογια' => 'τατο', 'τατογιου' => 'τατο', 'τατογιων' => 'τατο',
        'κρεασ' => 'κρε', 'κρεατοσ' => 'κρε', 'κρεατα' => 'κρε', 'κρεατων' => 'κρε',
        'περασ' => 'περ', 'περατοσ' => 'περ', 'περατη' => 'περ', 'περατα' => 'περ', 'περατων' => 'περ',
        'τερασ' => 'τερ', 'τερατοσ' => 'τερ', 'τερατα' => 'τερ', 'τερατων' => 'τερ',
        'φωσ' => 'φω', 'φωτοσ' => 'φω', 'φωτα' => 'φω', 'φωτων' => 'φω',
        'καθεστωσ' => 'καθεστ', 'καθεστωτοσ' => 'καθεστ', 'καθεστωτα' => 'καθεστ', 'καθεστωτων' => 'καθεστ',
        'γεγονοσ' => 'γεγον', 'γεγονοτοσ' => 'γεγον', 'γεγονοτα' => 'γεγον', 'γεγονοτων' => 'γεγον',
    );

    /**
     * step_s1
     * @var string[]
     */
    private static $stepS1 = array(
        'ιζα', 'ιζεσ', 'ιζε', 'ιζαμε', 'ιζατε', 'ιζαν', 'ιζανε', 'ιζω', 'ιζεισ', 'ιζει',
        'ιζουμε', 'ιζετε', 'ιζουν', 'ιζουνε',
    );

    /**
     * step_s1: remaining words and the string added to them
     * @var array<string, string>
     */
    private static $stepS1Words = array(
        'αναμπα' => 'ι', 'εμπα' => 'ι', 'επα' => 'ι', 'ξαναπα' => 'ι', 'πα' => 'ι', 'περιπα' => 'ι',
        'αθρο' => 'ι', 'συναθρο' => 'ι', 'δανε' => 'ι',
        'μαρκ' => 'ιζ', 'κορν' => 'ιζ', 'αμπαρ' => 'ιζ', 'αρρ' => 'ιζ', 'βαθυρι' => 'ιζ', 'βαρκ' => 'ιζ',
        'β' => 'ιζ', 'βολβορ' => 'ιζ', 'γκρ' => 'ιζ', 'γλυκορ' => 'ιζ', 'γλυκυρ' => 'ιζ', 'ιμπ' => 'ιζ',
        'λ' => 'ιζ', 'λου' => 'ιζ', 'μαρ' => 'ιζ', 'μ' => 'ιζ', 'πρ' => 'ιζ', 'μπρ' => 'ιζ', 'πολυρ' => 'ιζ',
        'π' => 'ιζ', 'ρ' => 'ιζ', 'πιπερορ' => 'ιζ',
    );

    /**
     * step_s2
     * @var string[]
     */
    private static $stepS2 = array('ωθηκα', 'ωθηκεσ', 'ωθηκε', 'ωθηκαμε', 'ωθηκατε', 'ωθηκαν', 'ωθηκανε');

    /**
     * step_s2: remaining words followed by 'ων'
     * @var string[]
     */
    private static $stepS2Words = array('αλ', 'βι', 'εν', 'υψ', 'λι', 'ζω', 'σ', 'χ');

    /**
     * step_s3
     * @var string[]
     */
    private static $stepS3 = array('ισα', 'ισεσ', 'ισε', 'ισαμε', 'ισατε', 'ισαν', 'ισανε');

    /**
     * step_s3: remaining words and the string added to them
     * @var array<string, string>
     */
    private static $stepS3Words = array(
        'αναμπα' => 'ι', 'αθρο' => 'ι', 'εμπα' => 'ι', 'εσε' => 'ι', 'εσωκλε' => 'ι', 'επα' => 'ι',
        'ξαναπα' => 'ι', 'επε' => 'ι', 'περιπα' => 'ι', 'συναθρο' => 'ι', 'δανε' => 'ι', 'κλε' => 'ι',
        'χαρτοπα' => 'ι', 'εξαρχα' => 'ι', 'μετεπε' => 'ι', 'αποκλε' => 'ι', 'απεκλε' => 'ι', 'εκλε' => 'ι',
        'πε' => 'ι',
        'αν' => 'ισ', 'αφ' => 'ισ', 'γε' => 'ισ', 'γιγαντοαφ' => 'ισ', 'γκε' => 'ισ', 'δημοκρατ' => 'ισ',
        'κομ' => 'ισ', 'γκ' => 'ισ', 'μ' => 'ισ', 'π' => 'ισ', 'πουκαμ' => 'ισ', 'ολο' => 'ισ', 'λαρ' => 'ισ',
    );

    /**
     * step_s4
     * @var string[]
     */
    private static $stepS4 = array('ισω', 'ισεισ', 'ισει', 'ισουμε', 'ισετε', 'ισουν', 'ισουνε');

    /**
     * step_s4: remaining words followed by 'ι'
     * @var string[]
     */
    private static $stepS4Words = array(
        'αναμπα', 'εμπα', 'εσε', 'εσωκλε', 'επα', 'ξαναπα', 'επε', 'περιπα', 'αθρο', 'συναθρο', 'δανε',
        'κλε', 'χαρτοπα', 'εξαρχα', 'μετεπε', 'αποκλε', 'απεκλε', 'εκλε', 'πε',
    );

    /**
     * step_s5
     * @var string[]
     */
    private static $stepS5 = array(
        'ιστοσ', 'ιστου', 'ιστο', 'ιστε', 'ιστοι', 'ιστων', 'ιστουσ', 'ιστη', 'ιστησ', 'ιστα', 'ιστεσ',
    );

    /**
     * step_s5: remaining words and the string added to them
     * @var array<string, string>
     */
    private static $stepS5Words = array(
        'δανε' => 'ι', 'συναθρο' => 'ι', 'κλε' => 'ι', 'σε' => 'ι', 'εσωκλε' => 'ι', 'ασε' => 'ι', 'πλε' => 'ι',
        'μ' => 'ιστ', 'π' => 'ιστ', 'απ' => 'ιστ', 'αρ' => 'ιστ', 'ηδ' => 'ιστ', 'κτ' => 'ιστ', 'σκ' => 'ιστ',
        'σχ' => 'ιστ', 'υψ' => 'ιστ', 'φα' => 'ιστ', 'χρ' => 'ιστ', 'χτ' => 'ιστ', 'ακτ' => 'ιστ',
        'αορ' => 'ιστ', 'ασχ' => 'ιστ', 'ατα' => 'ιστ', 'αχν' => 'ιστ', 'αχτ' => 'ιστ', 'γεμ' => 'ιστ',
        'γυρ' => 'ιστ', 'εμπ' => 'ιστ', 'ευπ' => 'ιστ', 'εχθ' => 'ιστ', 'ηφα' => 'ιστ', 'καθ' => 'ιστ',
        'κακ' => 'ιστ', 'κυλ' => 'ιστ', 'λυγ' => 'ιστ', 'μακ' => 'ιστ', 'μεγ' => 'ιστ', 'ταχ' => 'ιστ',
        'φιλ' => 'ιστ', 'χωρ' => 'ιστ',
    );

    /**
     * step_s6
     * @var string[]
     */
    private static $stepS6 = array('ισμο', 'ισμοι', 'ισμοσ', 'ισμου', 'ισμουσ', 'ισμων');

    /**
     * step_s6: remaining words and the string added to them
     * @var array<string, string>
     */
    private static $stepS6Words = array(
        'σε' => 'ισμ', 'μετασε' => 'ισμ', 'μικροσε' => 'ισμ', 'εγκλε' => 'ισμ', 'αποκλε' => 'ισμ',
        'δανε' => 'ι', 'αντιδανε' => 'ι',
    );

    /**
     * step_s6: endings of the remaining word and their replacement
     * @var array<string, string>
     */
    private static $stepS6Endings = array(
        'αγνωστικ' => 'αγνωστ',
        'ατομικ' => 'ατομ',
        'γνωστικ' => 'γνωστ',
        'εθνικ' => 'εθν',
        'εκλεκτικ' => 'εκλεκτ',
        'σκεπτικ' => 'σκεπτ',
        'τοπικ' => 'τοπ',
        'αλεξανδριν' => 'αλεξανδρ',
        'βυζαντιν' => 'βυζαντ',
        'θεατριν' => 'θεατρ',
    );

    /**
     * step_s7
     * @var string[]
     */
    private static $stepS7 = array('αρακι', 'αρακια', 'ουδακι', 'ουδακια');

    /**
     * step_s7: remaining words followed by 'αρακ'
     * @var string[]
     */
    private static $stepS7Words = array('σ', 'χ');

    /**
     * step_s8
     * @var string[]
     */
    private static $stepS8 = array('ακι', 'ακια', 'ιτσα', 'ιτσασ', 'ιτσεσ', 'ιτσων', 'αρακι', 'αρακια');

    /**
     * step_s8: remaining words and the string added to them
     * @var array<string, string>
     */
    private static $stepS8Words = array(
        'βαμβ' => 'ακ', 'βρ' => 'ακ', 'καιμ' => 'ακ', 'κον' => 'ακ', 'κορ' => 'ακ', 'λαβρ' => 'ακ',
        'λουλ' => 'ακ', 'μερ' => 'ακ', 'μουστ' => 'ακ', 'ναγκασ' => 'ακ', 'πλ' => 'ακ', 'ρ' => 'ακ',
        'ρυ' => 'ακ', 'σ' => 'ακ', 'σκ' => 'ακ', 'σοκ' => 'ακ', 'σπαν' => 'ακ', 'τζ' => 'ακ', 'φαρμ' => 'ακ',
        'χ' => 'ακ', 'καπακ' => 'ακ', 'αλισφ' => 'ακ', 'αμβρ' => 'ακ', 'ανθρ' => 'ακ', 'κ' => 'ακ',
        'φυλ' => 'ακ', 'κατραπ' => 'ακ', 'κλιμ' => 'ακ', 'μαλ' => 'ακ', 'σλοβ' => 'ακ', 'φ' => 'ακ',
        'σφ' => 'ακ', 'τσεχοσλοβ' => 'ακ',
        'β' => 'ιτσ', 'βαλ' => 'ιτσ', 'γιαν' => 'ιτσ', 'γλ' => 'ιτσ', 'ζ' => 'ιτσ', 'ηγουμεν' => 'ιτσ',
        'καρδ' => 'ιτσ', 'μακρυν' => 'ιτσ', 'νυφ' => 'ιτσ', 'πατερ' => 'ιτσ', 'π' => 'ιτσ', 'τοσ' => 'ιτσ',
        'τριπολ' => 'ιτσ',
    );

    /**
     * step_s9
     * @var string[]
     */
    private static $stepS9 = array('ιδιο', 'ιδια', 'ιδιων');

    /**
     * step_s9: remaining words followed by 'ιδ'
     * @var string[]
     */
    private static $stepS9Words = array('αιφν', 'ιρ', 'ολο', 'ψαλ');

    /**
     * step_s9: endings of the remaining word followed by 'ιδ'
     * @var string[]
     */
    private static $stepS9Endings = array('ε', 'παιχν');

    /**
     * step_s10
     * @var string[]
     */
    private static $stepS10 = array('ισκοσ', 'ισκου', 'ισκο', 'ισκε');

    /**
     * step_s10: remaining words followed by 'ισκ'
     * @var string[]
     */
    private static $stepS10Words = array('δ', 'ιβ', 'μην', 'ρ', 'φραγκ', 'λυκ', 'οβελ');

    /**
     * step_2a: endings of the remaining word not followed by 'αδ'
     * @var string[]
     */
    private static $step2aEndings = array('οκ', 'μαμ', 'μαν', 'μπαμπ', 'πατερ', 'γιαγι', 'νταντ', 'κυρ', 'θει', 'πεθερ');

    /**
     * step_2b: endings of the remaining word followed by 'εδ'
     * @var string[]
     */
    private static $step2bEndings = array('οπ', 'ιπ', 'εμπ', 'υπ', 'γηπ', 'δαπ', 'κρασπ', 'μιλ');

    /**
     * step_2c: endings of the remaining word followed by 'ουδ'
     * @var string[]
     */
    private static $step2cEndings = array(
        'αρκ', 'καλιακ', 'πεταλ', 'λιχ', 'πλεξ', 'σκ', 'σ', 'φλ', 'φρ', 'βελ', 'λουλ', 'χν', 'σπ', 'τραγ', 'φε',
    );

    /**
     * step_2d: remaining words followed by 'ε'
     * @var string[]
     */
    private static $step2dWords = array('θ', 'δ', 'ελ', 'γαλ', 'ν', 'π', 'ιδ', 'παρ');

    /**
     * step_4: remaining words followed by 'ικ'
     * @var string[]
     */
    private static $step4Words = array(
        'αλ', 'αδ', 'ενδ', 'αμαν', 'αμμοχαλ', 'ηθ', 'ανηθ', 'αντιδ', 'φυσ', 'βρωμ', 'γερ', 'εξωδ', 'καλπ',
        'καλλιν', 'καταδ', 'μουλ', 'μπαν', 'μπαγιατ', 'μπολ', 'μποσ', 'νιτ', 'ξικ', 'συνομηλ', 'πετσ',
        'πιτσ', 'πικαντ', 'πλιατσ', 'ποστελν', 'πρωτοδ', 'σερτ', 'συναδ', 'τσαμ', 'υποδ', 'φιλον', 'φυλοδ',
        'χασ',
    );

    /**
     * step_5a
     * @var string[]
     */
    private static $step5a = array('αγαμε', 'ησαμε', 'ουσαμε', 'ηκαμε', 'ηθηκαμε');

    /**
     * step_5a: remaining words followed by 'αμ'
     * @var string[]
     */
    private static $step5aWords = array(
        'αναπ', 'αποθ', 'αποκ', 'αποστ', 'βουβ', 'ξεθ', 'ουλ', 'πεθ', 'πικρ', 'ποτ', 'σιχ', 'χ',
    );

    /**
     * step_5b
     * @var string[]
     */
    private static $step5b = array(
        'αγανε', 'ησανε', 'ουσανε', 'ιοντανε', 'ιοτανε', 'ιουντανε', 'οντανε', 'οτανε', 'ουντανε', 'ηκανε',
        'ηθηκανε',
    );

    /**
     * step_5b: remaining words followed by 'αγαν'
     * @var string[]
     */
    private static $step5bWords = array('τρ', 'τσ');

    /**
     * step_5b: remaining words followed by 'αν'
     * @var string[]
     */
    private static $step5bAneWords = array(
        'βετερ', 'βουλκ', 'βραχμ', 'γ', 'δραδουμ', 'θ', 'καλπουζ', 'καστελ', 'κορμορ', 'λαοπλ', 'μωαμεθ',
        'μ', 'μουσουλμ', 'ν', 'ουλ', 'π', 'πελεκ', 'πλ', 'πολισ', 'πορτολ', 'σαρακατσ', 'σουλτ', 'τσαρλατ',
        'ορφ', 'τσιγγ', 'τσοπ', 'φωτοστεφ', 'χ', 'ψυχοπλ', 'αγ', 'γαλ', 'γερ', 'δεκ', 'διπλ', 'αμερικαν',
        'ουρ', 'πιθ', 'πουριτ', 'σ', 'ζωντ', 'ικ', 'καστ', 'κοπ', 'λιχ', 'λουθηρ', 'μαιντ', 'μελ', 'σιγ',
        'σπ', 'στεγ', 'τραγ', 'τσαγ', 'φ', 'ερ', 'αδαπ', 'αθιγγ', 'αμηχ', 'ανικ', 'ανοργ', 'απηγ', 'απιθ',
        'ατσιγγ', 'βασ', 'βασκ', 'βαθυγαλ', 'βιομηχ', 'βραχυκ', 'διατ', 'διαφ', 'ενοργ', 'θυσ',
        'καπνοβιομηχ', 'καταγαλ', 'κλιβ', 'κοιλαρφ', 'λιβ', 'μεγλοβιομηχ', 'μικροβιομηχ', 'νταβ',
        'ξηροκλιβ', 'ολιγοδαμ', 'ολογαλ', 'πενταρφ', 'περηφ', 'περιτρ', 'πλατ', 'πολυδαπ', 'πολυμηχ',
        'στεφ', 'ταβ', 'τετ', 'υπερηφ', 'υποκοπ', 'χαμηλοδαπ', 'ψηλοταβ',
    );

    /**
     * step_5c: endings of the remaining word followed by 'ετ'
     * @var string[]
     */
    private static $step5cEndings = array(
        'οδ', 'αιρ', 'φορ', 'ταθ', 'διαθ', 'σχ', 'ενδ', 'ευρ', 'τιθ', 'υπερθ', 'ραθ', 'ενθ', 'ροθ', 'σθ',
        'πυρ', 'αιν', 'συνδ', 'συν', 'συνθ', 'χωρ', 'πον', 'βρ', 'καθ', 'ευθ', 'εκθ', 'νετ', 'ρον', 'αρκ',
        'βαρ', 'βολ', 'ωφελ',
    );

    /**
     * step_5c: remaining words followed by 'ετ'
     * @var string[]
     */
    private static $step5cWords = array(
        'αβαρ', 'βεν', 'εναρ', 'αβρ', 'αδ', 'αθ', 'αν', 'απλ', 'βαρον', 'ντρ', 'σκ', 'κοπ', 'μπορ', 'νιφ',
        'παγ', 'παρακαλ', 'σερπ', 'σκελ', 'συρφ', 'τοκ', 'υ', 'δ', 'εμ', 'θαρρ', 'θ',
    );

    /**
     * step_5f: remaining words followed by 'ιεστ' after the removal of 'ιεστε'
     * @var string[]
     */
    private static $step5fIesteWords = array('π', 'απ', 'συμπ', 'ασυμπ', 'ακαταπ', 'αμεταμφ');

    /**
     * step_5f: remaining words followed by 'ιεστ' after the removal of 'εστε'
     * @var string[]
     */
    private static $step5fWords = array('αλ', 'αρ', 'εκτελ', 'ζ', 'μ', 'ξ', 'παρακαλ', 'προ', 'νισ');

    /**
     * step_5g: endings of the remaining word followed by 'ηκ'
     * @var string[]
     */
    private static $step5gEndings = array('σκωλ', 'σκουλ', 'ναρθ', 'σφ', 'οθ', 'πιθ');

    /**
     * step_5g: remaining words followed by 'ηκ'
     * @var string[]
     */
    private static $step5gWords = array('διαθ', 'θ', 'παρακαταθ', 'προσθ', 'συνθ');

    /**
     * step_5h: endings of the remaining word followed by 'ουσ'
     * @var string[]
     */
    private static $step5hEndings = array(
        'ποδαρ', 'βλεπ', 'πανταχ', 'φρυδ', 'μαντιλ', 'μαλλ', 'κυματ', 'λαχ', 'ληγ', 'φαγ', 'ομ', 'πρωτ',
    );

    /**
     * step_5h: remaining words followed by 'ουσ'
     * @var string[]
     */
    private static $step5hWords = array(
        'φαρμακ', 'χαδ', 'αγκ', 'αναρρ', 'βρομ', 'εκλιπ', 'λαμπιδ', 'λεχ', 'μ', 'πατ', 'ρ', 'λ', 'μεδ',
        'μεσαζ', 'υποτειν', 'αμ', 'αιθ', 'ανηκ', 'δεσποζ', 'ενδιαφερ', 'δε', 'δευτερευ', 'καθαρευ', 'πλε',
        'τσα',
    );

    /**
     * step_5i: endings of the remaining word left unchanged
     * @var string[]
     */
    private static $step5iKeptEndings = array('ψοφ', 'ναυλοχ');

    /**
     * step_5i: endings of the remaining word followed by 'αγ'
     * @var string[]
     */
    private static $step5iEndings = array('οφ', 'πελ', 'χορτ', 'λλ', 'σφ', 'ρπ', 'φρ', 'πρ', 'λοχ', 'σμην');

    /**
     * step_5i: remaining words followed by 'αγ'
     * @var string[]
     */
    private static $step5iWords = array(
        'αβαστ', 'πολυφ', 'αδηφ', 'παμφ', 'ρ', 'ασπ', 'αφ', 'αμαλ', 'αμαλλι', 'ανυστ', 'απερ', 'ασπαρ',
        'αχαρ', 'δερβεν', 'δροσοπ', 'ξεφ', 'νεοπ', 'νομοτ', 'ολοπ', 'ομοτ', 'προστ', 'προσωποπ', 'συμπ',
        'συντ', 'τ', 'υποτ', 'χαρ', 'αειπ', 'αιμοστ', 'ανυπ', 'αποτ', 'αρτιπ', 'διατ', 'εν', 'επιτ',
        'κροκαλοπ', 'σιδηροπ', 'λ', 'ναυ', 'ουλαμ', 'ουρ', 'π', 'τρ', 'μ',
    );

    /**
     * step_5j: remaining words followed by 'ησ'
     * @var string[]
     */
    private static $step5jWords = array('ν', 'χερσον', 'δωδεκαν', 'ερημον', 'μεγαλον', 'επταν');

    /**
     * step_5k: remaining words followed by 'ηστ'
     * @var string[]
     */
    private static $step5kWords = array('ασβ', 'σβ', 'αχρ', 'χρ', 'απλ', 'αειμν', 'δυσχρ', 'ευχρ', 'κοινοχρ', 'παλιμψ');

    /**
     * step_5l: remaining words followed by 'ουν'
     * @var string[]
     */
    private static $step5lWords = array('ν', 'ρ', 'σπι', 'στραβομουτσ', 'κακομουτσ', 'εξων');

    /**
     * step_5m: remaining words followed by 'ουμ'
     * @var string[]
     */
    private static $step5mWords = array('παρασουσ', 'φ', 'χ', 'ωριοπλ', 'αζ', 'αλλοσουσ', 'ασουσ');

    /**
     * step_6
     * @var string[]
     */
    private static $step6 = array(
        'α', 'αγατε', 'αγαν', 'αει', 'αμαι', 'αν', 'ασ', 'ασαι', 'αται', 'αω', 'ε', 'ει', 'εισ', 'ειτε',
        'εσαι', 'εσ', 'εται', 'ι', 'ιεμαι', 'ιεμαστε', 'ιεται', 'ιεσαι', 'ιεσαστε', 'ιομασταν', 'ιομουν',
        'ιομουνα', 'ιονταν', 'ιοντουσαν', 'ιοσασταν', 'ιοσαστε', 'ιοσουν', 'ιοσουνα', 'ιοταν', 'ιουμα',
        'ιουμαστε', 'ιουνται', 'ιουνταν', 'η', 'ηδεσ', 'ηδων', 'ηθει', 'ηθεισ', 'ηθειτε', 'ηθηκατε',
        'ηθηκαν', 'ηθουν', 'ηθω', 'ηκατε', 'ηκαν', 'ησ', 'ησαν', 'ησατε', 'ησει', 'ησεσ', 'ησουν', 'ησω',
        'ο', 'οι', 'ομαι', 'ομασταν', 'ομουν', 'ομουνα', 'ονται', 'ονταν', 'οντουσαν', 'οσ', 'οσασταν',
        'οσαστε', 'οσουν', 'οσουνα', 'οταν', 'ου', 'ουμαι', 'ουμαστε', 'ουν', 'ουνται', 'ουνταν', 'ουσ',
        'ουσαν', 'ουσατε', 'υ', 'υσ', 'ω', 'ων',
    );

    /**
     * step_7
     * @var string[]
     */
    private static $step7 = array('εστερ', 'εστατ', 'οτερ', 'οτατ', 'υτερ', 'υτατ', 'ωτερ', 'ωτατ');

    /**
     * Boolean test1: true until a step removes an inflectional suffix, step_6 is only applied
     * while it is set
     * @var bool
     */
    private $test1;

    /**
     * {@inheritdoc}
     */
    public function stem($word)
    {
        if (preg_match('//u', $word) !== 1) {
            return $word;
        }

        $this->word = mb_strtolower($word, 'UTF-8');

        // All routines work backwards from the end of the word: each one only looks at, removes
        // or adds an ending.
        $this->toLower();

        if (!$this->hasMinLength()) {
            return $this->word;
        }

        $this->test1 = true;

        $this->step1();
        $this->stepS1();
        $this->stepS2();
        $this->stepS3();
        $this->stepS4();
        $this->stepS5();
        $this->stepS6();
        $this->stepS7();
        $this->stepS8();
        $this->stepS9();
        $this->stepS10();
        $this->step2a();
        $this->step2b();
        $this->step2c();
        $this->step2d();
        $this->step3();
        $this->step4();
        $this->step5a();
        $this->step5b();
        $this->step5c();
        $this->step5d();
        $this->step5e();
        $this->step5f();
        $this->step5g();
        $this->step5h();
        // step_5j is applied before step_5i
        $this->step5j();
        $this->step5i();
        $this->step5k();
        $this->step5l();
        $this->step5m();
        $this->step6();
        $this->step7();

        return $this->word;
    }

    /**
     * tolower
     * repeat ( [substring] among ( '{A}' (<- '{a}') ... '{ss}' (<- '{s}') '' (next) ) )
     * Every uppercase letter, letter with tonos or dialytika and the final sigma is replaced by
     * the plain lowercase letter.
     */
    private function toLower()
    {
        $this->word = strtr($this->word, self::$toLower);
    }

    /**
     * has_min_length
     * $(len >= 3)
     *
     * @return bool
     */
    private function hasMinLength()
    {
        return mb_strlen($this->word, 'UTF-8') >= 3;
    }

    /**
     * step_1
     * [substring] among (
     *     'φαγια' 'φαγιου' 'φαγιων' (<- 'φα')   ...   'γεγονοσ' 'γεγονοτοσ' 'γεγονοτα' 'γεγονοτων' (<- 'γεγον')
     * )
     * unset test1
     */
    private function step1()
    {
        $suffix = $this->findSuffix(array_keys(self::$step1));
        if ($suffix === null) {
            return;
        }

        $this->replaceSuffix($suffix, self::$step1[$suffix]);
        $this->test1 = false;
    }

    /**
     * step_s1
     * [substring] among ( 'ιζα' 'ιζεσ' ... 'ιζουνε' (
     *     delete
     *     unset test1
     *     ([] substring atlimit among ( 'αναμπα' ... 'δανε' (<- 'ι') 'μαρκ' ... 'πιπερορ' (<- 'ιζ') ))
     * ) )
     */
    private function stepS1()
    {
        if (!$this->removeSuffix(self::$stepS1)) {
            return;
        }

        if (isset(self::$stepS1Words[$this->word])) {
            $this->word .= self::$stepS1Words[$this->word];
        }
    }

    /**
     * step_s2
     * [substring] among ( 'ωθηκα' ... 'ωθηκανε' (
     *     delete
     *     unset test1
     *     [] substring atlimit among ( 'αλ' 'βι' 'εν' 'υψ' 'λι' 'ζω' 'σ' 'χ' (<- 'ων') )
     * ) )
     */
    private function stepS2()
    {
        if (!$this->removeSuffix(self::$stepS2)) {
            return;
        }

        if (in_array($this->word, self::$stepS2Words, true)) {
            $this->word .= 'ων';
        }
    }

    /**
     * step_s3
     * (['ισα'] atlimit <- 'ισ') or
     * [substring] among ( 'ισα' ... 'ισανε' (
     *     delete
     *     unset test1
     *     ([] substring atlimit among ( 'αναμπα' ... 'πε' (<- 'ι') 'αν' ... 'λαρ' (<- 'ισ') ))
     * ) )
     *
     * "or" only applies to the "[" of "[substring]": after 'ισα' has been replaced, the among
     * finds nothing before the cursor (at the beginning of the word), so the step ends there.
     */
    private function stepS3()
    {
        if ($this->word === 'ισα') {
            $this->word = 'ισ';

            return;
        }

        if (!$this->removeSuffix(self::$stepS3)) {
            return;
        }

        if (isset(self::$stepS3Words[$this->word])) {
            $this->word .= self::$stepS3Words[$this->word];
        }
    }

    /**
     * step_s4
     * [substring] among ( 'ισω' ... 'ισουνε' (
     *     delete
     *     unset test1
     *     [] substring atlimit among ( 'αναμπα' ... 'πε' (<- 'ι') )
     * ) )
     */
    private function stepS4()
    {
        if (!$this->removeSuffix(self::$stepS4)) {
            return;
        }

        if (in_array($this->word, self::$stepS4Words, true)) {
            $this->word .= 'ι';
        }
    }

    /**
     * step_s5
     * [substring] among ( 'ιστοσ' ... 'ιστεσ' (
     *     delete
     *     unset test1
     *     ([] substring atlimit among ( 'δανε' ... 'πλε' (<- 'ι') 'μ' ... 'χωρ' (<- 'ιστ') ))
     * ) )
     */
    private function stepS5()
    {
        if (!$this->removeSuffix(self::$stepS5)) {
            return;
        }

        if (isset(self::$stepS5Words[$this->word])) {
            $this->word .= self::$stepS5Words[$this->word];
        }
    }

    /**
     * step_s6
     * [substring] among ( 'ισμο' ... 'ισμων' (
     *     delete
     *     unset test1
     *     ([] substring atlimit among ( 'σε' ... 'αποκλε' (<- 'ισμ') 'δανε' 'αντιδανε' (<- 'ι') )) or
     *     ([substring] among ( 'αγνωστικ' (<- 'αγνωστ') ... 'θεατριν' (<- 'θεατρ') ))
     * ) )
     */
    private function stepS6()
    {
        if (!$this->removeSuffix(self::$stepS6)) {
            return;
        }

        if (isset(self::$stepS6Words[$this->word])) {
            $this->word .= self::$stepS6Words[$this->word];

            return;
        }

        $ending = $this->findSuffix(array_keys(self::$stepS6Endings));
        if ($ending !== null) {
            $this->replaceSuffix($ending, self::$stepS6Endings[$ending]);
        }
    }

    /**
     * step_s7
     * [substring] among ( 'αρακι' 'αρακια' 'ουδακι' 'ουδακια' (
     *     delete
     *     unset test1
     *     [] substring atlimit among ( 'σ' 'χ' (<- 'αρακ') )
     * ) )
     */
    private function stepS7()
    {
        if (!$this->removeSuffix(self::$stepS7)) {
            return;
        }

        if (in_array($this->word, self::$stepS7Words, true)) {
            $this->word .= 'αρακ';
        }
    }

    /**
     * step_s8
     * [substring] among ( 'ακι' 'ακια' 'ιτσα' 'ιτσασ' 'ιτσεσ' 'ιτσων' 'αρακι' 'αρακια' (
     *     delete
     *     unset test1
     *     ([] substring atlimit among ( 'βαμβ' ... 'τσεχοσλοβ' (<- 'ακ') 'β' ... 'τριπολ' (<- 'ιτσ') )) or
     *     ([] 'κορ' <- 'ιτσ')
     * ) )
     */
    private function stepS8()
    {
        if (!$this->removeSuffix(self::$stepS8)) {
            return;
        }

        if (isset(self::$stepS8Words[$this->word])) {
            $this->word .= self::$stepS8Words[$this->word];
        } elseif (str_ends_with($this->word, 'κορ')) {
            $this->word .= 'ιτσ';
        }
    }

    /**
     * step_s9
     * [substring] among ( 'ιδιο' 'ιδια' 'ιδιων' (
     *     delete
     *     unset test1
     *     ([] substring atlimit among ( 'αιφν' 'ιρ' 'ολο' 'ψαλ' (<- 'ιδ') )) or
     *     ([] substring among ( 'ε' 'παιχν' (<- 'ιδ') ))
     * ) )
     */
    private function stepS9()
    {
        if (!$this->removeSuffix(self::$stepS9)) {
            return;
        }

        if (in_array($this->word, self::$stepS9Words, true) || $this->findSuffix(self::$stepS9Endings) !== null) {
            $this->word .= 'ιδ';
        }
    }

    /**
     * step_s10
     * [substring] among ( 'ισκοσ' 'ισκου' 'ισκο' 'ισκε' (
     *     delete
     *     unset test1
     *     [] substring atlimit among ( 'δ' 'ιβ' 'μην' 'ρ' 'φραγκ' 'λυκ' 'οβελ' (<- 'ισκ') )
     * ) )
     */
    private function stepS10()
    {
        if (!$this->removeSuffix(self::$stepS10)) {
            return;
        }

        if (in_array($this->word, self::$stepS10Words, true)) {
            $this->word .= 'ισκ';
        }
    }

    /**
     * step_2a
     * [substring] among ( 'αδεσ' 'αδων' (delete) )
     * not (substring among ( 'οκ' 'μαμ' 'μαν' 'μπαμπ' 'πατερ' 'γιαγι' 'νταντ' 'κυρ' 'θει' 'πεθερ' ))
     * insert 'αδ'
     */
    private function step2a()
    {
        $suffix = $this->findSuffix(array('αδεσ', 'αδων'));
        if ($suffix === null) {
            return;
        }

        $this->deleteSuffix($suffix);
        if ($this->findSuffix(self::$step2aEndings) === null) {
            $this->word .= 'αδ';
        }
    }

    /**
     * step_2b
     * [substring] among ( 'εδεσ' 'εδων' (delete) )
     * [] substring among ( 'οπ' 'ιπ' 'εμπ' 'υπ' 'γηπ' 'δαπ' 'κρασπ' 'μιλ' (<- 'εδ') )
     */
    private function step2b()
    {
        $suffix = $this->findSuffix(array('εδεσ', 'εδων'));
        if ($suffix === null) {
            return;
        }

        $this->deleteSuffix($suffix);
        if ($this->findSuffix(self::$step2bEndings) !== null) {
            $this->word .= 'εδ';
        }
    }

    /**
     * step_2c
     * [substring] among ( 'ουδεσ' 'ουδων' (delete) )
     * [] substring among ( 'αρκ' 'καλιακ' ... 'τραγ' 'φε' (<- 'ουδ') )
     */
    private function step2c()
    {
        $suffix = $this->findSuffix(array('ουδεσ', 'ουδων'));
        if ($suffix === null) {
            return;
        }

        $this->deleteSuffix($suffix);
        if ($this->findSuffix(self::$step2cEndings) !== null) {
            $this->word .= 'ουδ';
        }
    }

    /**
     * step_2d
     * [substring] among ( 'εωσ' 'εων' (delete unset test1) )
     * [] substring atlimit among ( 'θ' 'δ' 'ελ' 'γαλ' 'ν' 'π' 'ιδ' 'παρ' (<- 'ε') )
     */
    private function step2d()
    {
        if (!$this->removeSuffix(array('εωσ', 'εων'))) {
            return;
        }

        if (in_array($this->word, self::$step2dWords, true)) {
            $this->word .= 'ε';
        }
    }

    /**
     * step_3
     * [substring] among ( 'ια' 'ιου' 'ιων' (delete unset test1) )
     * ([] v <- 'ι')
     */
    private function step3()
    {
        if (!$this->removeSuffix(array('ια', 'ιου', 'ιων'))) {
            return;
        }

        if (isset($this->vowelSet[$this->lastLetter()])) {
            $this->word .= 'ι';
        }
    }

    /**
     * step_4
     * [substring] among ( 'ικα' 'ικο' 'ικου' 'ικων' (delete unset test1) )
     * ([] v <- 'ικ') or
     * [] substring atlimit among ( 'αλ' 'αδ' ... 'φυλοδ' 'χασ' (<- 'ικ') )
     *
     * "[]" are two commands and "or" binds tighter than a sequence of commands, so this is
     * "(([] v <- 'ικ') or [) ] substring atlimit among (...)": the among is also checked after
     * 'ικ' has been added behind a vowel (see addAfterAlternative()).
     */
    private function step4()
    {
        if (!$this->removeSuffix(array('ικα', 'ικο', 'ικου', 'ικων'))) {
            return;
        }

        $last = $this->lastLetter();
        $this->addAfterAlternative(isset($this->vowelSet[$last]) ? $last : null, self::$step4Words, 'ικ');
    }

    /**
     * step_5a
     * do (['αγαμε'] atlimit <- 'αγαμ')
     * do ( [substring] among ( 'αγαμε' 'ησαμε' 'ουσαμε' 'ηκαμε' 'ηθηκαμε' (delete unset test1) ) )
     * ['αμε']
     * delete
     * unset test1
     * [] substring atlimit among ( 'αναπ' 'αποθ' ... 'σιχ' 'χ' (<- 'αμ') )
     */
    private function step5a()
    {
        if ($this->word === 'αγαμε') {
            $this->word = 'αγαμ';
        }

        $this->removeSuffix(self::$step5a);

        if (!$this->removeSuffix(array('αμε'))) {
            return;
        }

        if (in_array($this->word, self::$step5aWords, true)) {
            $this->word .= 'αμ';
        }
    }

    /**
     * step_5b
     * do ( [substring] among ( 'αγανε' 'ησανε' ... 'ηθηκανε' (
     *     delete
     *     unset test1
     *     [] substring atlimit among ( 'τρ' 'τσ' (<- 'αγαν') )
     * ) ) )
     * ['ανε']
     * delete
     * unset test1
     * ([] v2 <- 'αν') or
     * [] substring atlimit among ( 'βετερ' 'βουλκ' ... 'χαμηλοδαπ' 'ψηλοταβ' (<- 'αν') )
     *
     * As in step_4, "or" only applies to the "[" of the following "[]", so the among is also
     * checked after 'αν' has been added behind a v2 vowel (see addAfterAlternative()).
     */
    private function step5b()
    {
        if ($this->removeSuffix(self::$step5b) && in_array($this->word, self::$step5bWords, true)) {
            $this->word .= 'αγαν';
        }

        if (!$this->removeSuffix(array('ανε'))) {
            return;
        }

        $last = $this->lastLetter();
        $this->addAfterAlternative(isset(self::$v2[$last]) ? $last : null, self::$step5bAneWords, 'αν');
    }

    /**
     * step_5c
     * do ( [substring] among ( 'ησετε' (delete unset test1) ) )
     * ['ετε']
     * delete
     * unset test1
     * ([] v2 <- 'ετ') or
     * ([] substring among ( 'οδ' 'αιρ' ... 'βολ' 'ωφελ' (<- 'ετ') )) or
     * [] substring atlimit among ( 'αβαρ' 'βεν' ... 'θαρρ' 'θ' (<- 'ετ') )
     *
     * As in step_4, the last "or" only applies to the "[" of the following "[]", so the last
     * among is also checked after 'ετ' has been added behind a v2 vowel or one of the endings
     * (see addAfterAlternative()).
     */
    private function step5c()
    {
        $this->removeSuffix(array('ησετε'));

        if (!$this->removeSuffix(array('ετε'))) {
            return;
        }

        $last = $this->lastLetter();
        $matched = isset(self::$v2[$last]) ? $last : $this->findSuffix(self::$step5cEndings);
        $this->addAfterAlternative($matched, self::$step5cWords, 'ετ');
    }

    /**
     * step_5d
     * [substring] among ( 'οντασ' 'ωντασ' (
     *     delete
     *     unset test1
     *     ([] 'αρχ' atlimit <- 'οντ') or
     *     ([] 'κρε' <- 'ωντ')
     * ) )
     */
    private function step5d()
    {
        if (!$this->removeSuffix(array('οντασ', 'ωντασ'))) {
            return;
        }

        if ($this->word === 'αρχ') {
            $this->word .= 'οντ';
        } elseif (str_ends_with($this->word, 'κρε')) {
            $this->word .= 'ωντ';
        }
    }

    /**
     * step_5e
     * [substring] among ( 'ομαστε' 'ιομαστε' (
     *     delete
     *     unset test1
     *     ([] 'ον' atlimit <- 'ομαστ')
     * ) )
     */
    private function step5e()
    {
        if (!$this->removeSuffix(array('ομαστε', 'ιομαστε'))) {
            return;
        }

        if ($this->word === 'ον') {
            $this->word .= 'ομαστ';
        }
    }

    /**
     * step_5f
     * do (
     *     ['ιεστε']
     *     delete
     *     unset test1
     *     [] substring atlimit among ( 'π' 'απ' 'συμπ' 'ασυμπ' 'ακαταπ' 'αμεταμφ' (<- 'ιεστ') )
     * )
     * ['εστε']
     * delete
     * unset test1
     * [] substring atlimit among ( 'αλ' 'αρ' 'εκτελ' 'ζ' 'μ' 'ξ' 'παρακαλ' 'προ' 'νισ' (<- 'ιεστ') )
     */
    private function step5f()
    {
        if ($this->removeSuffix(array('ιεστε')) && in_array($this->word, self::$step5fIesteWords, true)) {
            $this->word .= 'ιεστ';
        }

        if (!$this->removeSuffix(array('εστε'))) {
            return;
        }

        if (in_array($this->word, self::$step5fWords, true)) {
            $this->word .= 'ιεστ';
        }
    }

    /**
     * step_5g
     * do ( [substring] among ( 'ηθηκα' 'ηθηκεσ' 'ηθηκε' (delete unset test1) ) )
     * [substring] among ( 'ηκα' 'ηκεσ' 'ηκε' (
     *     delete
     *     unset test1
     *     ([] substring among ( 'σκωλ' 'σκουλ' 'ναρθ' 'σφ' 'οθ' 'πιθ' (<- 'ηκ') )) or
     *     ([] substring atlimit among ( 'διαθ' 'θ' 'παρακαταθ' 'προσθ' 'συνθ' (<- 'ηκ') ))
     * ) )
     */
    private function step5g()
    {
        $this->removeSuffix(array('ηθηκα', 'ηθηκεσ', 'ηθηκε'));

        if (!$this->removeSuffix(array('ηκα', 'ηκεσ', 'ηκε'))) {
            return;
        }

        if ($this->findSuffix(self::$step5gEndings) !== null || in_array($this->word, self::$step5gWords, true)) {
            $this->word .= 'ηκ';
        }
    }

    /**
     * step_5h
     * [substring] among ( 'ουσα' 'ουσεσ' 'ουσε' (
     *     delete
     *     unset test1
     *     ([] substring among ( 'ποδαρ' 'βλεπ' ... 'ομ' 'πρωτ' (<- 'ουσ') )) or
     *     ([] substring atlimit among ( 'φαρμακ' 'χαδ' ... 'πλε' 'τσα' (<- 'ουσ') ))
     * ) )
     */
    private function step5h()
    {
        if (!$this->removeSuffix(array('ουσα', 'ουσεσ', 'ουσε'))) {
            return;
        }

        if ($this->findSuffix(self::$step5hEndings) !== null || in_array($this->word, self::$step5hWords, true)) {
            $this->word .= 'ουσ';
        }
    }

    /**
     * step_5i
     * [substring] among ( 'αγα' 'αγεσ' 'αγε' (
     *     delete
     *     unset test1
     *     ([] 'κολλ' <- 'αγ') or (
     *         ([] substring among ( 'ψοφ' 'ναυλοχ' () 'οφ' 'πελ' ... 'λοχ' 'σμην' (<- 'αγ') )) or
     *         ([] substring atlimit among ( 'αβαστ' 'πολυφ' ... 'τρ' 'μ' (<- 'αγ') ))
     *     )
     * ) )
     */
    private function step5i()
    {
        if (!$this->removeSuffix(array('αγα', 'αγεσ', 'αγε'))) {
            return;
        }

        if (str_ends_with($this->word, 'κολλ')) {
            $this->word .= 'αγ';

            return;
        }

        // the longest ending wins: 'ψοφ' and 'ναυλοχ' (left unchanged) before 'οφ' and 'λοχ'
        $ending = $this->findSuffix(array_merge(self::$step5iKeptEndings, self::$step5iEndings));
        if ($ending !== null) {
            if (!in_array($ending, self::$step5iKeptEndings, true)) {
                $this->word .= 'αγ';
            }

            return;
        }

        if (in_array($this->word, self::$step5iWords, true)) {
            $this->word .= 'αγ';
        }
    }

    /**
     * step_5j
     * [substring] among ( 'ησε' 'ησου' 'ησα' (delete unset test1) )
     * [] substring atlimit among ( 'ν' 'χερσον' 'δωδεκαν' 'ερημον' 'μεγαλον' 'επταν' (<- 'ησ') )
     */
    private function step5j()
    {
        if (!$this->removeSuffix(array('ησε', 'ησου', 'ησα'))) {
            return;
        }

        if (in_array($this->word, self::$step5jWords, true)) {
            $this->word .= 'ησ';
        }
    }

    /**
     * step_5k
     * [substring] among ( 'ηστε' (delete unset test1) )
     * [] substring atlimit among ( 'ασβ' 'σβ' 'αχρ' 'χρ' 'απλ' 'αειμν' 'δυσχρ' 'ευχρ' 'κοινοχρ' 'παλιμψ' (<- 'ηστ') )
     */
    private function step5k()
    {
        if (!$this->removeSuffix(array('ηστε'))) {
            return;
        }

        if (in_array($this->word, self::$step5kWords, true)) {
            $this->word .= 'ηστ';
        }
    }

    /**
     * step_5l
     * [substring] among ( 'ουνε' 'ησουνε' 'ηθουνε' (delete unset test1) )
     * [] substring atlimit among ( 'ν' 'ρ' 'σπι' 'στραβομουτσ' 'κακομουτσ' 'εξων' (<- 'ουν') )
     */
    private function step5l()
    {
        if (!$this->removeSuffix(array('ουνε', 'ησουνε', 'ηθουνε'))) {
            return;
        }

        if (in_array($this->word, self::$step5lWords, true)) {
            $this->word .= 'ουν';
        }
    }

    /**
     * step_5m
     * [substring] among ( 'ουμε' 'ησουμε' 'ηθουμε' (delete unset test1) )
     * [] substring atlimit among ( 'παρασουσ' 'φ' 'χ' 'ωριοπλ' 'αζ' 'αλλοσουσ' 'ασουσ' (<- 'ουμ') )
     */
    private function step5m()
    {
        if (!$this->removeSuffix(array('ουμε', 'ησουμε', 'ηθουμε'))) {
            return;
        }

        if (in_array($this->word, self::$step5mWords, true)) {
            $this->word .= 'ουμ';
        }
    }

    /**
     * step_6
     * do ( [substring] among ( 'ματα' 'ματων' 'ματοσ' (<- 'μα') ) )
     * test1
     * [substring] among ( 'α' 'αγατε' 'αγαν' ... 'υσ' 'ω' 'ων' (delete) )
     */
    private function step6()
    {
        $suffix = $this->findSuffix(array('ματα', 'ματων', 'ματοσ'));
        if ($suffix !== null) {
            $this->replaceSuffix($suffix, 'μα');
        }

        if (!$this->test1) {
            return;
        }

        $suffix = $this->findSuffix(self::$step6);
        if ($suffix !== null) {
            $this->deleteSuffix($suffix);
        }
    }

    /**
     * step_7
     * [substring] among ( 'εστερ' 'εστατ' 'οτερ' 'οτατ' 'υτερ' 'υτατ' 'ωτερ' 'ωτατ' (delete) )
     */
    private function step7()
    {
        $suffix = $this->findSuffix(self::$step7);
        if ($suffix !== null) {
            $this->deleteSuffix($suffix);
        }
    }

    /**
     * [substring] among ( ... (delete unset test1) )
     * Deletes the longest of the suffixes the word ends with and unsets test1.
     * Returns false (without changing anything) if the word ends with none of them.
     *
     * @param string[] $suffixes
     * @return bool
     */
    private function removeSuffix(array $suffixes)
    {
        $suffix = $this->findSuffix($suffixes);
        if ($suffix === null) {
            return false;
        }

        $this->deleteSuffix($suffix);
        $this->test1 = false;

        return true;
    }

    /**
     * Snowball "substring among": returns the longest of the suffixes the word ends with, or null.
     *
     * @param string[] $suffixes
     * @return string|null
     */
    private function findSuffix(array $suffixes)
    {
        $found = null;
        foreach ($suffixes as $suffix) {
            // byte-wise suffix check is safe for valid UTF-8
            if (($found === null || strlen($suffix) > strlen($found)) && str_ends_with($this->word, $suffix)) {
                $found = $suffix;
            }
        }

        return $found;
    }

    /**
     * "(C) or [" followed by "] substring atlimit among ( ... (<- $string) )", where C looks at
     * the end of the word ($matched: a letter or an ending, null if C fails) and adds $string.
     *
     * If C succeeds, $string is added behind $matched, and the among is checked on the word
     * before $matched: if it is one of $words, $matched and the added $string are replaced
     * by $string. If C fails, $string is added if the word is one of $words.
     *
     * @param string|null $matched
     * @param string[] $words
     * @param string $string
     */
    private function addAfterAlternative($matched, array $words, $string)
    {
        $stem = $this->word;
        if ($matched !== null) {
            $this->word .= $string;
            $stem = substr($stem, 0, strlen($stem) - strlen($matched));
        }

        if (in_array($stem, $words, true)) {
            $this->word = $stem.$string;
        }
    }

    /**
     * @param string $suffix
     */
    private function deleteSuffix($suffix)
    {
        $this->word = substr($this->word, 0, strlen($this->word) - strlen($suffix));
    }

    /**
     * @param string $suffix
     * @param string $replacement
     */
    private function replaceSuffix($suffix, $replacement)
    {
        $this->deleteSuffix($suffix);
        $this->word .= $replacement;
    }

    /**
     * The last letter of the word, or '' for an empty word
     *
     * @return string
     */
    private function lastLetter()
    {
        return mb_substr($this->word, -1, 1, 'UTF-8');
    }
}
