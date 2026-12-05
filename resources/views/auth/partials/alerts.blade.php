@if (session('status'))
    <div class="alert alert-success auth-alert" role="status">
        {{ session('status') }}
    </div>
@endif

@if (session('auth_message'))
    <div class="alert alert-info auth-alert" role="status">
        {{ session('auth_message') }}
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-danger auth-alert" role="alert">
        <ul class="mb-0 ps-3">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
