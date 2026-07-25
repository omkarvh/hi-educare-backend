{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
    <channel>
        <title>{{ config('app.name') }} Blog</title>
        <link>{{ url('/blog') }}</link>
        <description>Latest articles from {{ config('app.name') }}</description>
        <language>{{ str_replace('_', '-', app()->getLocale()) }}</language>
        <lastBuildDate>{{ now()->toRfc2822String() }}</lastBuildDate>
        <atom:link href="{{ url('/blog/feed') }}" rel="self" type="application/rss+xml" />

        @foreach($posts as $post)
        <item>
            <title>{{ e($post->title) }}</title>
            <link>{{ url('blog/' . $post->slug) }}</link>
            <guid isPermaLink="true">{{ url('blog/' . $post->slug) }}</guid>
            <description><![CDATA[{{ $post->excerpt ?: Str::limit(strip_tags($post->content ?? ''), 300) }}]]></description>
            @if($post->category)
            <category>{{ $post->category->name }}</category>
            @endif
            <pubDate>{{ ($post->published_at ?? $post->created_at)->toRfc2822String() }}</pubDate>
            @if($post->author)
            <author>{{ $post->author->email }} ({{ $post->author->name }})</author>
            @endif
        </item>
        @endforeach
    </channel>
</rss>
