{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach ($pages as [$name, $parameters])
@foreach (App\Support\Languages::codes() as $locale)
    <url><loc>{{ route($name, [...$parameters, 'locale' => $locale]) }}</loc></url>
@endforeach
@endforeach
</urlset>
