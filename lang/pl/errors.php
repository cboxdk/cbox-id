<?php

declare(strict_types=1);

return [
    'locale_conflict' => 'Twoje ustawienia lub konto, na którym jesteś zalogowany, uległy zmianie. Odśwież stronę i ponownie wybierz język.',
    'layout' => [
        'default_title' => 'Błąd',
        'default_heading' => 'Wystąpił problem',
        'default_message' => 'Wystąpił nieoczekiwany błąd. Spróbuj ponownie.',
        'home' => 'Powrót do panelu',
        'reload' => 'Odśwież',
        'share_trace' => 'Przekaż ten identyfikator pomocy technicznej, abyśmy mogli ustalić, co się stało.',
        'copy_trace' => 'Kopiuj ID śledzenia',
        'trace_id' => 'ID śledzenia',
        'copied' => 'Skopiowano',
    ],
    403 => [
        'title' => 'Odmowa dostępu',
        'message' => 'Nie masz uprawnień do wyświetlania tej strony. Jeśli uważasz, że to pomyłka, skontaktuj się z administratorem.',
    ],
    'link' => [
        'title' => 'Ten link nie jest już ważny',
        'message' => 'Mógł wygasnąć albo zostać zmieniony po drodze. Poproś nadawcę o nowy.',
    ],

    404 => [
        'title' => 'Strona nieznaleziona',
        'message' => 'Nie znaleźliśmy szukanej strony. Mogła zostać przeniesiona lub już nie istnieje.',
    ],
    419 => [
        'title' => 'Twoja sesja wygasła',
        'message' => 'Ze względów bezpieczeństwa sesja została zakończona po okresie bezczynności. Odśwież stronę, aby kontynuować.',
    ],
    429 => [
        'title' => 'Zbyt wiele żądań',
        'message' => 'W krótkim czasie wysłano zbyt wiele żądań. Poczekaj chwilę i spróbuj ponownie.',
    ],
    500 => [
        'title' => 'Wystąpił problem',
        'message' => 'Wystąpił nieoczekiwany błąd w naszym systemie. Zespół został powiadomiony. Odświeżenie strony zazwyczaj pomaga.',
    ],
    503 => [
        'title' => 'W trakcie konserwacji',
        'message' => ':brand jest tymczasowo niedostępny z powodu prac konserwacyjnych. Spróbuj ponownie za chwilę.',
    ],
];
