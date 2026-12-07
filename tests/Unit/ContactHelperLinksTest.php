<?php

namespace Tests\Unit;

use App\Helpers\ContactHelper;
use PHPUnit\Framework\TestCase;

class ContactHelperLinksTest extends TestCase
{
    private function urls(array $links): array
    {
        return array_column($links, 'url');
    }

    public function test_viber(): void
    {
        $this->assertSame(
            ['viber://chat?number=%2B381641234567', 'tel:+381641234567'],
            $this->urls(ContactHelper::adminLinks('viber', '+381641234567'))
        );
    }

    public function test_whatsapp(): void
    {
        $this->assertSame(
            ['https://wa.me/381641234567', 'tel:+381641234567'],
            $this->urls(ContactHelper::adminLinks('whatsapp', '+381641234567'))
        );
    }

    public function test_sms(): void
    {
        $this->assertSame(
            ['sms:+381641234567', 'tel:+381641234567'],
            $this->urls(ContactHelper::adminLinks('sms', '+381641234567'))
        );
    }

    public function test_instagram(): void
    {
        $this->assertSame(
            ['https://www.instagram.com/ana.nails/'],
            $this->urls(ContactHelper::adminLinks('instagram', 'ana.nails'))
        );
    }

    public function test_rucno_upisan_telefon_se_normalizuje(): void
    {
        $this->assertSame(['tel:+381645551234'], $this->urls(ContactHelper::adminLinks(null, null, '064 555 1234')));
    }

    public function test_neispravne_vrednosti_ne_prave_link(): void
    {
        $this->assertSame([], ContactHelper::adminLinks('viber', 'javascript:alert(1)'));
        $this->assertSame([], ContactHelper::adminLinks('instagram', 'x" onclick="alert(1)'));
        $this->assertSame([], ContactHelper::adminLinks('telegram', '+381641234567'));
        $this->assertSame([], ContactHelper::adminLinks(null, null, 'nije broj'));
        $this->assertSame([], ContactHelper::adminLinks(null, null, null));
    }
}
