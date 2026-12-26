@if (session('status'))
    <div class="form-feedback form-feedback--success" role="status" aria-live="polite" style="margin-bottom: 1rem;">
        {{ session('status') }}
    </div>
@endif

@if (session('status_success'))
    <div class="form-feedback form-feedback--success" role="status" aria-live="polite" style="margin-bottom: 1rem;">
        {{ session('status_success') }}
    </div>
@endif

@if (session('error'))
    <div class="form-feedback form-feedback--error" role="alert" style="margin-bottom: 1rem;">
        {{ session('error') }}
    </div>
@endif
