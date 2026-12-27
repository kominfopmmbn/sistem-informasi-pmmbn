@extends('front.layouts.app')

@section('title', 'Beranda')
@section('meta_description', 'Pergerakan Mahasiswa Moderasi Beragama dan Bela Negara (PMMBN): berita, program unggulan, statistik anggota, dan aktivasi keanggotaan.')

@php
    $organizationSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => 'Pergerakan Mahasiswa Moderasi Beragama dan Bela Negara',
        'alternateName' => 'PMMBN',
        'url' => route('home.index'),
        'logo' => asset('assets/img/logo/pmmbn.png'),
    ];
@endphp
@push('meta')
    <script type="application/ld+json">@json($organizationSchema)</script>
@endpush

@section('content')
    @include('front.home.hero', compact('heroSlides'))
    @include('front.home.about')
    @include('front.home.program-unggulan')
    @include('front.home.id-card')
    @include('front.home.berita')
    @include('front.home.stats')
    @include('front.home.peta')
@endsection

@push('scripts')
    @include('front.home.home-inline-scripts')
@endpush
