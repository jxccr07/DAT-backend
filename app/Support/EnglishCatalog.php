<?php

namespace App\Support;

/**
 * English for the catalog the database stores only in Arabic: plans, colleges, majors, course
 * names (fixed ones and the "<kind> in <topic>" ones the seeder composes), semester names, and
 * people's names (built from fixed name lists). Unknown text is left as it is.
 */
final class EnglishCatalog
{
    /** Whole strings: plans, colleges, majors, programs and the hand-written course names. */
    private const EXACT = [
        // Plans, colleges, majors, programs
        'بكالوريوس' => "Bachelor's",
        'علوم الحاسوب' => 'Computer Science',
        'تقنية المعلومات' => 'Information Technology',
        'القانون' => 'Law',
        'الشريعة' => 'Sharia',
        'الذكاء الاصطناعي' => 'Artificial Intelligence',
        'إدارة الأعمال' => 'Business Administration',
        'الفنون' => 'Arts',
        'الخطة الأكاديمية لعلوم الحاسوب' => 'Computer Science Study Plan',
        'الخطة الأكاديمية لتقنية المعلومات' => 'Information Technology Study Plan',
        'الخطة الأكاديمية للقانون' => 'Law Study Plan',
        'الخطة الأكاديمية للشريعة' => 'Sharia Study Plan',
        'الخطة الأكاديمية للذكاء الاصطناعي' => 'Artificial Intelligence Study Plan',
        'الخطة الأكاديمية لإدارة الأعمال' => 'Business Administration Study Plan',
        'الخطة الأكاديمية للفنون' => 'Arts Study Plan',
        'كلية الحوسبة والمعلوماتية' => 'College of Computing and Informatics',
        'كلية القانون' => 'College of Law',
        'كلية الشريعة وأصول الدين' => 'College of Sharia and Fundamentals of Religion',
        'كلية إدارة الأعمال' => 'College of Business Administration',
        'كلية الفنون والتصميم' => 'College of Arts and Design',

        // Computer Science
        'أساسيات البرمجة بالحاسوب' => 'Fundamentals of Computer Programming',
        'الرياضيات المتقطعة للحوسبة' => 'Discrete Mathematics for Computing',
        'المنطق الرقمي وتنظيم الحاسوب' => 'Digital Logic and Computer Organization',
        'البرمجة كائنية التوجه وتطبيقاتها' => 'Object-Oriented Programming and Applications',
        'هياكل البيانات وتحليلها' => 'Data Structures and Analysis',
        'قواعد البيانات ونمذجة المعلومات' => 'Databases and Information Modeling',
        'أنظمة التشغيل وإدارة الموارد' => 'Operating Systems and Resource Management',
        'شبكات الحاسوب وبروتوكولات الاتصال' => 'Computer Networks and Communication Protocols',
        'هندسة البرمجيات وإدارة المتطلبات' => 'Software Engineering and Requirements Management',
        'تصميم الخوارزميات المتقدمة' => 'Advanced Algorithm Design',
        'أمن المعلومات وتطبيقات الحماية' => 'Information Security and Protection',
        'مشروع التخرج في علوم الحاسوب' => 'Graduation Project in Computer Science',

        // Information Technology
        'مدخل إلى تقنية المعلومات الحديثة' => 'Introduction to Modern Information Technology',
        'مهارات الأنظمة المكتبية والشبكية' => 'Office and Network Systems Skills',
        'أساسيات البنية التحتية الرقمية' => 'Fundamentals of Digital Infrastructure',
        'تحليل النظم وتصميم الحلول' => 'Systems Analysis and Solution Design',
        'إدارة قواعد البيانات التطبيقية' => 'Applied Database Administration',
        'تطوير تطبيقات الويب المؤسسية' => 'Enterprise Web Application Development',
        'إدارة الشبكات والخدمات التقنية' => 'Network and Technical Services Management',
        'الحوسبة السحابية وإدارة الخوادم' => 'Cloud Computing and Server Management',
        'أساسيات أمن البنية المعلوماتية' => 'Fundamentals of Information Infrastructure Security',
        'إدارة مشاريع تقنية المعلومات' => 'IT Project Management',
        'إدارة مراكز البيانات والدعم التقني' => 'Data Center Management and Technical Support',
        'التدريب الميداني في تقنية المعلومات' => 'Field Training in Information Technology',

        // Law
        'مدخل إلى العلوم القانونية' => 'Introduction to Legal Studies',
        'النظرية العامة للحق' => 'General Theory of Rights',
        'القانون الدستوري والنظم السياسية' => 'Constitutional Law and Political Systems',
        'القانون المدني والالتزامات' => 'Civil Law and Obligations',
        'القانون الجنائي العام' => 'General Criminal Law',
        'القانون الإداري والوظيفة العامة' => 'Administrative Law and Public Service',
        'القانون التجاري والأوراق التجارية' => 'Commercial Law and Commercial Papers',
        'الإجراءات الجزائية وطرق التقاضي' => 'Criminal Procedure and Litigation',
        'القانون الدولي العام والعلاقات الدولية' => 'Public International Law and International Relations',
        'قانون العمل والتأمينات الاجتماعية' => 'Labor Law and Social Insurance',
        'صياغة العقود والمذكرات القانونية' => 'Drafting Contracts and Legal Memoranda',
        'التدريب العملي في العيادة القانونية' => 'Practical Training in the Legal Clinic',

        // Sharia
        'مدخل إلى الفقه وأقسامه' => 'Introduction to Fiqh and Its Branches',
        'علوم القرآن والتفسير الميسر' => "Qur'anic Sciences and Simplified Tafsir",
        'مصطلح الحديث وعلومه' => 'Hadith Terminology and Sciences',
        'أصول الفقه ومناهج الاستدلال' => 'Usul al-Fiqh and Methods of Inference',
        'فقه العبادات وأدلته' => 'Fiqh of Worship and Its Evidence',
        'فقه المعاملات المالية المعاصرة' => 'Fiqh of Contemporary Financial Transactions',
        'فقه الأسرة والأحوال الشخصية' => 'Family Fiqh and Personal Status',
        'القواعد الفقهية وتطبيقاتها' => 'Legal Maxims and Their Applications',
        'مقاصد الشريعة والسياسة الشرعية' => 'Objectives of Sharia and Sharia Governance',
        'القضاء الشرعي وإجراءات التقاضي' => 'Sharia Judiciary and Litigation Procedures',
        'النوازل الفقهية المعاصرة' => 'Contemporary Fiqh Issues',
        'مشروع بحث في الدراسات الشرعية' => 'Research Project in Sharia Studies',

        // Artificial Intelligence
        'مقدمة في الذكاء الاصطناعي الحديث' => 'Introduction to Modern Artificial Intelligence',
        'الرياضيات التطبيقية للتعلم الآلي' => 'Applied Mathematics for Machine Learning',
        'برمجة بايثون لتحليل البيانات' => 'Python Programming for Data Analysis',
        'التعلم الآلي وبناء النماذج' => 'Machine Learning and Model Building',
        'تمثيل المعرفة والاستدلال' => 'Knowledge Representation and Reasoning',
        'الشبكات العصبية والتعلم العميق' => 'Neural Networks and Deep Learning',
        'معالجة اللغة الطبيعية وتحليل النصوص' => 'Natural Language Processing and Text Analysis',
        'الرؤية الحاسوبية ومعالجة الصور' => 'Computer Vision and Image Processing',
        'هندسة البيانات للأنظمة الذكية' => 'Data Engineering for Intelligent Systems',
        'أخلاقيات الذكاء الاصطناعي وحوكمته' => 'AI Ethics and Governance',
        'نشر النماذج الذكية وتشغيلها' => 'Deploying and Operating AI Models',
        'مشروع التخرج في الذكاء الاصطناعي' => 'Graduation Project in Artificial Intelligence',

        // Business Administration
        'مدخل إلى إدارة الأعمال المعاصرة' => 'Introduction to Contemporary Business Administration',
        'مبادئ المحاسبة المالية' => 'Principles of Financial Accounting',
        'الاقتصاد الجزئي لطلاب الإدارة' => 'Microeconomics for Management Students',
        'الإحصاء التطبيقي للأعمال' => 'Applied Business Statistics',
        'إدارة التسويق وسلوك المستهلك' => 'Marketing Management and Consumer Behavior',
        'الإدارة المالية واتخاذ القرار' => 'Financial Management and Decision Making',
        'إدارة الموارد البشرية والتطوير' => 'Human Resource Management and Development',
        'إدارة العمليات وسلاسل الإمداد' => 'Operations and Supply Chain Management',
        'الإدارة الاستراتيجية وتحليل البيئة' => 'Strategic Management and Environmental Analysis',
        'ريادة الأعمال وتطوير المشاريع' => 'Entrepreneurship and Venture Development',
        'أنظمة المعلومات الإدارية' => 'Management Information Systems',
        'مشروع التخرج في إدارة الأعمال' => 'Graduation Project in Business Administration',

        // Arts
        'مدخل إلى تاريخ الفنون البصرية' => 'Introduction to the History of Visual Arts',
        'أساسيات الرسم والملاحظة البصرية' => 'Fundamentals of Drawing and Visual Observation',
        'نظرية اللون والتكوين الفني' => 'Color Theory and Artistic Composition',
        'الفنون الرقمية وأدوات التصميم' => 'Digital Arts and Design Tools',
        'التصوير الفوتوغرافي والإخراج البصري' => 'Photography and Visual Direction',
        'الطباعة الفنية والخط البصري' => 'Printmaking and Visual Lettering',
        'تصميم الهوية البصرية والعلامة' => 'Visual Identity and Brand Design',
        'الرسوم التوضيحية والسرد البصري' => 'Illustration and Visual Storytelling',
        'النقد الفني وقراءة الأعمال' => 'Art Criticism and Reading Artworks',
        'اتجاهات الفن المعاصر وممارساته' => 'Contemporary Art Movements and Practices',
        'تصميم المعارض وتجربة الزائر' => 'Exhibition Design and Visitor Experience',
        'مشروع التخرج في الفنون والتصميم' => 'Graduation Project in Arts and Design',
    ];

    /** "<kind> في <topic>": the kinds of generated course. */
    private const KINDS = [
        'مهارات أكاديمية متقدمة' => 'Advanced Academic Skills in',
        'تطبيقات عملية' => 'Practical Applications in',
        'دراسات تحليلية' => 'Analytical Studies in',
        'قضايا معاصرة' => 'Contemporary Issues in',
        'حل المشكلات' => 'Problem Solving in',
        'ورشة تخصصية' => 'Specialized Workshop in',
        'قراءات متقدمة' => 'Advanced Readings in',
        'مشروع تطبيقي' => 'Applied Project in',
    ];

    /** Topics of generated courses (a major's name is also a topic; EXACT covers those). */
    private const TOPICS = [
        'أصول الفقه' => 'Usul al-Fiqh',
        'أمن المعلومات' => 'Information Security',
        'أنظمة التشغيل' => 'Operating Systems',
        'أنظمة المعلومات الإدارية' => 'Management Information Systems',
        'إجراءات التقاضي' => 'Litigation Procedures',
        'إدارة الأنظمة' => 'Systems Administration',
        'إدارة المعارض' => 'Exhibition Management',
        'إدارة الموارد البشرية' => 'Human Resource Management',
        'الأمن السيبراني' => 'Cybersecurity',
        'الأنظمة الذكية' => 'Intelligent Systems',
        'الأنظمة المدمجة' => 'Embedded Systems',
        'الإدارة الاستراتيجية' => 'Strategic Management',
        'الاقتصاد الإداري' => 'Managerial Economics',
        'البحث الشرعي' => 'Sharia Research',
        'البرمجة' => 'Programming',
        'البنية التحتية الرقمية' => 'Digital Infrastructure',
        'التسويق' => 'Marketing',
        'التصميم الرقمي' => 'Digital Design',
        'التصوير' => 'Photography',
        'التعلم الآلي' => 'Machine Learning',
        'التكوين اللوني' => 'Color Composition',
        'التمويل' => 'Finance',
        'الحوسبة الموزعة' => 'Distributed Computing',
        'الخدمات السحابية' => 'Cloud Services',
        'الخوارزميات' => 'Algorithms',
        'الدعم التقني' => 'Technical Support',
        'الذكاء الاصطناعي التطبيقي' => 'Applied Artificial Intelligence',
        'الرؤية الحاسوبية' => 'Computer Vision',
        'الرسم' => 'Drawing',
        'السرد البصري' => 'Visual Storytelling',
        'السياسة الشرعية' => 'Sharia Governance',
        'الشبكات العصبية' => 'Neural Networks',
        'الصياغة القانونية' => 'Legal Drafting',
        'الفنون البصرية' => 'Visual Arts',
        'الفنون المعاصرة' => 'Contemporary Arts',
        'القانون الإداري' => 'Administrative Law',
        'القانون التجاري' => 'Commercial Law',
        'القانون الجنائي' => 'Criminal Law',
        'القانون الدستوري' => 'Constitutional Law',
        'القانون الدولي' => 'International Law',
        'القانون المدني' => 'Civil Law',
        'القضاء الشرعي' => 'Sharia Judiciary',
        'المحاسبة' => 'Accounting',
        'الممارسة القانونية' => 'Legal Practice',
        'النقد الفني' => 'Art Criticism',
        'النوازل الفقهية' => 'Contemporary Fiqh Issues',
        'تحليل الأعمال' => 'Business Analysis',
        'تحليل الأعمال التقنية' => 'Technical Business Analysis',
        'تحليل البيانات' => 'Data Analysis',
        'تشغيل الشبكات' => 'Network Operations',
        'تصميم الهوية' => 'Identity Design',
        'تطوير الويب' => 'Web Development',
        'تكامل الأنظمة' => 'Systems Integration',
        'تمثيل المعرفة' => 'Knowledge Representation',
        'حوكمة التقنية' => 'IT Governance',
        'حوكمة الذكاء الاصطناعي' => 'AI Governance',
        'ريادة الأعمال' => 'Entrepreneurship',
        'سلاسل الإمداد' => 'Supply Chains',
        'علوم الحديث' => 'Hadith Sciences',
        'علوم القرآن' => "Qur'anic Sciences",
        'فقه الأسرة' => 'Family Fiqh',
        'فقه المعاملات' => 'Fiqh of Transactions',
        'قانون العمل' => 'Labor Law',
        'قواعد البيانات' => 'Databases',
        'معالجة اللغة الطبيعية' => 'Natural Language Processing',
        'مقاصد الشريعة' => 'Objectives of Sharia',
        'نشر النماذج' => 'Model Deployment',
        'هندسة البرمجيات' => 'Software Engineering',
        'هندسة البيانات' => 'Data Engineering',
    ];

    /** Every word the seeders build people's names from. */
    private const NAME_WORDS = [
        'د.' => 'Dr.',
        'محمد' => 'Mohammed', 'أحمد' => 'Ahmed', 'خالد' => 'Khalid', 'سارة' => 'Sarah', 'نور' => 'Nour',
        'لينا' => 'Lina', 'عمر' => 'Omar', 'ريم' => 'Reem', 'يوسف' => 'Yousef', 'هدى' => 'Huda',
        'عبدالله' => 'Abdullah', 'مها' => 'Maha', 'رغد' => 'Raghad', 'فيصل' => 'Faisal', 'نوف' => 'Nouf',
        'تركي' => 'Turki', 'أريج' => 'Areej', 'حسن' => 'Hassan', 'فاطمة' => 'Fatimah', 'عبدالرحمن' => 'Abdulrahman',
        'إبراهيم' => 'Ibrahim', 'محمود' => 'Mahmoud', 'ناصر' => 'Nasser', 'طارق' => 'Tariq', 'سالم' => 'Salem',
        'فهد' => 'Fahad', 'سمير' => 'Samir', 'علي' => 'Ali', 'مازن' => 'Mazen', 'صالح' => 'Saleh',
        'ياسر' => 'Yasser', 'سعيد' => 'Saeed', 'جابر' => 'Jaber', 'سلطان' => 'Sultan', 'ماجد' => 'Majed',
        'نورة' => 'Noura', 'منيرة' => 'Munirah', 'غادة' => 'Ghada', 'هند' => 'Hind', 'لمى' => 'Lama', 'العنود' => 'Alanoud',
        'العتيبي' => 'Al-Otaibi', 'الشمري' => 'Al-Shammari', 'القحطاني' => 'Al-Qahtani', 'الزهراني' => 'Al-Zahrani',
        'الغامدي' => 'Al-Ghamdi', 'الحربي' => 'Al-Harbi', 'المالكي' => 'Al-Malki', 'الجهني' => 'Al-Juhani',
        'السبيعي' => 'Al-Subaie', 'المطيري' => 'Al-Mutairi', 'العنزي' => 'Al-Anazi', 'الدوسري' => 'Al-Dosari',
        'البلوي' => 'Al-Balawi', 'التميمي' => 'Al-Tamimi', 'الشهري' => 'Al-Shehri', 'العمري' => 'Al-Omari',
        'الأحمدي' => 'Al-Ahmadi',
    ];

    private const TERMS = ['الأول' => 'First', 'الثاني' => 'Second', 'الصيفي' => 'Summer'];

    /** The English for a catalog string, or null when it isn't one. */
    public static function translate(string $value): ?string
    {
        $value = trim($value);
        if ($value === '' || ! preg_match('/\p{Arabic}/u', $value)) {
            return null;
        }

        if (isset(self::EXACT[$value])) {
            return self::EXACT[$value];
        }

        if (preg_match('/^الفصل الدراسي (الأول|الثاني|الصيفي) (\d{4}\/\d{4})$/u', $value, $m)) {
            return self::TERMS[$m[1]].' Semester '.$m[2];
        }

        if (preg_match('/^(.+?) في (.+)$/u', $value, $m) && isset(self::KINDS[$m[1]])) {
            $topic = self::TOPICS[$m[2]] ?? self::EXACT[$m[2]] ?? null;
            if ($topic !== null) {
                return self::KINDS[$m[1]].' '.$topic;
            }
        }

        $words = preg_split('/\s+/u', $value);
        $names = array_map(fn (string $w) => self::NAME_WORDS[$w] ?? null, $words);
        if (! in_array(null, $names, true)) {
            return implode(' ', $names);
        }

        return null;
    }

    /**
     * For a name typed in English ("omar dos"), the Arabic words each typed word could be, so
     * advisors can search in the language they see names in. Words match by prefix; every word
     * must match somewhere in the name. Empty when the term isn't an English name.
     *
     * @return list<list<string>>
     */
    public static function arabicNameWords(string $term): array
    {
        if (preg_match('/\p{Arabic}/u', $term)) {
            return [];
        }
        $norm = fn (string $w) => preg_replace('/[^a-z]/', '', preg_replace('/^al-?/', '', strtolower($w)));
        $words = array_values(array_filter(array_map($norm, preg_split('/\s+/', trim($term))), fn ($w) => $w !== '' && $w !== 'dr'));
        // A name has at most five words; more is not a name, and each word adds a LIKE per matching spelling.
        if (count($words) > 5) {
            return [];
        }

        $groups = [];
        foreach ($words as $word) {
            $matches = [];
            foreach (self::NAME_WORDS as $ar => $en) {
                if ($ar !== 'د.' && str_starts_with($norm($en), $word)) {
                    $matches[] = $ar;
                }
            }
            if ($matches === []) {
                return [];
            }
            $groups[] = $matches;
        }

        return $groups;
    }
}
