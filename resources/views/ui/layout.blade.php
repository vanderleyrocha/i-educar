<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Design system') - i-Educar</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Open+Sans:400,600&display=swap">

    @if ($withLegacyCss ?? false)
        {{-- Os mesmos CSS das telas legadas (layout.default), para conferir a convivência. --}}
        @foreach ([
            'intranet/styles/main.css',
            'intranet/styles/styles.css',
            'intranet/styles/novo.css',
            'intranet/styles/menu.css',
            'intranet/styles/font-awesome.css',
            'intranet/styles/min-portabilis.css',
            'intranet/styles/mytdt.css',
            'intranet/styles/jquery.modal.css',
            'intranet/styles/custom.css',
            'intranet/styles/flash-messages.css',
            'intranet/scripts/select2/select2.min.css',
            'css/base.css',
        ] as $stylesheet)
            <link rel="stylesheet" href="{{ asset($stylesheet) }}">
        @endforeach
    @endif

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="tw:m-0 tw:bg-nevoa tw:font-sans tw:text-base tw:leading-6 tw:text-tinta">
    <a href="#conteudo" class="tw:sr-only tw:focus:not-sr-only tw:focus:absolute tw:focus:left-4 tw:focus:top-4 tw:focus:z-50 tw:focus:rounded tw:focus:bg-branco tw:focus:px-4 tw:focus:py-2 tw:focus:text-aco tw:foco">
        Pular para o conteúdo
    </a>

    @yield('content')

    @livewireScriptConfig
</body>
</html>
