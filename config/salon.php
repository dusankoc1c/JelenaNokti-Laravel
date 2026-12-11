<?php

return [
    'opening_time' => '09:00',
    'closing_time' => '22:00',   // tada se zavrsava rad, poslednji termin pocinje u 21:30
    'slot_minutes' => 30,

    // Klijent ne moze da zakaze termin koji pocinje za manje od ovoliko sati
    'min_notice_hours' => 12,

    // Klijent ne moze da zakaze dalje od ovoliko dana unapred
    'max_days_ahead' => 60,

    // Koliko sati zahtev na cekanju drzi termin (koristi se u koraku sa slanjem zahteva)
    'pending_hold_hours' => 24,
    // Najvise ovoliko aktivnih zahteva sme da ima isti email ili telefon
    'max_active_per_contact' => 3,

    // Slike usluga: duza strana se smanjuje na ovoliko piksela (manje slike ostaju iste),
    // a slike vece od ovoliko megapiksela se odbijaju (premalo memorije na serveru)
    'image_max_edge' => 1600,
    'image_max_megapixels' => 50,

    // Turnstile kljucevi su u config/services.php (services.turnstile)
];
