<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <meta name="robots" content="noindex" />
        <title>Trust this browser</title>
        <style>
            :root {
                color-scheme: light dark;
                font: 1rem/1.5 system-ui, sans-serif;
            }
            body {
                max-width: 26rem;
                margin: 20vh auto 0;
                padding: 0 1.5rem;
                overflow-wrap: anywhere;
            }
            h1 {
                margin: 0 0 0.75rem;
                font-size: 1.5rem;
                line-height: 1.25;
            }
            button {
                margin-top: 1rem;
                padding: 0.75rem 1.25rem;
                border: 0;
                border-radius: 0.5rem;
                background: light-dark(#18181b, #fafafa);
                color: light-dark(#fff, #18181b);
                font: inherit;
                font-weight: 600;
                cursor: pointer;
            }
            button:focus-visible {
                outline: 3px solid #3b82f6;
                outline-offset: 2px;
            }
        </style>
    </head>
    <body>
        <main>
            <h1>Trust this browser?</h1>
            <p>
                It will open {{ config('app.name') }} from any network, as “{{ $label }}”. Do this only on a device that is
                yours.
            </p>
            <form method="post">
                @csrf
                <button>Trust this browser</button>
            </form>
        </main>
    </body>
</html>
