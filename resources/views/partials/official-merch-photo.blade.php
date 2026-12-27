<img src="{{ $piece['photo'] }}"
     @unless(isset($piece['asset'])) srcset="{{ $piece['photo'] }} 768w, {{ $piece['large'] }} 1536w" @endunless
     sizes="(max-width: 700px) 43vw, (max-width: 960px) 29vw, 302px"
     alt="{{ $piece['alt'] }}" width="1536" height="1024" loading="lazy" decoding="async">
