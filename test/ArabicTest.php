<?php
namespace Wamania\Snowball\Tests;

use PHPUnit\Framework\TestCase;
use Wamania\Snowball\Stemmer\Arabic;

class ArabicTest extends TestCase
{
    /**
     * @dataProvider casesProvider
     */
    public function testStem($word, $stem)
    {
        $o = new Arabic();

        $this->assertSame($stem, $o->stem($word));
    }

    public function casesProvider()
    {
        return [
            // Checks1 + Prefix_Step3a_Noun: defined nouns, al-, bi-al-, ka-al-, li-al-
            ['الكتاب', 'كتاب'],
            ['بالكتاب', 'كتاب'],
            ['كالبيت', 'بيت'],
            ['للطالب', 'طالب'],
            // Checks1 counts the letters before Normalize_pre: with its fathas, bi-al- is long enough
            ['بالغ', 'بالغ'],
            ["\u{0628}\u{0627}\u{0644}\u{064E}\u{063A}\u{064E}", 'بالغ'],
            // Prefix_Step3a_Noun needs more than 4 letters for al-
            ['الأب', 'الاب'],
            // nouns: Suffix_Noun_Step2c2 (feminine teh marbuta), Suffix_Noun_Step3 (ya' nisbiya)
            ['مدرسة', 'مدرس'],
            ['العربية', 'عرب'],
            // nouns: Suffix_Noun_Step2b (-at), Suffix_Noun_Step1b followed by Suffix_Noun_Step2a (-in)
            ['المعلمات', 'معلم'],
            ['المعلمين', 'معلم'],
            // Suffix_Noun_Step1b stays removed although no step 2 suffix follows
            ['الرحمن', 'رحم'],
            // Suffix_Noun_Step2a then Suffix_Noun_Step3, and then Prefix_Step3b_Noun
            ['راديو', 'راد'],
            ['بيانو', 'يان'],
            // Suffix_All_alef_maqsura
            ['مستشفى', 'مستشفي'],
            // verbs: Suffix_Verb_Step2b, Suffix_Verb_Step2a
            ['كتبوا', 'كتب'],
            ['كتبتم', 'كتب'],
            ['يكتبون', 'يكتب'],
            ['كتبتما', 'كتب'],
            // verbs: Suffix_Verb_Step1 (repeated), then Suffix_Verb_Step2a or Suffix_Verb_Step2c
            ['كتبنا', 'كتب'],
            ['كتابهم', 'كتاب'],
            ['سيعطيكموها', 'سيعط'],
            ['كتبتموه', 'كتب'],
            ['ضربوه', 'ضرب'],
            // Prefix_Step3_Verb (future sa-) and Prefix_Step4_Verb (-st- becomes ist-)
            ['سيكتبون', 'يكتب'],
            ['ستكتب', 'تكتب'],
            ['سأكتب', 'اكتب'],
            ['يستخدمون', 'استخدم'],
            ['تستخدم', 'استخدم'],
            // Prefix_Step4_Verb starts behind the letter left by Prefix_Step3_Verb
            ['سيستخدم', 'يستخدم'],
            // Prefix_Step2 (fa-, wa-), not before alef
            ['فقال', 'قال'],
            ['وكتب', 'كتب'],
            ['فاكهة', 'فاكه'],
            ['والكتاب', 'والكتاب'],
            // Prefix_Step3b_Noun: bi-, ba- (kept), double beh and kaf
            ['بكتاب', 'كتاب'],
            ['باب', 'باب'],
            ['ككتاب', 'كتاب'],
            // Prefix_Step1, the following steps start behind the replaced letter
            ['أأكل', 'اكل'],
            ['أأفكار', 'اكار'],
            ['أاستخدم', 'اتخدم'],
            // Normalize_pre: diacritics, kasheeda, shaped forms, Lam-Alef ligature, Arabic-Indic digits
            ["\u{0643}\u{064E}\u{062A}\u{064E}\u{0628}\u{064E}", 'كتب'],
            ["\u{0643}\u{062A}\u{0640}\u{0640}\u{0640}\u{0627}\u{0628}", 'كتاب'],
            ["\u{FEDB}\u{FE98}\u{FE8E}\u{FE8F}", 'كتاب'],
            ["\u{0633}\u{FEFC}\u{0645}", 'سلام'],
            ["\u{0662}\u{0660}\u{0662}\u{0664}", '2024'],
            // Normalize_post: final hamza, other hamzas
            ['مبتدأ', 'مبتدء'],
            ['سؤال', 'سوال'],
            ['رئيس', 'رييس'],
            ['إسلام', 'اسلام'],
            // short words are not changed
            ['قال', 'قال'],
        ];
    }

    public function testInvalidUtf8IsReturnedUnchanged()
    {
        $o = new Arabic();

        foreach (array("ab\xffcd", "\xc3\x28", "ABC\xe2\x82", "caf\xe9s") as $word) {
            $this->assertSame($word, $o->stem($word));
        }
    }
}
