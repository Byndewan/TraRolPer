@extends('email.layout')

@section('subject', $subject ?? 'TripSummit')

@section('content')
    <div style="color:#3b4757;">
        {!! $body !!}
    </div>
@endsection
