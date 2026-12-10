@extends('front.layout.master')

@section('title', __('Kategori') . ': ' . $category->name)

@section('main_content')
    @include('front.partials.page_hero', [
        'title' => $category->name,
        'subtitle' => __(':n artikel di kategori ini', ['n' => $posts->total()]),
        'crumbs' => [__('Blog') => route('blog'), $category->name => null],
        'compact' => true,
    ])
    @include('front.partials.blog_list', ['activeCategory' => $category])
@endsection
