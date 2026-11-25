@extends('layouts.app')
@section('title', $title)
@section('pretitle', $pretitle)
@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card card-md">
            {!! $formHtml !!}
        </div>
    </div>
</div>
@endsection
