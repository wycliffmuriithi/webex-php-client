<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hello World</title>
    <style>
        :root { color-scheme: light dark; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center;
               font-family: system-ui, sans-serif; background: Canvas; color: CanvasText; }
        main { text-align: center; padding: 16px; }
        h1 { font-size: clamp(2rem, 8vw, 4rem); margin: 0 0 .5rem; }
        p { opacity: .7; margin: 0; }
    </style>
</head>
<body>
    <main>
        <h1>Hello, World!</h1>
        <p>Laravel {{ app()->version() }} &middot; PHP {{ PHP_VERSION }}</p>
    </main>
</body>
</html>
