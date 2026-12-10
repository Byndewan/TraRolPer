@extends('front.layout.master')

@section('title', __('Ketentuan Penggunaan'))

@section('main_content')
    @include('front.partials.legal', ['title' => __('Ketentuan Penggunaan'), 'html' => clean($term_privacy_item->terms ?? '')])
@endsection
