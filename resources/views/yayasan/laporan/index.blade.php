@extends('layouts.yayasan')

@section('title', 'Laporan Pembayaran')
@section('meta_description', 'Laporan periode pembayaran portal Back Office.')

@section('yayasan_content')
@include('laporan.partials.content', [
    'formAction' => \App\Support\Portal::route('laporan.index'),
])
@endsection
