@extends('layouts.site')

@section('content')
    @php $first = $blocks[0]['type'] ?? null; @endphp
    @if ($first !== 'hero')
        <x-page-hero :title="$page->t('title')" :label="$page->t('title')" />
    @endif
    @include('blocks.render', ['blocks' => $blocks])
@endsection
