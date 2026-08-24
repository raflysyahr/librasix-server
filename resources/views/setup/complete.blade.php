@php
    use Illuminate\Support\MessageBag;
    $errors = $errors ?? new MessageBag();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('setup_title_complete') }}</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: system-ui, sans-serif;
            background: #f5f5f5;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 1px 4px rgba(0,0,0,.08), 0 8px 24px rgba(0,0,0,.06);
            width: 100%;
            max-width: 460px;
            padding: 40px 32px;
            text-align: center;
        }
        .icon {
            width: 56px;
            height: 56px;
            background: #f0fff4;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin: 0 auto 20px;
        }
        h1 { font-size: 20px; font-weight: 600; color: #111; margin-bottom: 8px; }
        p  { font-size: 13.5px; color: #888; line-height: 1.6; }
        .steps { display: flex; gap: 6px; margin: 24px 0; }
        .steps span { height: 3px; flex: 1; border-radius: 2px; background: #4caf50; }
        .btn-row { display: flex; gap: 8px; margin-top: 24px; }
        a {
            flex: 1;
            padding: 11px;
            font-size: 13.5px;
            font-weight: 500;
            border-radius: 8px;
            text-decoration: none;
            text-align: center;
            transition: opacity .15s;
        }
        .btn-primary { background: #111; color: #fff; }
        .btn-primary:hover { opacity: .8; }
        .btn-outline { border: 1.5px solid #e0e0e0; color: #555; }
        .btn-outline:hover { border-color: #999; }
    </style>
</head>
<body>
<div class="card">
    <div class="icon">✓</div>

    <div class="steps">
        <span></span><span></span><span></span>
    </div>

    <h1>{{ __('setup_install_complete') }}</h1>
    <p>{{ __('setup_install_desc_1') }}<br>
       {{ __('setup_install_desc_2') }}</p>

    <div class="btn-row">
        <a href="/" class="btn-primary">{{ __('setup_open_app') }}</a>
        <a href="/login" class="btn-outline">{{ __('auth_login_button') }}</a>
    </div>
</div>
</body>
</html>
