<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    /** group => key => [label, type, rules, help] */
    public static function fields(): array
    {
        return [
            'Company' => [
                'site_name' => ['Company name', 'text', 'required|string|max:120'],
                'brand_line1' => ['Logo text, line 1', 'text', 'required|string|max:40'],
                'brand_line2' => ['Logo text, line 2', 'text', 'nullable|string|max:40'],
                'slogan' => ['Slogan', 'textarea', 'nullable|string|max:200'],
                'footer_copyright' => ['Footer: after the year', 'text', 'nullable|string|max:200'],
                'footer_tagline' => ['Footer: right side', 'text', 'nullable|string|max:200'],
            ],
            'Contact' => [
                'email' => ['Public email', 'text', 'required|email'],
                'phones' => ['Phone numbers, one per line', 'textarea', 'nullable|string|max:300'],
                'whatsapp_number' => ['WhatsApp button number', 'text', 'nullable|string|max:25', 'With country code. Leave empty to hide the button.'],
                'address' => ['Office address as shown', 'textarea', 'nullable|string|max:400'],
                'location_text' => ['Location under the logo', 'textarea', 'nullable|string|max:200'],
                'map_embed_url' => ['Google Maps embed address', 'text', ['nullable', 'max:2000', 'regex:~^https://www\.google\.com/maps/embed~'], 'In Google Maps choose Share, Embed a map, and copy only the address inside src="...".'],
                'map_label' => ['Label on the drawn map', 'textarea', 'nullable|string|max:120'],
            ],
            'Enquiries' => [
                'notify_email' => ['Send new enquiries to', 'text', 'nullable|email', 'Leave empty to use the public email.'],
                'send_acknowledgement' => ['Email a confirmation to the visitor', 'toggle', 'boolean'],
            ],
            'Business details for search engines' => [
                'business_description' => ['Description', 'textarea', 'nullable|string|max:600'],
                'alternate_names' => ['Other names, one per line', 'textarea', 'nullable|string|max:400'],
                'street_address' => ['Street address', 'text', 'nullable|string|max:255'],
                'locality' => ['City', 'text', 'nullable|string|max:120'],
                'region' => ['State', 'text', 'nullable|string|max:120'],
                'postal_code' => ['PIN code', 'text', 'nullable|string|max:12'],
                'latitude' => ['Latitude', 'text', 'nullable|numeric|between:-90,90', 'Use the exact position of the office, or leave both empty.'],
                'longitude' => ['Longitude', 'text', 'nullable|numeric|between:-180,180'],
                'founder_name' => ['Founder', 'text', 'nullable|string|max:120'],
                'founder_title' => ['Founder title', 'text', 'nullable|string|max:120'],
                'areas_served' => ['Areas served, one per line', 'textarea', 'nullable|string|max:500'],
                'social_links' => ['Social profile addresses, one per line', 'textarea', 'nullable|string|max:1500'],
                'logo' => ['Logo image', 'image', 'nullable|string|max:500'],
                'default_share_image' => ['Default sharing image', 'image', 'nullable|string|max:500'],
                'robots_txt' => ['robots.txt', 'textarea', 'nullable|string|max:3000', 'The sitemap line is added automatically. A wrong rule can remove the site from Google.'],
            ],
        ];
    }

    public function edit()
    {
        $this->authorize('settings.manage');

        return view('admin.settings', ['groups' => self::fields()]);
    }

    public function update(Request $request)
    {
        $this->authorize('settings.manage');
        $rules = $names = [];
        foreach (self::fields() as $fields) {
            foreach ($fields as $key => $field) {
                $rules[$key] = $field[2];
                $names[$key] = strtolower($field[0]);
            }
        }
        $request->merge(['send_acknowledgement' => $request->boolean('send_acknowledgement') ? '1' : '0']);
        $data = $request->validate($rules, [], $names);
        $old = Setting::cached();
        $changed = [];
        foreach (array_keys($rules) as $key) {
            $value = isset($data[$key]) ? str_replace("\r\n", "\n", (string) $data[$key]) : null;
            if (($old[$key] ?? null) !== $value) {
                Setting::put($key, $value);
                $changed[] = $key;
            }
        }
        if ($changed) {
            ActivityLog::record('settings', null, 'Changed settings: ' . implode(', ', $changed));
        }

        return back()->with('success', 'Settings saved.');
    }
}
