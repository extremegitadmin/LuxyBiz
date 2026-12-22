<!DOCTYPE html>
<html lang="en" @yield('html_attr')>
<head>
@include('partials.head')
</head>
<body @yield('body_attr')>
<a class="skip" href="#main">Skip to content</a>
@include('partials.header')

@yield('content')

@if (!trim($__env->yieldContent('no_footer')))
    @include('partials.footer')
@endif
@yield('after_footer')
@include('partials.floating')

@include('partials.footer-scripts', ['site' => true])
</body>
</html>
