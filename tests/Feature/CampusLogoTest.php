<?php

namespace Tests\Feature;

use App\Models\Campus;
use Tests\TestCase;

class CampusLogoTest extends TestCase
{
    public function test_known_campuses_render_their_logo_and_readable_code(): void
    {
        foreach (['UBSI' => 'ubsi.png', 'UNM' => 'unm.png', 'CU' => 'cu.png'] as $code => $file) {
            $campus = Campus::factory()->make(['code' => $code]);

            $this->blade('<x-campus-label :campus="$campus" />', compact('campus'))
                ->assertSee('images/campuses/'.$file)
                ->assertSee($code)
                ->assertSee('width="24"', false);
        }
    }

    public function test_unknown_and_missing_campuses_do_not_render_broken_images(): void
    {
        $campus = Campus::factory()->make(['code' => 'OTHER']);

        $this->blade('<x-campus-label :campus="$campus" />', compact('campus'))
            ->assertSee('OTHER')->assertDontSee('<img', false);
        $this->blade('<x-campus-label />')->assertSee('—')->assertDontSee('<img', false);
    }

    public function test_pdf_uses_local_logo_path_and_full_campus_name(): void
    {
        $campus = Campus::factory()->make(['code' => 'UBSI', 'name' => 'Universitas Bina Sarana Informatika']);

        $this->blade('<x-campus-label :campus="$campus" :pdf="true" :full-name="true" />', compact('campus'))
            ->assertSee(public_path('images/campuses/ubsi.png'))
            ->assertSee('Universitas Bina Sarana Informatika (UBSI)');
    }

    public function test_campus_selector_preserves_native_control_and_renders_logo_preview(): void
    {
        $campuses = collect([Campus::factory()->make(['id' => 7, 'code' => 'UNM'])]);

        $this->blade('<x-campus-select :campuses="$campuses"><select name="campus"><option value="7">UNM</option></select></x-campus-select>', compact('campuses'))
            ->assertSee('<select name="campus">', false)
            ->assertSee('images/campuses/unm.png')
            ->assertSee('data-campus-id="7"', false)
            ->assertSee('width="20"', false);
    }
}
