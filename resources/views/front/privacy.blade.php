@extends('front.layout.master')

@section('title', __('Kebijakan Privasi'))

@section('main_content')
    @include('front.partials.legal', ['title' => __('Kebijakan Privasi'), 'html' => clean($term_privacy_item->privacy ?? '')])
@endsection
