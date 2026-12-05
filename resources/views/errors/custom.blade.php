{{-- Unified Premium Error Experience Entrypoint --}}
@php
    $resolvedStatus = (int) (
        $code
        ?? ((isset($exception) && $exception instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface)
            ? $exception->getStatusCode()
            : ((isset($exception) && method_exists($exception, 'getStatusCode')) ? $exception->getStatusCode() : 500))
    );

    $error = \App\Platform\Support\ErrorExperienceCatalog::resolve(
        status: $resolvedStatus,
        exception: isset($exception) && $exception instanceof \Throwable ? $exception : null,
        request: app()->bound('request') ? request() : null,
    );
@endphp

@include('errors.layouts.error-layout', ['error' => $error])
