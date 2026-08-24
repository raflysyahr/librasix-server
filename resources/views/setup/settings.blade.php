@php
    use Illuminate\Support\MessageBag;
    $errors = $errors ?? new MessageBag();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('setup_title_settings') }}</title>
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
            max-width: 520px;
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
        .form-group { margin-bottom: 20px; }
        label { display: block; font-size: 13px; font-weight: 500; color: #333; margin-bottom: 6px; }
        .hint { font-weight: 400; color: #aaa; margin-left: 4px; }
        input[type="text"] {
            width: 100%;
            padding: 10px 12px;
            font-size: 14px;
            border: 1.5px solid #e0e0e0;
            border-radius: 8px;
            outline: none;
            font-family: inherit;
        }
        input[type="text"]:focus { border-color: #111; }
        .file-input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .file-input-wrapper input[type="file"] {
            display: none;
        }
        .file-input-btn {
            padding: 10px 16px;
            font-size: 13px;
            border: 1.5px solid #e0e0e0;
            border-radius: 8px;
            background: #fafafa;
            cursor: pointer;
            color: #555;
            white-space: nowrap;
        }
        .file-input-btn:hover { border-color: #999; }
        .file-name {
            font-size: 12px;
            color: #888;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .preview-box {
            margin-top: 12px;
            padding: 16px;
            background: #f9f9f9;
            border-radius: 8px;
            text-align: center;
        }
        .preview-box img {
            max-width: 120px;
            max-height: 60px;
            object-fit: contain;
        }
        .preview-placeholder {
            font-size: 12px;
            color: #aaa;
        }
        .alert { padding: 10px 14px; border-radius: 8px; font-size: 13px; margin-bottom: 16px; }
        .alert-error { background: #fff0f0; color: #c0392b; border: 1px solid #fcc; }
        button {
            width: 100%;
            padding: 12px;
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
        button:disabled { opacity: .6; cursor: not-allowed; }
    </style>
</head>
<body>
<div class="card">
    <div class="card-header">
        <div class="step-badge">{{ __('setup_step_3_of_4') }}</div>
        <h1>{{ __('setup_app_settings') }}</h1>
        <p>{{ __('setup_app_settings_desc') }}</p>
    </div>
    <div class="card-body">
        <div class="steps">
            <span class="done"></span>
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

        <form id="settings-form" enctype="multipart/form-data">
            @csrf

            <div class="form-group">
                <label>{{ __('setup_app_name') }} <span class="hint">({{ __('setup_app_name_hint') }})</span></label>
                <input type="text" name="app_name" value="{{ old('app_name') }}" placeholder="{{ __('setup_app_name_placeholder') }}">
            </div>

            <div class="form-group">
                <label>{{ __('setup_logo_header') }} <span class="hint">({{ __('setup_logo_hint') }})</span></label>
                <div class="file-input-wrapper">
                    <label for="logo" class="file-input-btn">{{ __('setup_choose_file') }}</label>
                    <input type="file" id="logo" name="logo" accept="image/png,image/jpeg,image/jpg">
                    <span class="file-name" id="logo-name">{{ __('setup_no_file') }}</span>
                </div>
                <div class="preview-box" id="logo-preview">
                    <span class="preview-placeholder">{{ __('setup_logo_preview') }}</span>
                </div>
            </div>

            <div class="form-group">
                <label>{{ __('setup_favicon_label') }} <span class="hint">({{ __('setup_favicon_hint') }})</span></label>
                <div class="file-input-wrapper">
                    <label for="favicon" class="file-input-btn">{{ __('setup_choose_file') }}</label>
                    <input type="file" id="favicon" name="favicon" accept="image/png,image/x-icon,image/vnd.microsoft.icon">
                    <span class="file-name" id="favicon-name">{{ __('setup_no_file') }}</span>
                </div>
                <div class="preview-box" id="favicon-preview">
                    <span class="preview-placeholder">{{ __('setup_favicon_preview') }}</span>
                </div>
            </div>

            <button type="submit" id="submit-btn">{{ __('setup_save_continue') }}</button>
        </form>
    </div>
</div>

<script>
const form = document.getElementById('settings-form');
const btn = document.getElementById('submit-btn');
const alertMsg = document.getElementById('alert-msg');

document.getElementById('logo').addEventListener('change', function(e) {
    const file = e.target.files[0];
    document.getElementById('logo-name').textContent = file ? file.name : '{{ __("setup_no_file") }}';
    
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('logo-preview').innerHTML = '<img src="' + e.target.result + '" alt="{{ __("setup_logo_preview") }}">';
        };
        reader.readAsDataURL(file);
    } else {
        document.getElementById('logo-preview').innerHTML = '<span class="preview-placeholder">{{ __("setup_logo_preview") }}</span>';
    }
});

document.getElementById('favicon').addEventListener('change', function(e) {
    const file = e.target.files[0];
    document.getElementById('favicon-name').textContent = file ? file.name : '{{ __("setup_no_file") }}';
    
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('favicon-preview').innerHTML = '<img src="' + e.target.result + '" alt="{{ __("setup_favicon_preview") }}">';
        };
        reader.readAsDataURL(file);
    } else {
        document.getElementById('favicon-preview').innerHTML = '<span class="preview-placeholder">{{ __("setup_favicon_preview") }}</span>';
    }
});

form.addEventListener('submit', async function(e) {
    e.preventDefault();
    
    btn.disabled = true;
    btn.textContent = '{{ __("setup_processing") }}';
    alertMsg.innerHTML = '';

    const formData = new FormData(form);
    formData.append('_token', '{{ csrf_token() }}');

    try {
        const res = await fetch('{{ route("setup.settings.save") }}', {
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
            showError(errorData.message || '{{ __("setup_error_occurred") }}');
            btn.disabled = false;
            btn.textContent = '{{ __("setup_save_continue") }}';
        }
    } catch (err) {
        btn.textContent = '{{ __("setup_waiting_server") }}';
        
        await new Promise(r => setTimeout(r, 3000));
        
        try {
            const checkRes = await fetch('{{ route("setup.complete") }}');
            if (checkRes.ok) {
                window.location.href = '{{ route("setup.complete") }}';
            }
        } catch {
            showError('{{ __("setup_cannot_connect") }}');
            btn.disabled = false;
            btn.textContent = '{{ __("setup_save_continue") }}';
        }
    }
});

function showError(msg) {
    alertMsg.innerHTML = '<div class="alert alert-error">' + msg + '</div>';
}
</script>
</body>
</html>
