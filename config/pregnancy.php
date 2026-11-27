<?php

/*
 * Pregnancy follow-up (women's clinics): the texts the system sends to the
 * patient and the option lists the doctor picks from. Every patient-facing text
 * carries both languages, because a notification is stored once and shown to
 * the patient in whichever language her app is set to.
 */
return [

    // Sent by the doctor from the examination screen (now, on a date, or when
    // the pregnancy reaches a given week).
    'reminder_title' => [
        'ar' => 'تذكير من طبيبك',
        'en' => 'Reminder from your doctor',
    ],

    // Ready-made reminder texts. Picking one fills the message box; if the doctor
    // sends it unedited, the patient gets it in her own language.
    'reminder_presets' => [
        'vitamins' => [
            'ar' => 'تذكير: ابدئي تناول الفيتامينات والحديد المقررة لكِ من الشهر القادم.',
            'en' => 'Reminder: start the vitamins and iron prescribed for you from next month.',
        ],
        'folic' => [
            'ar' => 'تذكير بتناول حمض الفوليك يوميًا.',
            'en' => 'Reminder to take your folic acid every day.',
        ],
        'calcium' => [
            'ar' => 'تذكير: ابدئي تناول الكالسيوم المقرر لكِ.',
            'en' => 'Reminder: start the calcium supplement prescribed for you.',
        ],
        'ultrasound' => [
            'ar' => 'اقترب موعد السونار القادم — يرجى حجز موعد في العيادة.',
            'en' => 'Your next ultrasound is due soon — please book an appointment at the clinic.',
        ],
        'anomaly_scan' => [
            'ar' => 'حان موعد السونار التفصيلي (الأسبوع 18–22) — يرجى حجز موعد.',
            'en' => 'It is time for the detailed anomaly scan (weeks 18–22) — please book an appointment.',
        ],
        'glucose' => [
            'ar' => 'حان وقت تحليل سكر الحمل (منحنى السكر) — يرجى إجراؤه وإحضار النتيجة في الزيارة القادمة.',
            'en' => 'It is time for the pregnancy glucose test — please do it and bring the result to your next visit.',
        ],
        'labs' => [
            'ar' => 'يرجى إجراء التحاليل المطلوبة (صورة دم كاملة وتحليل بول) قبل الزيارة القادمة.',
            'en' => 'Please do the requested tests (complete blood count and urine test) before your next visit.',
        ],
        'tetanus' => [
            'ar' => 'تذكير بموعد جرعة التطعيم ضد التيتانوس.',
            'en' => 'Reminder: your tetanus vaccine dose is due.',
        ],
        'next_visit' => [
            'ar' => 'تذكير بموعد زيارة متابعة الحمل القادمة.',
            'en' => 'Reminder of your next pregnancy check-up.',
        ],
    ],

    // Sent automatically when a new month of pregnancy begins (30-day months
    // counted from the dating, so month 10 covers the last weeks to term).
    'month_title' => [
        'ar' => 'الشهر :month من الحمل',
        'en' => 'Pregnancy month :month',
    ],
    'month_intro' => [
        'ar' => 'دخلتِ الشهر :month من الحمل (عمر الحمل :weeks أسبوع و :days يوم).',
        'en' => 'You are now in month :month of your pregnancy (:weeks weeks :days days).',
    ],
    'month_tips' => [
        1 => [
            'ar' => 'احرصي على تناول حمض الفوليك يوميًا وتجنبي أي دواء دون استشارة الطبيب.',
            'en' => 'Take folic acid daily and avoid any medicine without asking your doctor.',
        ],
        2 => [
            'ar' => 'قد يظهر الغثيان والتعب — الوجبات الصغيرة المتكررة تساعد. حان وقت أول سونار لتأكيد نبض الجنين.',
            'en' => 'Nausea and tiredness may appear — small, frequent meals help. Time for the first scan to confirm the heartbeat.',
        ],
        3 => [
            'ar' => 'يقترب موعد فحص الشفافية القفوية (الأسبوع 11–14). استمري على الفيتامينات.',
            'en' => 'The nuchal translucency scan (weeks 11–14) is coming up. Keep taking your vitamins.',
        ],
        4 => [
            'ar' => 'بداية الثلث الثاني — غالبًا تتحسن الأعراض. اهتمي بالكالسيوم والحديد.',
            'en' => 'The second trimester begins — symptoms often ease. Focus on calcium and iron.',
        ],
        5 => [
            'ar' => 'حان موعد السونار التفصيلي (الأسبوع 18–22)، وقد تبدئين بالإحساس بحركة الجنين.',
            'en' => 'Time for the detailed anomaly scan (weeks 18–22) — you may start feeling the baby move.',
        ],
        6 => [
            'ar' => 'اقترب تحليل سكر الحمل (الأسبوع 24–28). تابعي ضغط الدم ووزنك.',
            'en' => 'The pregnancy glucose test (weeks 24–28) is near. Keep an eye on your blood pressure and weight.',
        ],
        7 => [
            'ar' => 'بداية الثلث الأخير — راقبي حركة الجنين يوميًا وأبلغي الطبيب إذا قلّت.',
            'en' => 'The third trimester begins — track the baby\'s movements daily and tell your doctor if they decrease.',
        ],
        8 => [
            'ar' => 'زيارات المتابعة تصبح أكثر تقاربًا. ابدئي تجهيز حقيبة الولادة.',
            'en' => 'Check-ups become more frequent now. Start preparing your hospital bag.',
        ],
        9 => [
            'ar' => 'اقترب موعد الولادة! تعرّفي على علامات الولادة وتواصلي مع طبيبك عند ظهورها.',
            'en' => 'Your due date is close! Learn the signs of labour and contact your doctor when they appear.',
        ],
        10 => [
            'ar' => 'وصلتِ إلى موعد الولادة المتوقع — التزمي بمتابعة طبيبك بانتظام.',
            'en' => 'You have reached your expected due date — stay in close touch with your doctor.',
        ],
    ],

    // How the pregnancy started; IVF/ICSI date more precisely from the transfer.
    'conception' => ['natural', 'ivf', 'icsi', 'iui', 'induced'],

    // Kinds of scan, for the ultrasound log.
    'scan_types' => ['dating', 'nt', 'anomaly', 'growth', 'doppler', 'other'],

    // How a followed pregnancy ended (stops the monthly notifications).
    'outcomes' => ['delivered', 'cesarean', 'miscarriage', 'other'],
];
