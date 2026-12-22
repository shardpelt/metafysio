<?php

// The texts of the site that the practice may rewrite: group => name => how it is edited, and our own
// text until then. Ours is English here; its translations are in lang/, like every other text.
// What only the practice knows has no text of ours, and stays off the site until it is filled in.
//
// With 'format' (phone or email) a text is checked and is the same in every language.
// On a page: {{ $texts['home.headline'] }}

return [

    'home' => [
        'headline' => ['label' => 'Headline', 'max' => 30, 'default' => 'Move beyond'],
        'headline_end' => ['label' => 'End of the headline, in colour', 'max' => 20, 'default' => 'pain.'],
        'introduction' => ['label' => 'Introduction', 'max' => 200, 'default' => 'Mind, spine and movement, treated as one system. Modern physiotherapy in Aruba.', 'multiline' => true],
    ],

    'steps' => [
        'first' => ['label' => 'Step 1', 'max' => 30, 'default' => 'Book'],
        'first_text' => ['label' => 'Step 1, explained', 'max' => 160, 'default' => 'Send a message or call, and we find a time that suits you.', 'multiline' => true],
        'second' => ['label' => 'Step 2', 'max' => 30, 'default' => 'Assess'],
        'second_text' => ['label' => 'Step 2, explained', 'max' => 160, 'default' => 'Full movement and nerve screening, no guesswork.', 'multiline' => true],
        'third' => ['label' => 'Step 3', 'max' => 30, 'default' => 'Rebuild'],
        'third_text' => ['label' => 'Step 3, explained', 'max' => 160, 'default' => 'Hands-on treatment plus a plan that fits your life.', 'multiline' => true],
    ],

    'method' => [
        'title' => ['label' => 'Title', 'max' => 40, 'default' => 'Brain. Spine. Body.'],
        'text' => ['label' => 'Text', 'max' => 400, 'default' => '“Meta” means beyond. We look past the sore spot to the nervous system driving it, then rebuild how you move.', 'multiline' => true],
        'facts' => ['label' => 'Facts, one per line. The first word is shown large', 'max' => 300, 'default' => "1:1 Personal treatment\n360° Whole-body approach\n0 Cookie-cutter plans", 'multiline' => true],
    ],

    'contact' => [
        'phone' => ['label' => 'Phone', 'max' => 20, 'default' => '', 'format' => 'phone'],
        'whatsapp' => ['label' => 'WhatsApp number', 'max' => 20, 'default' => '', 'format' => 'phone'],
        'email' => ['label' => 'Email', 'max' => 100, 'default' => '', 'format' => 'email'],
        'address' => ['label' => 'Address', 'max' => 200, 'default' => '', 'multiline' => true],
        'hours' => ['label' => 'Opening hours', 'max' => 200, 'default' => '', 'multiline' => true],
    ],

];
