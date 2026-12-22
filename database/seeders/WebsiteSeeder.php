<?php

namespace Database\Seeders;

use App\Models\ArticleCategory;
use App\Models\LeadSource;
use App\Models\Menu;
use App\Models\Page;
use App\Models\PortfolioCategory;
use App\Models\PortfolioProject;
use App\Models\Redirect;
use App\Models\Service;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** The content of the original static homepage. Runs once; it never overwrites edited content. */
class WebsiteSeeder extends Seeder
{
    private const IMG = 'https://images.unsplash.com/photo-';

    public function run()
    {
        if (Page::home()) {
            $this->command && $this->command->info('Website content is already there. Nothing changed.');

            return;
        }

        DB::transaction(function () {
            $this->settings();
            $this->menus();
            $this->services();
            $this->portfolio();
            $this->home();
            foreach (['Architecture', 'Interior Design', 'Home Design', 'Construction', 'Landscape Design', 'Residential Projects', 'Commercial Architecture', 'Materials and Finishes', 'Design Inspiration', 'Local Architecture Guides'] as $i => $name) {
                ArticleCategory::create(['name' => $name, 'slug' => Str::slug($name), 'position' => $i + 1]);
            }
            foreach (['Website direct', 'Organic search', 'Social media', 'Referral', 'Paid ads', 'Phone call', 'Walk in'] as $name) {
                LeadSource::create(['name' => $name, 'slug' => Str::slug($name)]);
            }
            Redirect::create(['from_path' => '/index.html', 'to_url' => '/', 'status_code' => 301, 'reason' => 'Address of the old static page']);
        });
    }

    private function image(string $id, int $width, int $quality = 85): string
    {
        return self::IMG . $id . '?auto=format&fit=crop&w=' . $width . '&q=' . $quality;
    }

    private function settings(): void
    {
        $settings = [
            'site_name' => 'Stambros Architects',
            'brand_line1' => 'STAMBROS',
            'brand_line2' => 'ARCHITECTS',
            'slogan' => "Sustainable Spaces,\nTimeless Design.",
            'footer_copyright' => 'Stambros Architects. All rights reserved.',
            'footer_tagline' => 'Designed around better spaces.',
            'email' => 'contact@stambrosgroup.com',
            'phones' => "+91 7038229223\n+91 9834808614",
            'whatsapp_number' => '917038229223',
            'address' => 'Flat No. 1, Rameshwar Tower, Opp. SBI Bank, Jai Vishwabharati Colony, Chh. Sambhajinagar (Aurangabad), 431005, Maharashtra, India',
            'location_text' => "Chhatrapati Sambhajinagar (Aurangabad)\nMaharashtra, India",
            'map_label' => "CHHATRAPATI\nSAMBHAJINAGAR (AURANGABAD)",
            'send_acknowledgement' => '1',
            'business_description' => 'Stambros Architects is a design-led architecture and interior design practice in Chhatrapati Sambhajinagar (Aurangabad), Maharashtra, founded by Ar. Yogesh B. Nikam. We deliver residential architecture, interior design, landscape design and turnkey projects across Maharashtra.',
            'alternate_names' => "Stambros\nStambros Group",
            'street_address' => 'Flat No. 1, Rameshwar Tower, Opp. SBI Bank, Jai Vishwabharati Colony',
            'locality' => 'Chhatrapati Sambhajinagar (Aurangabad)',
            'region' => 'Maharashtra',
            'postal_code' => '431005',
            'latitude' => '19.8762',
            'longitude' => '75.3433',
            'founder_name' => 'Ar. Yogesh B. Nikam',
            'founder_title' => 'Principal Architect',
            'areas_served' => "Chhatrapati Sambhajinagar\nAurangabad\nMaharashtra",
            'default_share_image' => $this->image('1600607687939-ce8a6c25118c', 1600),
        ];
        foreach ($settings as $key => $value) {
            Setting::put($key, $value);
        }
    }

    private function menus(): void
    {
        $header = Menu::create(['name' => 'Header', 'location' => 'header']);
        foreach (['About' => '#about', 'Services' => '#services', 'Projects' => '#projects', 'Our Approach' => '#approach', 'Team' => '#team', 'Contact' => '#contact'] as $label => $url) {
            $header->items()->create(['label' => $label, 'url' => $url, 'position' => $header->items()->count() + 1]);
        }
        $header->items()->create(['label' => 'Discuss a project', 'url' => '#contact', 'style' => 'button', 'position' => 7]);
        $footer = Menu::create(['name' => 'Footer', 'location' => 'footer']);
        $footer->items()->create(['label' => 'Privacy', 'url' => '#contact', 'position' => 1]);
        $footer->items()->create(['label' => 'Terms', 'url' => '#contact', 'position' => 2]);
    }

    private function services(): void
    {
        $services = [
            ['Architecture & Planning', "Architecture\n& Planning", '⌂', 'Spaces planned around light, proportion, context and everyday life.', 'architecture-and-planning'],
            ['Interior Design', "Interior\nDesign", '▱', 'Layered, functional interiors with a clear sense of material and mood.', 'interior-design'],
            ['Landscape Design', "Landscape\nDesign", '♧', 'Outdoor environments that connect architecture with nature.', 'landscape-design'],
            ['Turnkey Projects', "Turnkey\nProjects", '⌑', 'Coordinated design and execution for a more seamless journey.', 'turnkey-projects'],
            ['Builders & Developers', "Builders &\nDevelopers", '▥', 'Design collaboration and planning support for developments.', 'builders-and-developers'],
            ['Commercial Projects', "Commercial\nProjects", '▦', 'Distinctive spaces designed for customers, teams and business.', 'commercial-projects'],
        ];
        foreach ($services as $i => [$name, $heading, $icon, $summary, $slug]) {
            Service::create(['name' => $name, 'slug' => $slug, 'card_heading' => $heading, 'icon' => $icon, 'summary' => $summary, 'position' => $i + 1, 'is_featured' => true, 'status' => 'published']);
        }
    }

    private function portfolio(): void
    {
        $categories = [];
        foreach (['Architecture & Planning', 'Interior Design', 'Commercial / Hospitality'] as $i => $name) {
            $categories[] = PortfolioCategory::create(['name' => $name, 'slug' => Str::slug(str_replace('&', 'and', $name)), 'position' => $i + 1])->id;
        }
        $place = 'ARCHITECTURE & PLANNING · CHHATRAPATI SAMBHAJINAGAR (AURANGABAD)';
        $projects = [
            [0, 'Residential architecture', $place, '1600607687939-ce8a6c25118c', 1500, 'Stambros Architects — modern residence with clean geometric architecture, Chhatrapati Sambhajinagar'],
            [1, 'Contemporary living', 'INTERIOR DESIGN', '1600210492486-724fe5c67fb0', 1100, 'Stambros Architects — elegant contemporary residential interior'],
            [2, 'Hotel Garva — Pure Veg Family Restaurant', 'COMMERCIAL / HOSPITALITY', '1414235077428-338989a2e8c0', 1000, 'Stambros Architects — Hotel Garva Pure Veg Family Restaurant interior design'],
            [1, 'Warm minimal residence', 'INTERIOR DESIGN', '1600566753086-00f18fb6b3ea', 1000, 'Stambros Architects — minimalist home interior with natural finishes'],
            [0, 'Residential planning', $place, '1600607687644-c7171b42498f', 1000, 'Stambros Architects — modern home exterior and garden, Aurangabad'],
        ];
        foreach ($projects as $i => [$category, $title, $label, $photo, $width, $alt]) {
            PortfolioProject::create([
                'portfolio_category_id' => $categories[$category], 'title' => $title, 'slug' => Str::slug(Str::before($title, ' — ')), 'card_label' => $label,
                'featured_image' => $this->image($photo, $width), 'image_alt' => $alt, 'position' => $i + 1, 'is_featured' => true, 'status' => 'published',
            ]);
        }
    }

    private function home(): void
    {
        $page = Page::create(['title' => 'Home', 'slug' => 'home', 'template' => 'home', 'is_system' => true, 'status' => 'published']);
        $page->seo()->create([
            'title' => 'Stambros Architects — Architecture & Interior Design | Chhatrapati Sambhajinagar',
            'description' => 'Stambros Architects — architecture and interior design firm in Chhatrapati Sambhajinagar (Aurangabad), Maharashtra. Founded by Ar. Yogesh B. Nikam. Residential, commercial, landscape & turnkey projects across Chhatrapati Sambhajinagar (Aurangabad) and Maharashtra.',
            'related_keywords' => 'Stambros Architects, Stambros, stambros architects aurangabad, stambros architects chhatrapati sambhajinagar, stambros architects sambhajinagar, Yogesh Nikam architect, architect aurangabad, architect sambhajinagar, interior designer aurangabad, interior designer sambhajinagar, architecture firm maharashtra, residential architect aurangabad, residential architect chhatrapati sambhajinagar, turnkey projects aurangabad, turnkey projects sambhajinagar, stambrosgroup, stambros group',
            'og_title' => 'Stambros Architects — Architecture & Interior Design, Chhatrapati Sambhajinagar',
            'og_description' => 'Stambros Architects: thoughtful architecture, interiors, landscape & turnkey projects in Chhatrapati Sambhajinagar (Aurangabad), Maharashtra. Led by Ar. Yogesh B. Nikam.',
            'og_image' => $this->image('1600607687939-ce8a6c25118c', 1600),
        ]);

        $sections = [
            'hero' => [
                'eyebrow' => 'STAMBROS ARCHITECTS', 'eyebrow_right' => 'CHHATRAPATI SAMBHAJINAGAR (AURANGABAD)',
                'heading' => "Spaces that feel\nlike *they belong.*",
                'text' => "Thoughtful architecture. Considered interiors.\n A lasting relationship between people and place.",
                'image' => $this->image('1600607687939-ce8a6c25118c', 2200, 90), 'image_alt' => 'Contemporary luxury residence with landscaped garden',
                'button_label' => 'Explore our work', 'button_url' => '#projects', 'button2_label' => 'Start a conversation', 'button2_url' => '#contact',
                'foot_left' => '01 / 04', 'foot_right' => 'Architecture · Interiors · Landscape · Turnkey',
            ],
            'intro' => [
                'eyebrow' => 'A practice built around people', 'heading' => "Good design is\n*felt every day.*",
                'link_label' => 'Discover our approach', 'link_url' => '#approach',
                'lead' => 'We are **Stambros Architects** — a design-led practice creating spaces with clarity, character and purpose.',
                'text' => 'From the first sketch to the final detail, we bring architecture, interior design and execution thinking together. Our work is guided by context, thoughtful planning and a belief that beautiful spaces should work beautifully, too.',
                'meta_label' => 'Based in', 'meta_value' => 'Chhatrapati Sambhajinagar (Aurangabad), Maharashtra',
                'image' => $this->image('1600607687920-4e2a09cf159d', 1400), 'image_alt' => 'Stambros Architects — warm contemporary living room with natural materials',
            ],
            'services' => [
                'eyebrow' => 'What we do', 'heading' => "One vision.\n*Many possibilities.*",
                'text' => 'From a single room to a complete development, Stambros Architects shapes every project around its purpose, people and place.', 'card_url' => '#contact',
            ],
            'projects' => [
                'eyebrow' => 'Selected work', 'heading' => "Made with intention.\n*Built to belong.*",
                'text' => 'A growing collection of residential, interior and hospitality work from Stambros Architects.',
                'link_label' => 'Enquire about a project', 'link_url' => '#contact', 'card_url' => '#contact', 'card_action' => 'Explore project ↗',
                'note' => 'Portfolio structure: 6 architecture & planning projects, 6 interior projects and 1 commercial / hospitality project. Replace these visual placeholders with approved Stambros project photography and individual project pages before launch.',
            ],
            'statement' => [
                'eyebrow' => 'The Stambros Architects approach', 'heading' => "Design with purpose.\n*Deliver with care.*",
                'text' => 'We believe the best spaces balance imagination with practical thinking — and thoughtful design with dependable execution.',
                'button_label' => "Tell us what you're imagining", 'button_url' => '#contact', 'image' => $this->image('1600607687920-4e2a09cf159d', 2000),
            ],
            'values' => [
                'eyebrow' => 'Why Stambros Architects', 'heading' => "Good spaces are never\n*an accident.*",
                'items' => [
                    ['title' => 'Context-led thinking', 'text' => 'Design decisions informed by site, climate, culture and the people who use the space.'],
                    ['title' => 'Sustainable by intent', 'text' => 'Considered choices around materials, daylight, comfort and long-term usefulness.'],
                    ['title' => 'Detail in every stage', 'text' => 'Careful planning and coordination from early concepts through execution.'],
                    ['title' => 'A connected process', 'text' => 'A joined-up view of design, materials, workmanship and project management.'],
                ],
            ],
            'team' => [
                'eyebrow' => 'People behind the practice', 'heading' => "Design is a\n*team effort.*",
                'text' => 'Led by Principal Architect **Ar. Yogesh B. Nikam**, **Stambros Architects** brings together design thinking, technical understanding and a collaborative spirit.',
                'text2' => 'We work closely with clients and project partners to make each brief clear, considered and achievable.',
                'link_label' => 'Meet us / Start a conversation', 'link_url' => '#contact', 'caption' => 'Ideas take shape together.',
                'image' => $this->image('1524758631624-e2822e304c36', 1200), 'image_alt' => 'Stambros Architects studio — ideas take shape together',
            ],
            'quote_band' => [
                'eyebrow' => 'Your next chapter starts here', 'heading' => 'Have a place in mind?', 'text' => "Let's turn your ideas into a thoughtful space.",
                'button_label' => 'Discuss your project', 'button_url' => '#contact',
            ],
            'estimator' => [
                'eyebrow' => 'A first step', 'heading' => "Let's understand\n*your project.*",
                'text' => 'Share a few details to help us understand the scale and type of work you have in mind. The Stambros Architects team can follow up with the right questions and next steps.',
                'fine_print' => 'This is an enquiry planner, not a price quotation. Project costs depend on scope, specifications, design and site conditions. No unapproved package rates are used.',
                'form_title' => 'PROJECT ENQUIRY', 'button_label' => 'Send project enquiry', 'hint' => 'Your details go straight to our team.',
            ],
            'contact' => [
                'eyebrow' => 'Get in touch', 'heading' => "Let's talk about\nwhat's possible.", 'form_title' => 'Send an enquiry', 'button_label' => 'Send enquiry',
                'hint' => 'Your details go straight to our team.', 'map_title' => 'Stambros Architects — Office location', 'map_note' => 'Add the verified Google Maps embed / share link before launch.',
            ],
        ];
        $position = 0;
        foreach ($sections as $type => $content) {
            $page->sections()->create(['type' => $type, 'name' => config("sections.$type.label"), 'content' => $content, 'position' => ++$position, 'is_visible' => true]);
        }
    }
}
