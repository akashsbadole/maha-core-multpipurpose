<?php

namespace Tests\Feature;

use Tests\TestCase;

class LocaleTest extends TestCase
{
    public function test_locale_switch_is_saved_and_changes_landing_copy(): void
    {
        $this->from('/landing')
            ->get('/lang/hi')
            ->assertRedirect('/landing')
            ->assertSessionHas('locale', 'hi');

        $this->get('/landing')
            ->assertOk()
            ->assertSee('मुफ़्त शुरू करें')
            ->assertDontSee('मोफत सुरू करा');
    }

    public function test_landing_language_switcher_offers_all_three_locales_with_active_state(): void
    {
        $labels = ['mr' => 'मराठी', 'hi' => 'हिंदी', 'en' => 'English'];

        foreach ($labels as $locale => $label) {
            $response = $this->withSession(['locale' => $locale])->get('/landing')->assertOk();

            foreach ($labels as $href => $visible) {
                $response->assertSee('href="' . route('lang.switch', $href) . '"', false);
                $response->assertSee($visible);
            }

            $response->assertSee(
                'href="' . route('lang.switch', $locale) . '" lang="' . $locale . '" class="lp-lang-active"',
                false
            );
        }
    }

    public function test_landing_shows_all_business_type_tabs_and_panels(): void
    {
        $response = $this->withSession(['locale' => 'en'])->get('/landing')->assertOk();

        foreach (['Coaching', 'Gym', 'Events', 'Tailor', 'Salon', 'Agri Inputs', 'Dairy', 'Transport', 'Builder', 'Studio', 'Broker', 'Driving school'] as $tab) {
            $response->assertSee($tab);
        }

        foreach (['Coaching classes', 'Gym & yoga', 'Wedding halls & events', 'Tailors & boutiques', 'Salons & local services', 'Agri input dealers', 'Dairy & produce traders', 'Small transport operators', 'Builders & contractors', 'Photographers & studios', 'Property brokers', 'Driving schools'] as $title) {
            $response->assertSee($title);
        }

        $response->assertDontSee("{ {'landing.tab_", false);
    }

    public function test_driving_school_module_copy_is_translated_on_landing_page(): void
    {
        foreach ([
            'en' => 'Driving schools',
            'mr' => 'ड्रायव्हिंग स्कूल व्यवस्थापन',
            'hi' => 'ड्राइविंग स्कूल प्रबंधन',
        ] as $locale => $title) {
            $this->withSession(['locale' => $locale])
                ->get('/landing')
                ->assertOk()
                ->assertSee($title);
        }
    }

    public function test_faq_only_shows_questions_in_the_selected_language(): void
    {
        foreach (['en', 'mr', 'hi'] as $locale) {
            $this->withSession(['locale' => $locale])
                ->get('/landing')
                ->assertOk()
                ->assertSee(__('landing.faq_q1', [], $locale))
                ->assertDontSee(__('landing.faq_q1_alt', [], $locale));
        }
    }

    public function test_guest_layout_language_link_cycles_to_the_next_locale(): void
    {
        $cases = [
            'en' => ['mr', 'Switch language to Marathi'],
            'mr' => ['hi', 'हिंदीत भाषा बदला'],
            'hi' => ['en', 'भाषा अंग्रेज़ी में बदलें'],
        ];

        foreach ($cases as $locale => [$next, $ariaLabel]) {
            $this->withSession(['locale' => $locale])
                ->get('/login')
                ->assertOk()
                ->assertSee('href="' . route('lang.switch', $next) . '"', false)
                ->assertSee($ariaLabel);
        }
    }

    public function test_unknown_locale_is_rejected(): void
    {
        $this->get('/lang/fr')->assertNotFound();

        $this->assertFalse(session()->has('locale'));
    }
}
