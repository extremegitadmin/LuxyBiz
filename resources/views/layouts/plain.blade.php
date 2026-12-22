<!DOCTYPE html>
<html lang="en" @yield('html_attr')>
<head>
@include('partials.head')
</head>
<body @yield('body_attr')>

@yield('content')

@if (!trim($__env->yieldContent('no_footer')))
    @include('partials.footer')
@endif
@yield('after_footer')

@include('partials.footer-scripts', ['site' => false])
</body>
</html>
