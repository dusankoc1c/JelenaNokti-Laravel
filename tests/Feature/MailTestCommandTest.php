<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class MailTestCommandTest extends TestCase
{
    private function useGmail(array $overrides = []): void
    {
        config(array_merge([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => 'smtp.gmail.com',
            'mail.mailers.smtp.port' => 587,
            'mail.mailers.smtp.username' => 'salon@gmail.com',
            'mail.mailers.smtp.password' => 'tajnalozinkazaapp',
            'mail.from.address' => 'salon@gmail.com',
            'salon_contact.admin_email' => 'jeca@primer.rs',
        ], $overrides));
    }

    public function test_log_mailer_ne_salje_i_kaze_sta_treba_promeniti(): void
    {
        config(['mail.default' => 'log', 'salon_contact.admin_email' => 'jeca@primer.rs']);
        Mail::shouldReceive('raw')->never();

        $this->artisan('mejl:proba')
            ->expectsOutputToContain('MAIL_MAILER je "log"')
            ->assertExitCode(1);
    }

    public function test_bez_adrese_trazi_adresu(): void
    {
        $this->useGmail(['salon_contact.admin_email' => null]);
        Mail::shouldReceive('raw')->never();

        $this->artisan('mejl:proba')
            ->expectsOutputToContain('Nema ispravne adrese')
            ->assertExitCode(1);
    }

    public function test_bez_lozinke_ne_pokusava_slanje(): void
    {
        $this->useGmail(['mail.mailers.smtp.password' => null]);
        Mail::shouldReceive('raw')->never();

        $this->artisan('mejl:proba')
            ->expectsOutputToContain('MAIL_PASSWORD nije upisan')
            ->assertExitCode(1);
    }

    public function test_uspesno_slanje_na_zadatu_adresu_bez_ispisa_lozinke(): void
    {
        $this->useGmail();
        Mail::shouldReceive('raw')->once()->withArgs(function ($text, $callback) {
            return str_contains($text, 'probni mejl');
        });

        $this->artisan('mejl:proba', ['adresa' => 'proba@primer.rs'])
            ->expectsOutputToContain('Server:      smtp.gmail.com:587')
            ->expectsOutputToContain('Mejl je poslat na proba@primer.rs')
            ->doesntExpectOutputToContain('tajnalozinkazaapp')
            ->assertExitCode(0);
    }

    public function test_pogresna_lozinka_daje_jasno_uputstvo(): void
    {
        $this->useGmail();
        Mail::shouldReceive('raw')->once()->andThrow(new TransportException(
            'Expected response code "235" but got code "535", with message "535-5.7.8 Username and Password not accepted."'
        ));

        $this->artisan('mejl:proba')
            ->expectsOutputToContain('Mejl NIJE poslat')
            ->expectsOutputToContain('lozinku za aplikaciju')
            ->assertExitCode(1);
    }

    public function test_gmail_upozorava_kad_se_adresa_posiljaoca_razlikuje(): void
    {
        $this->useGmail(['mail.from.address' => 'info@drugi-domen.rs']);
        Mail::shouldReceive('raw')->once();

        $this->artisan('mejl:proba')
            ->expectsOutputToContain('MAIL_FROM_ADDRESS treba da bude ista kao MAIL_USERNAME')
            ->assertExitCode(0);
    }

    public function test_nedostupan_server_daje_savet_za_port(): void
    {
        $this->useGmail([
            'mail.mailers.smtp.host' => '127.0.0.1',
            'mail.mailers.smtp.port' => 1,
        ]);

        $this->artisan('mejl:proba')
            ->expectsOutputToContain('ne moze da se poveze na mejl server')
            ->assertExitCode(1);
    }
}
