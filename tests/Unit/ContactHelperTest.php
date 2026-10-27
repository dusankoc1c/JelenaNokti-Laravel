<?php

namespace Tests\Unit;

use App\Helpers\ContactHelper;
use PHPUnit\Framework\TestCase;

class ContactHelperTest extends TestCase
{
    public function test_telefon_se_pretvara_u_medjunarodni_oblik(): void
    {
        $this->assertSame('+381641234567', ContactHelper::normalizePhone('064 123 4567'));
        $this->assertSame('+381641234567', ContactHelper::normalizePhone('+381 64 123 4567'));
        $this->assertSame('+381641234567', ContactHelper::normalizePhone('00381641234567'));
        $this->assertSame('+381641234567', ContactHelper::normalizePhone('381641234567'));
        $this->assertSame('+381641234567', ContactHelper::normalizePhone('(064) 123.4567'));
        $this->assertSame('+381641234567', ContactHelper::normalizePhone('64 123 4567'));
        $this->assertSame('+38118123456', ContactHelper::normalizePhone('018/123-456'));
    }

    public function test_strani_broj_ostaje_stran(): void
    {
        $this->assertSame('+4915123456789', ContactHelper::normalizePhone('+49 151 23456789'));
        $this->assertTrue(ContactHelper::isValidPhone('+4915123456789'));
    }

    public function test_ispravni_srpski_brojevi_prolaze_proveru(): void
    {
        $this->assertTrue(ContactHelper::isValidPhone('+381641234567'));
        $this->assertTrue(ContactHelper::isValidPhone('+38164123456'));
        $this->assertTrue(ContactHelper::isValidPhone('+38118123456'));
    }

    public function test_neispravni_brojevi_ne_prolaze_proveru(): void
    {
        $this->assertFalse(ContactHelper::isValidPhone(ContactHelper::normalizePhone('064')));
        $this->assertFalse(ContactHelper::isValidPhone(ContactHelper::normalizePhone('abc064123456')));
        $this->assertFalse(ContactHelper::isValidPhone(ContactHelper::normalizePhone('')));
        $this->assertFalse(ContactHelper::isValidPhone('+3816412345678901'));
        $this->assertFalse(ContactHelper::isValidPhone('064123456'));
    }

    public function test_instagram_ime_se_cisti(): void
    {
        $this->assertSame('jeca_nails', ContactHelper::normalizeInstagram('@Jeca_Nails'));
        $this->assertSame('jeca.nails', ContactHelper::normalizeInstagram('jeca.nails'));
        $this->assertSame('jeca_nails', ContactHelper::normalizeInstagram('https://www.instagram.com/jeca_nails/?hl=sr'));
        $this->assertSame('jeca', ContactHelper::normalizeInstagram('instagram.com/@jeca'));
    }

    public function test_instagram_provera(): void
    {
        $this->assertTrue(ContactHelper::isValidInstagram('jeca_nails'));
        $this->assertFalse(ContactHelper::isValidInstagram(''));
        $this->assertFalse(ContactHelper::isValidInstagram('ja sam jeca'));
        $this->assertFalse(ContactHelper::isValidInstagram(str_repeat('a', 31)));
    }
}
