@extends('layouts.dashboard')

@section('title', 'Laporan Pembayaran')
@section('meta_description', 'Laporan periode pembayaran Yayasan Bina Amal.')

@section('dashboard_content')
@include('laporan.partials.content', ['formAction' => route('laporan.index')])
@endsection
