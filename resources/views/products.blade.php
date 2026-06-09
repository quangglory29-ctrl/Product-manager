<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Sản phẩm (React)</title>
    <script>
        window.NOCAPTCHA_SITEKEY = "{{ config('captcha.sitekey') }}";
        window.CAPTCHA_ENABLED = @json((bool) config('captcha.enabled', true));
    </script>
    @if (config('captcha.enabled', true))
        <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    @endif
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
    <!-- Load Vite và file app.jsx của React -->
    @viteReactRefresh
    @vite('resources/js/app.jsx')
</head>

<body>
    <!-- React sẽ được "bơm" vào cái thẻ div này -->
    <div id="root"></div>
</body>

</html>