<?php

return [
    // admin prijava
    'auth_failed' => 'Pogrešno korisničko ime ili lozinka.',
    'auth_throttled' => 'Previše neuspelih pokušaja prijave. Pokušaj ponovo za :minutes min.',

    // kategorije
    'category_created' => 'Kategorija je uspešno dodata.',
    'category_updated' => 'Kategorija je izmenjena.',
    'category_activated' => 'Kategorija je aktivirana.',
    'category_deactivated' => 'Kategorija je deaktivirana.',
    'category_deleted' => 'Kategorija je obrisana.',
    'category_has_children' => 'Kategorija ima podkategorije. Deaktiviraj je ili prvo obriši podkategorije.',
    'category_has_services' => 'Kategorija ima usluge. Deaktiviraj je ili prvo premesti usluge.',
    'category_name_required' => 'Naziv kategorije je obavezan.',
    'category_name_max' => 'Naziv kategorije može imati najviše 100 karaktera.',
    'category_invalid_parent' => 'Izabrana nadkategorija nije dozvoljena.',
    'category_sort_order_invalid' => 'Redosled mora biti ceo broj, 0 ili veći.',

    // usluge
    'service_created' => 'Usluga je uspešno dodata.',
    'service_updated' => 'Usluga je izmenjena.',
    'service_activated' => 'Usluga je aktivirana.',
    'service_deactivated' => 'Usluga je deaktivirana.',
    'service_deleted' => 'Usluga je obrisana.',
    'service_name_required' => 'Naziv usluge je obavezan.',
    'service_name_max' => 'Naziv usluge može imati najviše 150 karaktera.',
    'service_category_required' => 'Izaberi kategoriju.',
    'service_price_required' => 'Unesi cenu ili štikliraj „Cena na upit".',
    'service_price_invalid' => 'Cena mora biti broj, 0 ili veći.',
    'service_duration_required' => 'Trajanje je obavezno.',
    'service_duration_invalid' => 'Trajanje mora biti ceo broj između 5 i 600 minuta.',
    'service_image_invalid' => 'Slika mora biti JPG, PNG ili WEBP, najviše 10 MB.',
    'service_image_too_large' => 'Slika je prevelika za obradu na serveru. Smanji je (npr. na 4000 piksela) pa pokušaj ponovo.',
    'service_image_upload_failed' => 'Slika nije stigla do servera, verovatno je veća nego što hosting dozvoljava. Probaj manju sliku.',
    'service_group_name_required' => 'Svaka grupa opcija mora imati naziv.',
    'service_group_options_required' => 'Svaka grupa mora imati bar jednu opciju.',
    'service_option_name_required' => 'Svaka opcija mora imati naziv.',
    'service_option_number_invalid' => 'Doplata i dodatne minute moraju biti brojevi.',

    // korpa
    'cart_added' => 'Dodali ste :name u korpu.',
    'cart_removed' => 'Usluga je uklonjena iz korpe.',
    'cart_option_required' => 'Izaberite opciju: :group.',
    'cart_option_invalid' => 'Izabrana opcija nije dostupna za ovu uslugu.',
    'cart_service_unavailable' => 'Ova usluga trenutno nije dostupna.',
    'cart_generic_error' => 'Nešto nije u redu. Pokušajte ponovo.',

    // kalendar
    'calendar_invalid_date' => 'Datum nije ispravan.',
    'calendar_past_date' => 'Ne možeš da menjaš dane koji su prošli.',
    'calendar_invalid_time' => 'Vreme nije ispravno.',
    'calendar_generic_error' => 'Izmena nije sačuvana. Pokušaj ponovo.',

    // rezervacije
    'reservation_created' => 'Rezervacija je upisana.',
    'reservation_cancelled' => 'Termin je otkazan.',
    'reservation_slot_taken' => 'Termin :time je već zauzet.',
    'reservation_slot_blocked' => 'Termin :time je zatvoren. Prvo ga otvori.',
    'reservation_day_closed' => 'Ovaj dan je zatvoren. Prvo ga otvori.',
    'reservation_out_of_hours' => 'Rezervacija prelazi radno vreme.',
    'reservation_not_active' => 'Ova rezervacija je već otkazana ili odbijena.',
    'reservation_approved' => 'Rezervacija je potvrđena.',
    'reservation_rejected' => 'Zahtev je uklonjen.',
    'client_mail_sent' => 'Klijent je dobio mejl.',
    'client_mail_failed' => 'Mejl klijentu nije poslat, javi se klijentu sama.',
    'reservation_not_pending' => 'Ovaj zahtev je već obrađen.',
    'reservation_name_required' => 'Ime je obavezno.',
    'reservation_email_invalid' => 'Email nije ispravan.',
    'reservation_price_invalid' => 'Cena mora biti broj, 0 ili veća.',
    'reservation_invalid_duration' => 'Trajanje nije ispravno.',
    'calendar_slot_has_reservation' => 'Termin :time ima rezervaciju (:name). Prvo je otkaži.',
    'calendar_day_has_reservations' => 'Ovaj dan ima rezervacija: :count. Prvo ih otkaži.',

    // zakazivanje (izbor termina i slanje zahteva)
    'booking_cart_empty' => 'Korpa je prazna. Dodajte uslugu pa izaberite termin.',
    'booking_load_error' => 'Termini trenutno nisu dostupni. Pokušajte ponovo.',
    'booking_slot_unavailable' => 'Izabrani termin više nije slobodan. Izaberite drugi.',
    'booking_name_required' => 'Upišite ime i prezime.',
    'booking_name_invalid' => 'Ime nije ispravno.',
    'booking_email_required' => 'Upišite email adresu.',
    'booking_email_invalid' => 'Email adresa nije ispravna.',
    'booking_note_invalid' => 'Napomena je predugačka ili sadrži link.',
    'booking_consent_required' => 'Potrebna je saglasnost za obradu podataka.',
    'booking_date_invalid' => 'Izaberite datum i vreme termina.',
    'booking_turnstile_failed' => 'Provera nije uspela. Osvežite stranicu i pokušajte ponovo.',
    'booking_too_many_active' => 'Već imate više aktivnih zahteva. Sačekajte potvrdu ili nas pozovite.',
    'booking_too_many_requests' => 'Previše pokušaja. Pokušajte ponovo za nekoliko minuta.',
    'booking_session_expired' => 'Stranica je istekla. Osvežite je i pokušajte ponovo.',
    'booking_generic_error' => 'Zahtev nije poslat. Pokušajte ponovo.',

    // kanal kontakta
    'booking_contact_method_required' => 'Izaberite kako želite da vas kontaktiramo.',
    'booking_contact_value_required' => 'Upišite broj telefona ili korisničko ime za izabrani kanal.',
    'booking_contact_phone_invalid' => 'Broj telefona nije ispravan. Primer: 064 123 4567.',
    'booking_contact_instagram_invalid' => 'Korisničko ime nije ispravno. Dozvoljena su slova, brojevi, tačka i donja crta.',
];
