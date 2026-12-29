@extends('layouts.dental')

@section('title', __('dental.today.title'))
@section('header', __('dental.today.title'))

@section('content')
    <livewire:dental.today-overview />
@endsection
