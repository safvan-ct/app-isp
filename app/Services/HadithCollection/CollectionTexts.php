<?php
namespace App\Services\HadithCollection;

/**
 * Names, writers and descriptions that the sources do not have, keyed by collection slug.
 * The import only fills empty fields with them, so they never replace a source or an edit by staff.
 */
class CollectionTexts
{
    /** @return array<string, array{name:string, writer?:string, description?:string}> By language */
    public static function for(string $slug): array
    {
        return self::TEXTS[self::SAME_AS[$slug] ?? $slug] ?? [];
    }

    /** Slugs that a source uses for a collection that is in TEXTS under another slug. */
    private const SAME_AS = [
        // sunnah.com
        'bukhari'         => 'sahih-bukhari',
        'muslim'          => 'sahih-muslim',
        'nasai'           => 'sunan-nasai',
        'abudawud'        => 'abu-dawood',
        'tirmidhi'        => 'al-tirmidhi',
        'ibnmajah'        => 'ibn-e-majah',
        'malik'           => 'muwatta-malik',
        'ahmad'           => 'musnad-ahmad-ibn-hanbal',
        'darimi'          => 'sunan-al-darimi',
        'riyadussalihin'  => 'riyad-as-salihin',
        'adab'            => 'al-adab-al-mufrad',
        'bulugh'          => 'bulugh-al-maram',
        'shamail'         => 'shamail-muhammadiyah',
        'nawawi40'        => 'the-forty-hadith-of-imam-nawawi',
        'qudsi40'         => 'the-forty-hadith-qudsi',
        'shahwaliullah40' => 'the-forty-hadith-of-shah-waliullah',
        // hadithapi.com
        'musnad-ahmad'    => 'musnad-ahmad-ibn-hanbal',
    ];

    private const TEXTS = [
        // hadithapi.com
        'sahih-bukhari' => [
            'en' => [
                'name' => 'Sahih al-Bukhari',
                'writer' => 'Muhammad ibn Ismail al Bukhari (194-256 AH)',
                'description' => 'The most authentic book after the Quran, arranged by legal & theological topics.',
            ],
            'ar' => [
                'name' => 'صحيح البخاري',
                'writer' => 'محمد بن إسماعيل البخاري (194-256 هـ)',
            ],
            'ml' => [
                'name' => 'സ്വഹീഹ് അൽ-ബുഖാരി',
                'writer' => 'മുഹമ്മദ് ബിൻ ഇസ്മായിൽ അൽ ബുഖാരി (194-256 ഹി)',
            ],
        ],
        'sahih-muslim' => [
            'en' => [
                'name' => 'Sahih Muslim',
                'writer' => 'Muslim ibn al-Hajjaj al-Naysaburi (204-261 AH)',
                'description' => 'Renowned for its rigorous thematic organization and preservation of narration variants.',
            ],
            'ar' => [
                'name' => 'صحيح مسلم',
                'writer' => 'مسلم بن الحجاج النيسابوري (204-261 هـ)',
            ],
            'ml' => [
                'name' => 'സഹീഹ് മുസ്ലിം',
                'writer' => 'മുസ്ലീം ഇബ്നു അൽ-ഹജ്ജാജ് അൽ-നൈസബൂരി (204-261 ഹി)',
            ],
        ],
        'al-tirmidhi' => [
            'en' => [
                'name' => 'Jami Al-Tirmidhi',
                'writer' => 'Abu Isa Muhammad ibn Isa al-Tirmidhi (209-279 AH)',
                'description' => 'Renowned for grading Hadith gradations (Sahih, Hasan, Da\'if) and noting jurisprudential differences.',
            ],
            'ar' => [
                'name' => 'جامع الترمذي',
                'writer' => 'أبو عيسى محمد بن عيسى الترمذي (209-279 هـ)',
            ],
            'ml' => [
                'name' => 'ജാമി അൽ-തിർമിധി',
                'writer' => 'അബു ഈസാ മുഹമ്മദ് ഇബ്‌നു ഈസാ അൽ-തിർമിദി (209-279 ഹി)',
            ],
        ],
        'abu-dawood' => [
            'en' => [
                'name' => 'Sunan Abu Dawood',
                'writer' => 'Abu Dawud Sulayman ibn al-Ash\'ath al-Sijistani (202-275 AH)',
                'description' => 'Centered heavily upon legal rulings (Ahkam) and legislative traditions.',
            ],
            'ar' => [
                'name' => 'سنن أبو داود',
                'writer' => 'أبو داود سليمان بن الأشعث السجستاني (202-275 هـ)',
            ],
            'ml' => [
                'name' => 'സുനാൻ അബു ദാവൂദ്',
                'writer' => 'അബു ദാവൂദ് സുലൈമാൻ ഇബ്നു അൽ-അശ്അത്ത് അൽ-സിജിസ്ഥാനി (202-275 ഹി)',
            ],
        ],
        'ibn-e-majah' => [
            'en' => [
                'name' => 'Sunan Ibn Majah',
                'writer' => 'Muhammad ibn Yazīd Ibn Majah (209-273 AH)',
                'description' => 'Features clear legal structure with numerous unique narrations (Zawa\'id).',
            ],
            'ar' => [
                'name' => 'سنن ابن ماجه',
                'writer' => 'محمد بن يزيد بن ماجه (209-273 هـ)',
            ],
            'ml' => [
                'name' => 'സുനാൻ ഇബ്‍ൻ മാജഹ്',
                'writer' => 'മുഹമ്മദ് ബിൻ യസീദ് ഇബ്ന്‍ മാജഹ് (209-273 ഹി)',
            ],
        ],
        'sunan-nasai' => [
            'en' => [
                'name' => 'Sunan an-Nasa\'i',
                'writer' => 'Ahmad ibn Shu\'ayb al-Nasa\'i (214-303 AH)',
                'description' => 'Distinguished by strict authentication criteria second only to the two Sahihs.',
            ],
            'ar' => [
                'name' => 'سنن النسائي',
                'writer' => 'أحمد بن شعيب النسائي (214-303 هـ)',
            ],
            'ml' => [
                'name' => 'സുനാൻ അൽ-നസാഈ',
                'writer' => 'അഹ്മദ് ഇബ്നു ശുഐബ് അൽ-നസാഇ (214-303 ഹി)',
            ],
        ],
        'mishkat' => [
            'en' => [
                'name' => 'Mishkat al-Masabih',
                'writer' => 'Muhammad ibn Abdallah al-Khatib al-Tabrizi (d. 741 AH)',
                'description' => 'Mishkat al-Masabih is a comprehensive hadith collection that brings together narrations on faith, worship, manners, virtues, and various aspects of Islamic life, organized thematically.',
            ],
            'ar' => [
                'name' => 'مشکاة المصابیح',
                'writer' => 'محمد بن عبد الله الخطيب التبريزي (d. 741 هـ)',
            ],
            'ml' => [
                'name' => 'മിഷ്കാത്ത് അൽ-മസാബിഹ്',
                'writer' => 'മുഹമ്മദ് ഇബ്ൻ അബ്ദല്ല അൽ ഖത്തീബ് അൽ തബ്രിസി (d. 741 AH)',
            ],
        ],
        // database/hadees
        'muwatta-malik' => [
            'en' => [
                'name' => 'The Muwaṭṭa',
                'writer' => 'Imam Malik ibn Anas (93-179 AH)',
                'description' => 'Islamic jurisprudence, worship, transactions, manners, and Prophetic traditions.',
            ],
            'ar' => [
                'name' => 'المواطأ',
                'writer' => 'مالك بن أنس (93-179 هـ)',
            ],
            'ml' => [
                'name' => 'അൽ-മുവത്ത',
                'writer' => 'മാലിക് ഇബ്നു അനസ് (93-179 ഹി)',
            ],
        ],
        'musnad-ahmad-ibn-hanbal' => [
            'en' => [
                'name' => 'Musnad Ahmad ibn Hanbal',
                'writer' => 'Ahmad ibn Muhammad ibn Hanbal (164-241 AH)',
                'description' => 'Hadith collection arranged primarily according to the Companion narrator, rather than by fiqh subject.',
            ],
            'ar' => [
                'name' => 'مُسْنَد أَحْمَد بْن حَنْبَل',
                'writer' => 'اَحْمَد بْن مُحَمَّد بْن حَنْبَل (164-241 هـ)',
            ],
            'ml' => [
                'name' => 'മുസ്നാദ് അഹ്മദ് ഇബ്ന് ഹന്ബൽ',
                'writer' => 'അഹ്മദ് ഇബ്നു മുഹമ്മദ് ഇബ്ന് ഹന്ബൽ (164-241 ഹി)',
            ],
        ],
        'sunan-al-darimi' => [
            'en' => [
                'name' => 'Sunan al-Darimi',
                'writer' => 'Abdullah ibn Abd al-Rahman al-Darimi (181-255 AH)',
                'description' => 'A major hadith collection arranged by subject, covering jurisprudence, worship, manners, and other aspects of the Sunnah.',
            ],
            'ar' => [
                'name' => 'سنن الدارمي',
                'writer' => 'عبد الله بن عبد الرحمن الدارمي (181-255 هـ)',
            ],
            'ml' => [
                'name' => 'സുനാൻ അൽ-ദാരിമി',
                'writer' => 'അബ്ദുള്ളാ ഇബ്നു അബ്ദുൽ റഹ്മാൻ അൽ-ദാരിമി (181-255 ഹി)',
            ],
        ],
        'riyad-as-salihin' => [
            'en' => [
                'name' => 'Riyad as-Salihin',
                'writer' => 'Yahya ibn Sharaf al-Nawawi (631-676 AH)',
                'description' => 'Focusing on worship, manners, ethics, spirituality, and righteous conduct',
            ],
            'ar' => [
                'name' => 'رياض الصالحين',
                'writer' => 'يحيى بن شرف النواوي (631-676 هـ)',
            ],
            'ml' => [
                'name' => 'റിയാദ് അസ്-സാലിഹിൻ',
                'writer' => 'യഹ്യ ഇബ്നു ഷാറഫ് അൽ-നവവി (631-676 ഹി)',
            ],
        ],
        'al-adab-al-mufrad' => [
            'en' => [
                'name' => 'Al-Adab Al-Mufrad',
                'writer' => 'Imam Muhammad ibn Ismail al-Bukhari (194-256 AH)',
                'description' => 'Imam al-Bukhari\'s collection on manners and character, covering family, neighbours, guests and daily conduct.',
            ],
            'ar' => [
                'name' => 'الأدب المفرد',
                'writer' => 'محمد بن إسماعيل البخاري (194-256 هـ)',
            ],
            'ml' => [
                'name' => 'അൽ-അദബുൽ മുഫ്റദ്',
                'writer' => 'മുഹമ്മദ് ഇബ്നു ഇസ്മാഈൽ അൽ-ബുഖാരി (194-256 ഹി)',
            ],
        ],
        'bulugh-al-maram' => [
            'en' => [
                'name' => 'Bulugh al-Maram',
                'writer' => 'Ibn Hajar al-Asqalani (773-852 AH)',
                'description' => 'Hadiths on which the rulings of Islamic jurisprudence are based, arranged by legal topic.',
            ],
            'ar' => [
                'name' => 'بلوغ المرام',
                'writer' => 'ابن حجر العسقلاني (773-852 هـ)',
            ],
            'ml' => [
                'name' => 'ബുലൂഗുൽ മറാം',
                'writer' => 'ഇബ്നു ഹജർ അൽ-അസ്ഖലാനി (773-852 ഹി)',
            ],
        ],
        'shamail-muhammadiyah' => [
            'en' => [
                'name' => 'Shama\'il Muhammadiyah',
                'writer' => 'Imam al-Tirmidhi (209-279 AH)',
                'description' => 'Descriptions of the appearance, character and daily life of the Prophet Muhammad (ﷺ).',
            ],
            'ar' => [
                'name' => 'الشمائل المحمدية',
                'writer' => 'محمد بن عيسى الترمذي (209-279 هـ)',
            ],
            'ml' => [
                'name' => 'ശമാഇലുൽ മുഹമ്മദിയ്യ',
                'writer' => 'ഇമാം തിർമിദി (209-279 ഹി)',
            ],
        ],
        'the-forty-hadith-of-imam-nawawi' => [
            'en' => [
                'name' => 'The Forty Hadith of Imam Nawawi',
                'writer' => 'Imam Yahya ibn Sharaf al-Nawawi (631-676 AH)',
                'description' => 'Forty-two short hadiths that cover the foundations of Islam.',
            ],
            'ar' => [
                'name' => 'الأربعون النووية',
                'writer' => 'يحيى بن شرف النووي (631-676 هـ)',
            ],
            'ml' => [
                'name' => 'ഇമാം നവവിയുടെ നാൽപത് ഹദീസുകൾ',
                'writer' => 'യഹ്‌യ ഇബ്നു ശറഫ് അൻ-നവവി (631-676 ഹി)',
            ],
        ],
        'the-forty-hadith-qudsi' => [
            'en' => [
                'name' => 'The Forty Hadith Qudsi',
                'description' => 'Forty hadiths in which the Prophet Muhammad (ﷺ) relates the words of Allah.',
            ],
            'ar' => [
                'name' => 'الأربعون القدسية',
            ],
            'ml' => [
                'name' => 'നാൽപത് ഖുദ്സി ഹദീസുകൾ',
            ],
        ],
        'the-forty-hadith-of-shah-waliullah' => [
            'en' => [
                'name' => 'The Forty Hadith of Shah Waliullah',
                'writer' => 'Shah Waliullah Dehlawi (1114-1176 AH)',
                'description' => 'Forty brief hadiths selected by Shah Waliullah of Delhi.',
            ],
            'ar' => [
                'name' => 'أربعون ولي الله الدهلوي',
                'writer' => 'الشاه ولي الله الدهلوي (1114-1176 هـ)',
            ],
            'ml' => [
                'name' => 'ശാഹ് വലിയ്യുല്ലയുടെ നാൽപത് ഹദീസുകൾ',
                'writer' => 'ശാഹ് വലിയ്യുല്ലാഹ് അദ്ദഹ്‌ലവി (1114-1176 ഹി)',
            ],
        ],
    ];
}
