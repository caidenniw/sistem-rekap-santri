@extends('layouts.app')
@section('title', 'Tunggu sebelum mencoba lagi')
@section('content')
<section class="panel"><h1>Tunggu sebelum mencoba lagi</h1><p>{{ $exception->getMessage() }}</p><a class="button secondary" href="{{ route('login') }}">Kembali ke halaman masuk</a></section>
@endsection
