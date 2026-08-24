@php
    use Illuminate\Support\MessageBag;
    $errors = $errors ?? new MessageBag();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('setup_title_admin') }}</title>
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
            overflow: hidden;
        }
        .card-header {
            padding: 28px 32px 20px;
            border-bottom: 1px solid #f0f0f0;
        }
        .step-badge { font-size: 11px; color: #999; letter-spacing: .5px; text-transform: uppercase; margin-bottom: 6px; }
        .card-header h1 { font-size: 18px; font-weight: 600; color: #111; }
        .card-header p  { font-size: 13px; color: #888; margin-top: 4px; }
        .card-body { padding: 24px 32px 28px; }
        .steps { display: flex; gap: 6px; margin-bottom: 24px; }
        .steps span { height: 3px; flex: 1; border-radius: 2px; background: #e8e8e8; }
        .steps span.done   { background: #4caf50; }
        .steps span.active { background: #111; }
        .form-group { margin-bottom: 16px; }
        label { display: block; font-size: 13px; font-weight: 500; color: #333; margin-bottom: 6px; }
        input {
            width: 100%;
            padding: 9px 12px;
            font-size: 14px;
            border: 1.5px solid #e0e0e0;
            border-radius: 8px;
            outline: none;
            transition: border-color .15s;
            font-family: inherit;
        }
        input:focus { border-color: #111; }
        .alert { padding: 10px 14px; border-radius: 8px; font-size: 13px; margin-bottom: 16px; }
        .alert-error { background: #fff0f0; color: #c0392b; border: 1px solid #fcc; }
        button {
            width: 100%;
            padding: 11px;
            font-size: 14px;
            font-weight: 500;
            border-radius: 8px;
            border: none;
            background: #111;
            color: #fff;
            cursor: pointer;
            margin-top: 20px;
            font-family: inherit;
            transition: opacity .15s;
        }
        button:hover { opacity: .8; }
    </style>
</head>
<body>
<div class="card">
    <div class="card-header">
        <div class="step-badge">{{ __('setup_step_2_of_3') }}</div>
        <h1>{{ __('setup_create_admin') }}</h1>
        <p>{{ __('setup_admin_desc') }}</p>
    </div>
    <div class="card-body">
        <div class="steps">
            <span class="done"></span>
            <span class="active"></span>
            <span></span>
        </div>

        @if ($errors->any())
            <div class="alert alert-error">
                @foreach ($errors->all() as $err) <div>{{ $err }}</div> @endforeach
            </div>
        @endif

        <div id="alert-msg"></div>

        <form id="admin-form">
            @csrf

            <div class="form-group">
                <label>{{ __('setup_full_name') }}</label>
                <input type="text" name="name" value="{{ old('name') }}" placeholder="{{ __('setup_admin_name_placeholder') }}" required>
            </div>

            <div class="form-group">
                <label>{{ __('setup_username_admin') }}</label>
                <input type="text" name="username" value="{{ old('username') }}" placeholder="{{ __('setup_admin_username_placeholder') }}" required>
            </div>

            <div class="form-group">
                <label>{{ __('auth_email') }}</label>
                <input type="email" name="email" value="{{ old('email') }}" placeholder="admin@example.com" required>
            </div>

            <div class="form-group">
                <label>{{ __('setup_password_label') }}</label>
                <input type="password" name="password" placeholder="{{ __('setup_password_min') }}" required minlength="8">
            </div>

            <div class="form-group">
                <label>{{ __('confirm_password') }}</label>
                <input type="password" name="password_confirmation" placeholder="{{ __('setup_repeat_password') }}" required>
            </div>

            <button type="submit" id="submit-btn">{{ __('setup_create_finish') }}</button>
        </form>
    </div>
</div>

<script>
const form = document.getElementById('admin-form');
const btn = document.getElementById('submit-btn');
const alertMsg = document.getElementById('alert-msg');

form.addEventListener('submit', async function(e) {
    e.preventDefault();
    
    btn.disabled = true;
    btn.textContent = '{{ __("setup_processing") }}';
    alertMsg.innerHTML = '';

    const formData = new FormData(form);
    formData.append('_token', '{{ csrf_token() }}');

    try {
        const res = await fetch('{{ route("setup.admin.submit") }}', {
            method: 'POST',
            body: formData
        });

        if (res.ok) {
            const data = await res.json();
            if (data.success || data.redirect) {
                window.location.href = data.redirect || '{{ route("setup.complete") }}';
            }
        } else {
            const errorData = await res.json();
            showError(errorData.message || errorData.errors?.email?.[0] || '{{ __("setup_error_occurred") }}');
            btn.disabled = false;
            btn.textContent = '{{ __("setup_create_finish") }}';
        }
    } catch (err) {
        // Connection error - server may restart
        btn.textContent = '{{ __("setup_waiting_server") }}';
        
        // Wait 3 seconds, then check server
        await new Promise(r => setTimeout(r, 3000));
        
        try {
            const checkRes = await fetch('{{ route("setup.complete") }}');
            if (checkRes.ok) {
                window.location.href = '{{ route("setup.complete") }}';
            }
        } catch {
            showError('{{ __("setup_cannot_connect") }}');
            btn.disabled = false;
            btn.textContent = '{{ __("setup_create_finish") }}';
        }
    }
});

function showError(msg) {
    alertMsg.innerHTML = '<div class="alert alert-error">' + msg + '</div>';
}
</script>
</body>
</html>
