<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AvailabilityEndpointTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'salon.opening_time' => '09:00',
            'salon.closing_time' => '22:00',
            'salon.slot_minutes' => 30,
            'salon.min_notice_hours' => 12,
            'salon.max_days_ahead' => 60,
        ]);

        // Sreda, 14. oktobar 2026, 10:00
        $this->travelTo(Carbon::create(2026, 10, 14, 10, 0, 0));
    }

    private function makeService(int $durationMinutes): Service
    {
        $category = Category::create(['name' => 'Manikir', 'sort_order' => 0, 'is_active' => true]);

        return Service::create([
            'category_id' => $category->id,
            'name' => 'Gel lak',
            'price' => 1500,
            'duration_minutes' => $durationMinutes,
            'is_active' => true,
            'sort_order' => 0,
        ]);
    }

    public function test_prazna_korpa_vraca_gresku(): void
    {
        $response = $this->getJson('/korpa/termini?month=2026-10');

        $response->assertStatus(422);
    }

    public function test_vraca_termine_za_trajanje_iz_korpe(): void
    {
        $service = $this->makeService(60);   // 60 minuta = 2 termina

        $response = $this
            ->withSession(['cart' => [$service->id => []]])
            ->getJson('/korpa/termini?month=2026-10');

        $response->assertOk();
        $response->assertJsonPath('slot_count', 2);
        $response->assertJsonPath('block_minutes', 60);

        $this->assertCount(25, $response->json('days.2026-10-20'));

        $this->assertSame([], $response->json('days.2026-10-10'));
    }

    public function test_los_oblik_meseca_se_odbija(): void
    {
        $response = $this->getJson('/korpa/termini?month=oktobar');

        $response->assertStatus(422);
    }
}
