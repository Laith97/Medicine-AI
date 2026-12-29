@extends('layouts.app')

@section('page-title', 'Advanced Analytics Dashboard')

@section('content')
<div class="container-fluid">
    <div id="analytics-dashboard"></div>
</div>
@endsection

@push('scripts')
@vite(['resources/js/analytics-dashboard/main.tsx'])
@endpush
