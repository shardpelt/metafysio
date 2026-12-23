{{-- What search engines read for the practice's place on a map: https://schema.org/Physiotherapy. It is data, not a
     script: a browser runs none of it. What the practice left empty isn't in it. --}}
@php
    $hours = App\Models\Scheduling\OpeningHour::open()->flatMap(fn (array $open, int $weekday) => array_map(fn (array $stretch) => [
        '@type' => 'OpeningHoursSpecification',
        'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'][$weekday - 1],
        'opens' => $stretch[0],
        'closes' => $stretch[1],
    ], $open));

    $business = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Physiotherapy',
        'name' => config('app.name'),
        'description' => (string) $texts['home.introduction'],
        'url' => route('site.home'),
        'image' => asset('share.jpg'),
        'telephone' => (string) $texts['contact.phone'],
        'email' => (string) $texts['contact.email'],
        'address' => filled($texts['contact.address']) ? [
            '@type' => 'PostalAddress',
            'streetAddress' => preg_replace('/\s*\R\s*/', ', ', trim($texts['contact.address'])),
            'addressCountry' => 'AW',
        ] : null,
        'openingHoursSpecification' => $hours->all(),
    ]);
@endphp

{{-- JSON_HEX_TAG: a text of the practice can't end the element. --}}
<script type="application/ld+json">{!! json_encode($business, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) !!}</script>
