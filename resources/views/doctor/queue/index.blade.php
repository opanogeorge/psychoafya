@extends('layouts.portal')

@section('title', 'My queue today')

@section('actions')
    <form method="POST" action="{{ route('doctor.queue.next') }}">
        @csrf
        <button class="btn-primary btn-sm"><x-icon name="users" class="size-4" /> Call next patient</button>
    </form>
@endsection

@section('content')
    <div class="max-w-6xl" data-queue-board data-url="{{ route('doctor.queue.index', ['partial' => 1]) }}">
        @include('doctor.queue.board')
    </div>
@endsection
