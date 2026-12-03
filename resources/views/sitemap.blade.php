{!! '<' . '?xml version="1.0" encoding="UTF-8"?' . '>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach($staticRoutes as $url)
    <url>
        <loc>{{ $url }}</loc>
    </url>
@endforeach
@foreach($packages as $pkg)
    <url>
        <loc>{{ route('package.show', $pkg->slug) }}</loc>
        @if($pkg->updated_at !== null)
            <lastmod>{{ $pkg->updated_at->toAtomString() }}</lastmod>
        @endif
    </url>
@endforeach
</urlset>
