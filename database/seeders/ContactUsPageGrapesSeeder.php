<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

class ContactUsPageGrapesSeeder extends Seeder
{
    /**
     * Applies the official Contact Us layout (map + office + live form) to the CMS page.
     * Safe to re-run when refreshing design from database/seeders/data/contact_us_grapes.html.
     */
    public function run(): void
    {
        $dataDir = database_path('seeders/data');
        $html = file_get_contents($dataDir.'/contact_us_grapes.html');

        Page::updateOrCreate(
            ['slug' => 'contact-us'],
            [
                'parent_page_id' => null,
                'album_id' => null,
                'name' => 'Contact Us',
                'label' => 'Contact Us',
                'contents' => '',
                'grapes_html' => trim($html),
                'grapes_css' => '',
                'grapes_js' => '',
                'content_type' => 'grapes',
                'status' => 'published',
                'page_type' => 'default',
                'user_id' => 1,
            ]
        );
    }
}