@props([
    'paginator',
    'perPageModel' => 'perPage',
    'perPageOptions' => [10, 25, 50, 100, 250],
    'showPerPage' => true,
    'showInfo' => true,
    'showJump' => true,
    'showNumbers' => true,
    'pageName' => null,
    'bordered' => true,
])

@if ($paginator)
    <div {{ $attributes->merge(['class' => 'custom-table-pagination-container position-relative ' . ($bordered ? 'card-inner py-3 border-top' : '')]) }}>
        {{ $paginator->links('layouts.pagination-custom', [
            'perPageModel' => $perPageModel,
            'perPageOptions' => $perPageOptions,
            'showPerPage' => $showPerPage,
            'showInfo' => $showInfo,
            'showJump' => $showJump,
            'showNumbers' => $showNumbers,
            'customPageName' => $pageName,
        ]) }}
    </div>
@endif
