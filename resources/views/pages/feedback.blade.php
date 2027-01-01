@extends('layouts.app')

@section('title', 'Suggestions & complaints')
@section('description', 'Send us a suggestion, complaint or compliment – anonymously if you prefer.')

@section('content')
    <section class="py-14 lg:py-20" id="feedback">
        <div class="container-site">
            @include('pages.partials.feedback-form')
        </div>
    </section>
@endsection
