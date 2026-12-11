<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ServiceImageTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->actingAsAdmin();
        $this->category = Category::create(['name' => 'Nokti', 'sort_order' => 0, 'is_active' => true]);
    }

    private function serviceData(array $overrides = []): array
    {
        return array_merge([
            'category_id' => $this->category->id,
            'name' => 'Izlivanje',
            'price' => 2500,
            'duration_minutes' => 90,
            'is_active' => 1,
        ], $overrides);
    }

    private function storedImage(Service $service): array
    {
        $bytes = Storage::disk('public')->get($service->image_path);

        return [$bytes, getimagesizefromstring($bytes)];
    }

    private function jpegBytes(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagefilledrectangle($image, 0, 0, intdiv($width, 2) - 1, $height - 1, imagecolorallocate($image, 255, 0, 0));
        imagefilledrectangle($image, intdiv($width, 2), 0, $width - 1, $height - 1, imagecolorallocate($image, 0, 0, 255));

        ob_start();
        imagejpeg($image, null, 95);

        return ob_get_clean();
    }

    // JPEG kao sa telefona: EXIF oznaka okretanja + podatak koji ne sme da ostane u sacuvanoj slici
    private function phoneJpeg(int $width, int $height, int $orientation): string
    {
        $tiff = 'MM' . pack('n', 42) . pack('N', 8)
            . pack('n', 1)
            . pack('n', 0x0112) . pack('n', 3) . pack('N', 1) . pack('n', $orientation) . pack('n', 0)
            . pack('N', 0)
            . 'GPS-TAJNA-LOKACIJA';
        $payload = "Exif\0\0" . $tiff;
        $app1 = "\xFF\xE1" . pack('n', strlen($payload) + 2) . $payload;
        $jpeg = $this->jpegBytes($width, $height);

        return substr($jpeg, 0, 2) . $app1 . substr($jpeg, 2);
    }

    private function colorAt(\GdImage $image, int $x, int $y): array
    {
        $color = imagecolorat($image, $x, $y);

        return [($color >> 16) & 0xFF, ($color >> 8) & 0xFF, $color & 0xFF, ($color >> 24) & 0x7F];
    }

    public function test_velika_slika_se_smanjuje_i_cuva_kao_webp(): void
    {
        $this->post('/admin/services', $this->serviceData([
            'image' => UploadedFile::fake()->image('velika.jpg', 4000, 3000),
        ]))->assertRedirect(route('admin.services.index'));

        $service = Service::first();
        [, $info] = $this->storedImage($service);

        $this->assertStringStartsWith('services/', $service->image_path);
        $this->assertStringEndsWith('.webp', $service->image_path);
        $this->assertSame([1600, 1200, IMAGETYPE_WEBP], [$info[0], $info[1], $info[2]]);
        $this->assertCount(1, Storage::disk('public')->allFiles());
    }

    public function test_uspravna_slika_se_smanjuje_po_duzoj_strani(): void
    {
        $this->post('/admin/services', $this->serviceData([
            'image' => UploadedFile::fake()->image('uspravna.png', 1500, 3000),
        ]));

        [, $info] = $this->storedImage(Service::first());

        $this->assertSame([800, 1600], [$info[0], $info[1]]);
    }

    public function test_mala_slika_se_ne_povecava(): void
    {
        $this->post('/admin/services', $this->serviceData([
            'image' => UploadedFile::fake()->image('mala.png', 800, 600),
        ]));

        [, $info] = $this->storedImage(Service::first());

        $this->assertSame([800, 600, IMAGETYPE_WEBP], [$info[0], $info[1], $info[2]]);
    }

    public function test_slika_sa_telefona_se_okrece_i_gubi_skrivene_podatke(): void
    {
        // Sacuvano polozeno (levo crveno, desno plavo), a oznaka kaze: okreni 90 stepeni udesno
        $this->post('/admin/services', $this->serviceData([
            'image' => UploadedFile::fake()->createWithContent('telefon.jpg', $this->phoneJpeg(200, 100, 6)),
        ]))->assertRedirect(route('admin.services.index'));

        [$bytes, $info] = $this->storedImage(Service::first());
        $image = imagecreatefromstring($bytes);
        [$topRed, , $topBlue] = $this->colorAt($image, 50, 20);
        [$bottomRed, , $bottomBlue] = $this->colorAt($image, 50, 180);

        $this->assertSame([100, 200], [$info[0], $info[1]]);
        $this->assertGreaterThan(200, $topRed);
        $this->assertLessThan(60, $topBlue);
        $this->assertGreaterThan(200, $bottomBlue);
        $this->assertLessThan(60, $bottomRed);
        $this->assertStringNotContainsString('GPS-TAJNA-LOKACIJA', $bytes);
        $this->assertStringNotContainsString('Exif', $bytes);
    }

    public function test_slika_bez_oznake_okretanja_ostaje_ista(): void
    {
        $this->post('/admin/services', $this->serviceData([
            'image' => UploadedFile::fake()->createWithContent('obicna.jpg', $this->phoneJpeg(200, 100, 1)),
        ]));

        [, $info] = $this->storedImage(Service::first());

        $this->assertSame([200, 100], [$info[0], $info[1]]);
    }

    public function test_providan_png_ostaje_providan(): void
    {
        $png = imagecreatetruecolor(40, 40);
        imagealphablending($png, false);
        imagesavealpha($png, true);
        imagefill($png, 0, 0, imagecolorallocatealpha($png, 0, 0, 0, 127));
        imagefilledrectangle($png, 20, 20, 39, 39, imagecolorallocatealpha($png, 255, 0, 0, 0));
        ob_start();
        imagepng($png);
        $bytes = ob_get_clean();

        $this->post('/admin/services', $this->serviceData([
            'image' => UploadedFile::fake()->createWithContent('logo.png', $bytes),
        ]));

        [$stored] = $this->storedImage(Service::first());
        $image = imagecreatefromstring($stored);
        imagealphablending($image, false);

        $this->assertSame(127, $this->colorAt($image, 5, 5)[3]);
        $this->assertSame(0, $this->colorAt($image, 30, 30)[3]);
    }

    public function test_zamena_slike_brise_staru_tek_posle_uspeha(): void
    {
        $this->post('/admin/services', $this->serviceData([
            'image' => UploadedFile::fake()->image('prva.jpg', 1000, 800),
        ]));
        $service = Service::first();
        $oldPath = $service->image_path;

        $this->put('/admin/services/' . $service->id, $this->serviceData([
            'image' => UploadedFile::fake()->image('druga.jpg', 1200, 900),
        ]))->assertRedirect(route('admin.services.index'));

        $newPath = $service->fresh()->image_path;

        $this->assertNotSame($oldPath, $newPath);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($newPath);
        $this->assertCount(1, Storage::disk('public')->allFiles());
    }

    public function test_odbijena_nova_slika_ne_dira_staru(): void
    {
        $this->post('/admin/services', $this->serviceData([
            'image' => UploadedFile::fake()->image('prva.jpg', 1000, 800),
        ]));
        $service = Service::first();
        $oldPath = $service->image_path;

        config(['salon.image_max_megapixels' => 1]);

        $this->from('/admin/services/' . $service->id . '/edit')
            ->put('/admin/services/' . $service->id, $this->serviceData([
                'name' => 'Novo ime',
                'image' => UploadedFile::fake()->image('ogromna.jpg', 1300, 1000),
            ]))
            ->assertRedirect('/admin/services/' . $service->id . '/edit')
            ->assertSessionHasErrors(['image' => __('messages.service_image_too_large')]);

        $this->assertSame($oldPath, $service->fresh()->image_path);
        $this->assertSame('Izlivanje', $service->fresh()->name);
        Storage::disk('public')->assertExists($oldPath);
        $this->assertCount(1, Storage::disk('public')->allFiles());
    }

    public function test_uklanjanje_slike_brise_fajl(): void
    {
        $this->post('/admin/services', $this->serviceData([
            'image' => UploadedFile::fake()->image('prva.jpg', 1000, 800),
        ]));
        $service = Service::first();

        $this->put('/admin/services/' . $service->id, $this->serviceData(['remove_image' => 1]));

        $this->assertNull($service->fresh()->image_path);
        $this->assertCount(0, Storage::disk('public')->allFiles());
    }

    public function test_fajl_koji_nije_slika_se_odbija(): void
    {
        $this->post('/admin/services', $this->serviceData([
            'image' => UploadedFile::fake()->createWithContent('slika.jpg', '<?php echo "x";'),
        ]))->assertSessionHasErrors(['image' => __('messages.service_image_invalid')]);

        $this->assertSame(0, Service::count());
        $this->assertCount(0, Storage::disk('public')->allFiles());
    }

    public function test_slika_preko_10_mb_se_odbija(): void
    {
        $this->post('/admin/services', $this->serviceData([
            'image' => UploadedFile::fake()->image('velika.jpg', 100, 100)->size(11000),
        ]))->assertSessionHasErrors(['image' => __('messages.service_image_invalid')]);

        $this->assertSame(0, Service::count());
    }

    public function test_slika_koju_hosting_nije_primio_ima_jasnu_poruku(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'img');
        file_put_contents($path, $this->jpegBytes(10, 10));

        $this->post('/admin/services', $this->serviceData([
            'image' => new UploadedFile($path, 'velika.jpg', 'image/jpeg', UPLOAD_ERR_INI_SIZE, true),
        ]))->assertSessionHasErrors(['image' => __('messages.service_image_upload_failed')]);
    }

    public function test_prevelik_zahtev_ima_stranicu_na_srpskom(): void
    {
        $this->call('POST', '/admin/services', [], [], [], ['CONTENT_LENGTH' => 1024 ** 4])
            ->assertStatus(413)
            ->assertSee('Fajl je prevelik')
            ->assertSee('do 10 MB');
    }

    public function test_komanda_smanjuje_stare_slike_i_preskace_sredjene(): void
    {
        Storage::disk('public')->put('services/stara.jpg', $this->jpegBytes(3000, 2000));
        $service = Service::create($this->serviceData(['image_path' => 'services/stara.jpg']));

        $this->artisan('slike:smanji')
            ->expectsOutputToContain('Smanjeno: 1, vec sredjeno: 0, problem: 0')
            ->assertExitCode(0);

        $newPath = $service->fresh()->image_path;
        [, $info] = $this->storedImage($service->fresh());

        Storage::disk('public')->assertMissing('services/stara.jpg');
        $this->assertStringEndsWith('.webp', $newPath);
        $this->assertSame([1600, 1067], [$info[0], $info[1]]);

        $this->artisan('slike:smanji')
            ->expectsOutputToContain('Smanjeno: 0, vec sredjeno: 1, problem: 0')
            ->assertExitCode(0);
        $this->assertSame($newPath, $service->fresh()->image_path);
    }

    public function test_komanda_javlja_kad_fajla_nema(): void
    {
        Service::create($this->serviceData(['image_path' => 'services/nestala.jpg']));

        $this->artisan('slike:smanji')
            ->expectsOutputToContain('Nema fajla za uslugu "Izlivanje"')
            ->assertExitCode(1);
    }
}
