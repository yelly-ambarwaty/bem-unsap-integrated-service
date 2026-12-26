@if ($errors->any())
    <div class="form-feedback form-feedback--error" role="alert" style="margin-bottom: 1rem;">
        @if ($errors->count() === 1)
            {{ $errors->first() }}
        @else
            <ul style="margin: 0; padding-left: 1.15rem;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
    </div>
@endif
