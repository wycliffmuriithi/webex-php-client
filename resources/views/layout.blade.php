<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Meetings') · Webex meetings</title>
    <style>
        :root {
            color-scheme: light dark;
            --muted: color-mix(in srgb, CanvasText 62%, Canvas);
            --line: color-mix(in srgb, CanvasText 14%, Canvas);
            --soft: color-mix(in srgb, CanvasText 4%, Canvas);
            --accent: #0b6e5f;
            --warn: #b26a00;
            --bad: #b3261e;
            --good: #1b7f3b;
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, sans-serif; line-height: 1.5;
               background: Canvas; color: CanvasText; }
        .wrap { max-width: 820px; margin: 0 auto; padding: 0 16px; }
        header { border-bottom: 1px solid var(--line); }
        header .wrap { display: flex; flex-wrap: wrap; gap: 8px 16px; align-items: center;
                       justify-content: space-between; padding-block: 12px; }
        header a.brand { font-weight: 600; text-decoration: none; color: inherit; }
        nav { display: flex; gap: 12px; align-items: center; }
        main { padding-block: 24px 48px; }
        h1 { font-size: 1.6rem; margin: 0 0 4px; line-height: 1.25; }
        h2 { font-size: 1.15rem; margin: 32px 0 8px; }
        a { color: var(--accent); }
        .muted { color: var(--muted); }
        .msg { padding: 10px 14px; border-radius: 6px; border-left: 4px solid; margin: 0 0 16px; }
        .msg.ok { border-color: var(--good); background: color-mix(in srgb, var(--good) 10%, Canvas); }
        .msg.error { border-color: var(--bad); background: color-mix(in srgb, var(--bad) 10%, Canvas); }
        .msg.note { border-color: var(--warn); background: color-mix(in srgb, var(--warn) 10%, Canvas); }
        ul.cards { list-style: none; padding: 0; margin: 0; display: grid; gap: 12px; }
        ul.cards li { border: 1px solid var(--line); border-radius: 8px; padding: 12px 16px; }
        ul.cards h3 { margin: 0 0 2px; font-size: 1.05rem; }
        .tag { display: inline-block; font-size: .8rem; padding: 1px 8px; border-radius: 999px;
               background: var(--soft); border: 1px solid var(--line); }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: .95rem; }
        th, td { text-align: left; padding: 6px 8px; border-bottom: 1px solid var(--line); vertical-align: top; }
        th { font-weight: 600; }
        form.stack { display: grid; gap: 12px; max-width: 420px; }
        label { display: grid; gap: 4px; font-weight: 500; }
        input { font: inherit; padding: 8px 10px; border: 1px solid var(--line); border-radius: 6px;
                background: Canvas; color: CanvasText; width: 100%; }
        button, .button { font: inherit; padding: 8px 16px; border: 0; border-radius: 6px; cursor: pointer;
                          background: var(--accent); color: #fff; text-decoration: none; display: inline-block; }
        button.link { background: none; color: var(--accent); padding: 0; text-decoration: underline; }
        .field-error { color: var(--bad); font-size: .9rem; font-weight: 400; }
        code, pre { font-family: ui-monospace, monospace; font-size: .9rem; }
        details { margin: 8px 0; }
        summary { cursor: pointer; font-weight: 500; }
        .msg p { margin: 0 0 8px; }
        pre { background: var(--soft); border: 1px solid var(--line); border-radius: 6px; padding: 12px;
              white-space: pre-wrap; word-break: break-all; }
    </style>
</head>
<body>
<header>
    <div class="wrap">
        <a class="brand" href="{{ route('meetings.index') }}">Webex meetings</a>
        <nav>
            @if (session('admin'))
                <a href="{{ route('admin.index') }}">Admin</a>
                <form method="post" action="{{ route('admin.logout') }}">@csrf<button class="link">Log out</button></form>
            @endif
        </nav>
    </div>
</header>
<main class="wrap">
    @if (session('status'))
        <p class="msg ok" role="status">{{ session('status') }}</p>
    @endif
    @error('webex')
        <p class="msg error" role="alert">{{ $message }}</p>
    @enderror
    @yield('content')
</main>
</body>
</html>
