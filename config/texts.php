<?php

// The texts of the site that the practice may rewrite: group => name => how it is edited, and our own
// text until then. Ours is English here; its translations are in lang/, like every other text.
// On a page: {{ $texts['home.headline'] }}

return [

    'home' => [
        'headline' => ['label' => 'Headline', 'max' => 30, 'default' => 'Move beyond'],
        'headline_end' => ['label' => 'End of the headline, in colour', 'max' => 20, 'default' => 'pain.'],
        'introduction' => ['label' => 'Introduction', 'max' => 200, 'default' => 'Mind, spine and movement, treated as one system. Modern physiotherapy in Aruba.', 'multiline' => true],
    ],

];
