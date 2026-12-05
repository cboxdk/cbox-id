<?php

declare(strict_types=1);

return [
    'locale_conflict' => 'Vaše nastavenia alebo účet, do ktorého ste prihlásení, sa zmenili. Znova načítajte stránku a vyberte jazyk.',
    'layout' => [
        'default_title' => 'Chyba',
        'default_heading' => 'Došlo k problému',
        'default_message' => 'Nastala neočakávaná chyba. Skúste to znova.',
        'home' => 'Vrátiť sa na panel',
        'reload' => 'Obnoviť',
        'share_trace' => 'Pošlite tento identifikátor podpore, aby sme mohli zistiť, čo sa stalo.',
        'copy_trace' => 'Skopírovať ID sledovania',
        'trace_id' => 'ID sledovania',
        'copied' => 'Skopírované',
    ],
    403 => [
        'title' => 'Prístup zamietnutý',
        'message' => 'Nemáte oprávnenie zobraziť túto stránku. Ak si myslíte, že ide o chybu, obráťte sa na správcu.',
    ],
    'link' => [
        'title' => 'Tento odkaz už nie je platný',
        'message' => 'Možno vypršal alebo sa cestou zmenil. Požiadajte toho, kto vám ho poslal, o nový.',
    ],

    404 => [
        'title' => 'Stránka sa nenašla',
        'message' => 'Hľadanú stránku sme nenašli. Mohla byť presunutá alebo už neexistuje.',
    ],
    419 => [
        'title' => 'Vaša relácia vypršala',
        'message' => 'Z bezpečnostných dôvodov ste boli po určitom čase nečinnosti odhlásení. Ak chcete pokračovať, obnovte stránku.',
    ],
    429 => [
        'title' => 'Príliš veľa požiadaviek',
        'message' => 'Za krátky čas ste odoslali veľa požiadaviek. Chvíľu počkajte a skúste to znova.',
    ],
    500 => [
        'title' => 'Došlo k problému',
        'message' => 'V našom systéme nastala neočakávaná chyba. Tím bol informovaný. Obnovenie stránky zvyčajne pomôže.',
    ],
    503 => [
        'title' => 'Prebieha údržba',
        'message' => 'Služba :brand je dočasne nedostupná z dôvodu údržby. Skúste to o chvíľu znova.',
    ],
];
