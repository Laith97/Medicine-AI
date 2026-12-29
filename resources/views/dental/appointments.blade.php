@extends('layouts.dental')

@section('title', __('dental.appointments.title'))
@section('header', __('dental.appointments.title'))

@section('content')
    <livewire:dental.appointment-board />
@endsection
