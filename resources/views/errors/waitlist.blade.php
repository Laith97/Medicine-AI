<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Waitlist Error - {{ config('app.name', 'MedCura AI') }}</title>
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            background: #f8fafc;
            color: #1e293b;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        .error-card {
            max-width: 32rem;
            width: 100%;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.08);
        }
        .error-icon {
            width: 3rem;
            height: 3rem;
            border-radius: 50%;
            background: #fef2f2;
            color: #dc2626;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }
        h1 {
            margin: 0 0 0.75rem;
            font-size: 1.375rem;
        }
        p {
            margin: 0 0 1rem;
            color: #475569;
            line-height: 1.6;
        }
        ul {
            margin: 0 0 1.25rem;
            padding-left: 1.25rem;
            color: #b91c1c;
        }
        a {
            display: inline-block;
            padding: 0.625rem 1.25rem;
            border-radius: 8px;
            background: #2563eb;
            color: #fff;
            text-decoration: none;
            font-weight: 600;
        }
        a:hover {
            background: #1d4ed8;
        }
    </style>
</head>
<body>
    <div class="error-card">
        <div class="error-icon">!</div>
        <h1>Waitlist Request Could Not Be Completed</h1>
        <p>{{ $message ?: 'An error occurred while processing your waitlist request.' }}</p>

        @if(!empty($errors) && is_array($errors))
            <ul>
                @foreach($errors as $error)
                    <li>{{ is_scalar($error) ? $error : json_encode($error) }}</li>
                @endforeach
            </ul>
        @endif

        <a href="{{ url()->previous() }}">Go Back</a>
    </div>
</body>
</html>
