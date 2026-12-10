@extends('front.layout.master')

@section('title', __('Blog'))
@section('meta_description', __('Tips perjalanan, inspirasi destinasi, dan kabar terbaru dari TripSummit.'))

@section('main_content')
    @include('front.partials.page_hero', [
        'title' => __('Blog & Inspirasi'),
        'subtitle' => __('Tips perjalanan, inspirasi destinasi, dan kabar terbaru dari TripSummit.'),
        'crumbs' => [__('Blog') => null],
        'compact' => true,
    ])
    @include('front.partials.blog_list', ['activeCategory' => null])
@endsection
