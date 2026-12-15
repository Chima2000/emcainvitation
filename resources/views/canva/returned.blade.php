<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#940000">
        <title>{{ __('Returning to Emca') }} | {{ config('app.name') }}</title>
    </head>
    <body>
        <main style="font-family: system-ui, sans-serif; max-width: 28rem; margin: 3rem auto; padding: 1rem; text-align: center;">
            <p>{{ $status ?: __('Your Canva card is ready.') }}</p>
            <p>
                <a href="{{ $nextUrl }}">{{ __('Continue in Emca') }}</a>
            </p>
        </main>
        <script>
            (() => {
                const next = @json($nextUrl);

                try {
                    if (window.opener && ! window.opener.closed) {
                        window.opener.location = next;
                        window.opener.focus();
                        window.close();

                        return;
                    }
                } catch (error) {
                    // Cross-origin or closed opener — fall through.
                }

                window.location.replace(next);
            })();
        </script>
    </body>
</html>
