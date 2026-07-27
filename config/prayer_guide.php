<?php

/**
 * Default "How to Pray" (Salah) steps — the standard sequence shown on the public
 * Prayer Guide when a mosque hasn't customised its own. Mosques can override these
 * per-tenant via the Prayer Guide editor (prayer_guide_steps table); "Load standard
 * steps" seeds a copy of this list they can then edit.
 *
 * `fig` maps to an illustration in resources/views/public/partials/prayer-figure.blade.php
 * (takbir | qiyam | ruku | qawmah | sujud | jalsa | salam).
 */
return [
    'steps' => [
        ['fig' => 'takbir', 'en' => 'Niyyah & Takbir', 'bn' => 'নিয়ত ও তাকবীর',
         'en_text' => 'Face the Qibla, make your intention, raise both hands to your ears and say "Allahu Akbar".',
         'bn_text' => 'কিবলামুখী হয়ে দাঁড়ান, নামাজের নিয়ত করুন, উভয় হাত কান পর্যন্ত উঠিয়ে "আল্লাহু আকবার" বলুন।'],
        ['fig' => 'qiyam', 'en' => 'Qiyam', 'bn' => 'কিয়াম',
         'en_text' => 'Fold your hands and recite Surah Al-Fatihah, then another surah.',
         'bn_text' => 'হাত বেঁধে সূরা ফাতিহা ও এর সাথে অন্য একটি সূরা পড়ুন।'],
        ['fig' => 'ruku', 'en' => 'Ruku', 'bn' => 'রুকু',
         'en_text' => 'Bow with your hands on your knees and say "Subhana Rabbiyal Adheem" three times.',
         'bn_text' => 'হাঁটুর উপর হাত রেখে রুকু করুন এবং তিনবার "সুবহানা রব্বিয়াল আজীম" বলুন।'],
        ['fig' => 'qawmah', 'en' => 'Qawmah', 'bn' => 'কওমা',
         'en_text' => 'Stand up straight saying "Sami\'Allahu liman hamidah, Rabbana lakal hamd".',
         'bn_text' => '"সামিআল্লাহু লিমান হামিদাহ, রব্বানা লাকাল হামদ" বলে সোজা হয়ে দাঁড়ান।'],
        ['fig' => 'sujud', 'en' => 'Sujud', 'bn' => 'সিজদা',
         'en_text' => 'Prostrate with forehead, nose, palms, knees and toes on the ground; say "Subhana Rabbiyal A\'la" three times.',
         'bn_text' => 'কপাল, নাক, দুই হাত, হাঁটু ও পায়ের আঙুল মাটিতে রেখে সিজদা করুন; তিনবার "সুবহানা রব্বিয়াল আ\'লা" বলুন।'],
        ['fig' => 'jalsa', 'en' => 'Jalsa', 'bn' => 'দুই সিজদার মাঝে বসা',
         'en_text' => 'Sit calmly between the two prostrations, then make the second Sujud.',
         'bn_text' => 'দুই সিজদার মাঝে স্থিরভাবে বসুন, এরপর দ্বিতীয় সিজদা করুন।'],
        ['fig' => 'jalsa', 'en' => 'Tashahhud', 'bn' => 'তাশাহহুদ',
         'en_text' => 'In the final sitting, recite At-Tahiyyat, then Durood and a dua.',
         'bn_text' => 'শেষ বৈঠকে আত্তাহিয়্যাতু, এরপর দরূদ ও দোয়া পড়ুন।'],
        ['fig' => 'salam', 'en' => 'Salam', 'bn' => 'সালাম',
         'en_text' => 'Turn your face right, then left saying "Assalamu alaikum wa rahmatullah". The prayer is complete.',
         'bn_text' => 'ডান ও বাম দিকে মুখ ফিরিয়ে "আসসালামু আলাইকুম ওয়া রহমাতুল্লাহ" বলে নামাজ শেষ করুন।'],
    ],
];
