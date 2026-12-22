<?php

/*
 * Page section types. "view" is resources/views/site/sections/{type}.blade.php.
 * Field types: text, lines (short text with *accent* and line breaks), textarea,
 * richtext, image, url, number, repeater (with "fields").
 */

$heading = ['eyebrow' => ['Small heading', 'text'], 'heading' => ['Heading', 'lines']];
$button = ['button_label' => ['Button label', 'text'], 'button_url' => ['Button link', 'url']];
$image = ['image' => ['Image', 'image'], 'image_alt' => ['Image description (alt text)', 'text']];

return [
    'hero' => ['label' => 'Hero', 'fields' => [
        'eyebrow' => ['Small heading (left)', 'text'],
        'eyebrow_right' => ['Small heading (right)', 'text'],
        'heading' => ['Main heading (H1)', 'lines'],
        'text' => ['Description', 'lines'],
        'image' => ['Background image', 'image'],
        'image_alt' => ['Image description (alt text)', 'text'],
        'button_label' => ['Main button label', 'text'],
        'button_url' => ['Main button link', 'url'],
        'button2_label' => ['Second button label', 'text'],
        'button2_url' => ['Second button link', 'url'],
        'foot_left' => ['Bottom line, left', 'text'],
        'foot_right' => ['Bottom line, right', 'text'],
    ]],
    'intro' => ['label' => 'About / introduction', 'fields' => $heading + [
        'link_label' => ['Link label', 'text'],
        'link_url' => ['Link', 'url'],
        'lead' => ['Lead sentence', 'lines'],
        'text' => ['Text', 'lines'],
        'meta_label' => ['Fact label', 'text'],
        'meta_value' => ['Fact', 'text'],
    ] + $image],
    'services' => ['label' => 'Services grid', 'note' => 'The cards come from Services. Show or hide a card with its "Show on homepage" switch.', 'fields' => $heading + [
        'text' => ['Text', 'lines'],
        'card_url' => ['Card link while a service has no page text yet', 'url'],
    ]],
    'projects' => ['label' => 'Selected projects', 'note' => 'Shows the first five featured portfolio projects, in display order.', 'fields' => $heading + [
        'text' => ['Text', 'lines'],
        'link_label' => ['Link label', 'text'],
        'link_url' => ['Link', 'url'],
        'card_url' => ['Card link while a project has no page text yet', 'url'],
        'card_action' => ['Text on each card', 'text'],
        'note' => ['Note under the projects', 'textarea'],
    ]],
    'statement' => ['label' => 'Approach statement', 'fields' => $heading + ['text' => ['Text', 'lines']] + $button + ['image' => ['Background image', 'image']]],
    'values' => ['label' => 'Values / why us', 'fields' => $heading + [
        'items' => ['Values', 'repeater', 'fields' => ['title' => ['Title', 'text'], 'text' => ['Text', 'textarea']]],
    ]],
    'team' => ['label' => 'Team', 'note' => 'Active people from Team members with a photo are listed below the text.', 'fields' => $heading + [
        'text' => ['First paragraph', 'lines'],
        'text2' => ['Second paragraph', 'lines'],
        'link_label' => ['Link label', 'text'],
        'link_url' => ['Link', 'url'],
        'caption' => ['Photo caption', 'text'],
    ] + $image],
    'quote_band' => ['label' => 'Call-to-action band', 'fields' => $heading + ['text' => ['Text', 'lines']] + $button],
    'estimator' => ['label' => 'Project enquiry planner', 'fields' => $heading + [
        'text' => ['Text', 'lines'],
        'fine_print' => ['Fine print', 'lines'],
        'form_title' => ['Form title', 'text'],
        'button_label' => ['Button label', 'text'],
        'hint' => ['Hint under the button', 'text'],
    ]],
    'contact' => ['label' => 'Contact', 'note' => 'Email, phones and address come from Settings.', 'fields' => $heading + [
        'form_title' => ['Form title', 'text'],
        'button_label' => ['Button label', 'text'],
        'hint' => ['Hint under the button', 'text'],
        'map_title' => ['Map caption', 'text'],
        'map_note' => ['Map note', 'text'],
    ]],
    'rich_text' => ['label' => 'Text', 'fields' => ['heading' => ['Heading', 'lines'], 'body' => ['Text', 'richtext']]],
    'faqs' => ['label' => 'Questions and answers', 'fields' => $heading + [
        'items' => ['Questions', 'repeater', 'fields' => ['question' => ['Question', 'text'], 'answer' => ['Answer', 'textarea']]],
    ]],
    'testimonials' => ['label' => 'Testimonials', 'note' => 'Shows approved, featured testimonials.', 'fields' => $heading],
];
