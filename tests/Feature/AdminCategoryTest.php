<?php

namespace Tests\Feature;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCategoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAsAdmin();
    }

    public function test_dodavanje_kategorije_prikazuje_poruku_a_ne_kljuc(): void
    {
        $messages = require lang_path('sr/messages.php');

        $this->post('/admin/categories', ['name' => 'Nokti', 'sort_order' => 0, 'is_active' => 1])
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('success', $messages['category_created']);

        $this->assertDatabaseHas('categories', ['name' => 'Nokti']);
    }

    public function test_kategorija_ne_moze_sama_sebi_da_bude_roditelj(): void
    {
        $category = Category::create(['name' => 'Nokti', 'sort_order' => 0, 'is_active' => true]);

        $this->from('/admin/categories/' . $category->id . '/edit')
            ->put('/admin/categories/' . $category->id, ['name' => 'Nokti', 'parent_id' => $category->id])
            ->assertRedirect('/admin/categories/' . $category->id . '/edit')
            ->assertSessionHasErrors('parent_id');

        $this->assertNull($category->fresh()->parent_id);
    }

    public function test_potkategorija_ne_moze_da_postane_roditelj_svog_roditelja(): void
    {
        $parent = Category::create(['name' => 'Nokti', 'sort_order' => 0, 'is_active' => true]);
        $child = Category::create(['name' => 'Gel', 'parent_id' => $parent->id, 'sort_order' => 0, 'is_active' => true]);

        $this->from('/admin/categories/' . $parent->id . '/edit')
            ->put('/admin/categories/' . $parent->id, ['name' => 'Nokti', 'parent_id' => $child->id])
            ->assertSessionHasErrors('parent_id');

        $this->assertNull($parent->fresh()->parent_id);
    }

    public function test_dozvoljen_roditelj_se_cuva(): void
    {
        $parent = Category::create(['name' => 'Nokti', 'sort_order' => 0, 'is_active' => true]);
        $other = Category::create(['name' => 'Pedikir', 'sort_order' => 0, 'is_active' => true]);

        $this->put('/admin/categories/' . $other->id, ['name' => 'Pedikir', 'parent_id' => $parent->id, 'is_active' => 1])
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame($parent->id, $other->fresh()->parent_id);
    }
}
