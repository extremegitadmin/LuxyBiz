@php
    $current = trim($__env->yieldContent('nav'));
    $packageLinks = \App\Models\TourCategory::active()->ordered()->get()->map(fn ($category) => [
        'id' => ['travel' => 'travel', 'wellness' => 'wellness', 'combo' => 'combos'][\App\Support\TourCatalog::type($category)],
        'label' => $category->name,
        'url' => \App\Support\TourCatalog::listingUrl($category),
    ])->all();
    $nav = [
        ['id' => 'home', 'label' => 'Home', 'route' => 'home'],
        ['id' => 'about', 'label' => 'About Us', 'route' => 'about'],
        ['id' => 'packages', 'label' => 'Packages', 'route' => 'packages', 'children' => $packageLinks],
        ['id' => 'custom', 'label' => 'Customizable Packages', 'route' => 'customizable-packages', 'gate' => true],
        ['id' => 'journeys', 'label' => 'Journeys', 'route' => 'journeys'],
        ['id' => 'contact', 'label' => 'Contact Us', 'route' => 'contact'],
    ];
@endphp
<header class="hdr" id="hdr"><div class="hdr-in">
    <a class="brand" href="{{ route('home') }}" aria-label="LuxyBiz Tours &amp; Wellness, home">
        <span class="logo"><img src="{{ asset('frontend/assets/images/luxy-biz-png.png') }}" width="200" height="200" alt=""></span>
        <span class="brand-copy"><strong>LUXYBIZ</strong><span>TOURS &amp; WELLNESS</span></span>
    </a>
    <button class="burger" id="burger" type="button" aria-expanded="false" aria-controls="menu" aria-label="Open menu"><span></span><span></span><span></span></button>
    <div class="menu" id="menu">
        <nav class="nav" aria-label="Primary">
            <ul class="nav-list">
                @foreach ($nav as $item)
                    @php
                        $children = $item['children'] ?? [];
                        $active = $current === $item['id'] || in_array($current, array_column($children, 'id'));
                    @endphp
                    <li class="nav-item{{ $children ? ' has-sub split' . ($active ? ' is-current' : '') : '' }}">
                        <a class="nav-link" href="{{ route($item['route']) }}" @if (!empty($item['gate'])) data-customize @endif @if ($current === $item['id']) aria-current="page" @endif>{{ $item['label'] }}</a>
                        @if ($children)
                            <button type="button" class="nav-btn nav-tog" aria-expanded="false" aria-controls="sub-{{ $item['id'] }}" aria-label="Show {{ $item['label'] }} menu"><svg class="nav-chev" viewBox="0 0 16 16" aria-hidden="true"><path d="m3.5 6 4.5 4 4.5-4"/></svg></button>
                            <ul class="sub" id="sub-{{ $item['id'] }}">
                                @foreach ($children as $child)
                                    <li><a class="sub-link" href="{{ $child['url'] }}" @if ($current === $child['id'] && in_array(request()->route('category'), [null, \Illuminate\Support\Str::afterLast($child['url'], '/')], true)) aria-current="page" @endif>{{ $child['label'] }}</a></li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @endforeach
            </ul>
        </nav>
    </div>
    <div class="tools">
        <div class="hdr-cur" data-currency-picker></div>
        <a class="login" href="{{ route('auth') }}#login"><svg class="login-ic" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.6"/><path d="M5 20c0-4 3-6 7-6s7 2 7 6"/></svg><span>Login / Account</span></a>
    </div>
</div></header>
