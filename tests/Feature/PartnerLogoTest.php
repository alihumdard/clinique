<?php

namespace Tests\Feature;

use App\Models\Partner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A logo uploaded from the admin is a stored path; the bundled artwork is a
 * bare name. The home page's grid read both as a bundled name, and an
 * uploaded logo came out as a broken image.
 */
class PartnerLogoTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_uploaded_logo_is_served_from_storage_on_the_home_page(): void
    {
        $partner = Partner::create([
            'name' => 'SANEM',
            'slug' => 'sanem',
            'logo' => 'images/partenaires/sanem.jpeg',
            'status' => 'published',
            'is_visible' => true,
        ]);

        $this->assertStringEndsWith('/storage/images/partenaires/sanem.jpeg', $partner->logoSrc());

        $this->get('/')
            ->assertOk()
            ->assertSee('/storage/images/partenaires/sanem.jpeg', false)
            ->assertDontSee('images/partners/images/', false);
    }

    public function test_a_bundled_logo_keeps_its_own_folder(): void
    {
        $partner = new Partner(['logo' => 'uam']);

        $this->assertStringEndsWith('/images/partners/uam.png', $partner->logoSrc());
        $this->assertNull((new Partner)->logoSrc());
    }
}
