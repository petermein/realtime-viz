@props(['streamId', 'visualType' => null, 'width' => '100%', 'height' => '400px'])

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stream Visual - {{ $streamId }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #000;
            overflow: hidden;
        }
        
        .embed-container {
            width: {{ $width }};
            height: {{ $height }};
            position: relative;
        }
        
        .embed-footer {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: rgba(0, 0, 0, 0.8);
            color: white;
            padding: 10px;
            font-size: 12px;
            text-align: center;
            z-index: 1000;
        }
        
        .embed-footer a {
            color: #4ecdc4;
            text-decoration: none;
        }
        
        .embed-footer a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="embed-container">
        <x-stream-visual 
            :stream-id="$streamId" 
            :visual-type="$visualType"
            width="100%" 
            height="calc(100% - 30px)"
        />
        
        <div class="embed-footer">
            Powered by <a href="{{ config('app.url') }}" target="_blank">Visual Stream</a>
        </div>
    </div>

    <!-- Include Echo for real-time updates -->
    <script src="{{ asset('js/app.js') }}"></script>
    
    <script>
        // Initialize Echo if not already loaded
        if (typeof window.Echo === 'undefined') {
            import('{{ asset('js/echo.js') }}').then(() => {
                console.log('Echo loaded for embed');
            });
        }
    </script>
</body>
</html>



