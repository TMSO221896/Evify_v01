@extends('layouts.app')

@section('title', 'Mis favoritos | Evify')
@section('main_class', 'min-h-[60vh]')

@section('header_search')
    <div class="hidden md:flex flex-1 justify-center">
        <div class="w-full max-w-4xl">
            <div class="relative rounded-2xl border border-gray-200 bg-white px-4 py-3 shadow-sm transition">
                <div class="flex items-center justify-center">
                    <div class="text-center">
                        <h1 class="text-lg sm:text-xl font-semibold text-gray-900">Mis favoritos</h1>
                        <p class="text-sm text-gray-500">Los servicios que marcaste para acceder rápidamente</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('content')
    <main class="max-w-7xl mx-auto px-6 py-10">
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-semibold">Mis favoritos</h1>
            <p class="text-sm text-gray-600">Aquí se muestran los servicios que marcaste como favoritos.</p>
        </div>

        @if(!$servicios || count($servicios)===0)
            <div class="rounded-2xl border border-gray-200 bg-white p-8 text-center">
                <p class="text-sm text-gray-600">No tienes servicios en favoritos aún.</p>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($servicios as $servicio)
                    <div class="group relative rounded-xl overflow-hidden bg-white border border-gray-100 shadow-sm hover:shadow-md transition" data-service-id="{{ $servicio->id_servicio }}">
                        <div class="aspect-[4/3] bg-gray-100 overflow-hidden relative">
                            @php
                                $firstImg = optional($servicio->imagenes->first());
                                $imgUrl = $firstImg ? $firstImg->url_imagen : null;
                                $imgSrc = $imgUrl ? (\Illuminate\Support\Str::startsWith($imgUrl, ['http://','https://']) ? $imgUrl : asset('storage/'.ltrim($imgUrl,'/'))) : null;
                            @endphp
                            @if($imgSrc)
                                <img src="{{ $imgSrc }}" alt="{{ $servicio->nombre }}" class="h-full w-full object-cover opacity-90 group-hover:opacity-100 transition" onerror="this.style.display='none'; this.parentElement.classList.add('bg-purple-50');">
                            @else
                                <div class="h-full w-full flex items-center justify-center bg-gradient-to-br from-purple-100 to-pink-100">
                                    <svg class="h-10 w-10 text-purple-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                </div>
                            @endif

                            <div class="absolute top-2 right-2">
                                @php $isFav = isset($servicio->es_favorito) && $servicio->es_favorito; @endphp
                                <button type="button" data-fav-btn class="fav-btn inline-flex items-center justify-center h-8 w-8 rounded-full bg-white border border-gray-100 shadow-sm hover:shadow-md transition {{ $isFav ? 'text-red-500 is-fav' : 'text-gray-400' }}" aria-label="Agregar a favoritos" title="Agregar a favoritos" data-favorito="{{ $isFav ? 1 : 0 }}">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                        <path class="heart-shape" d="M20.8 7.2c0 5.2-8.8 11.1-8.8 11.1S3.2 12.4 3.2 7.2A4.8 4.8 0 018 2.4c1.6 0 2.8.8 3.6 1.8.8-1 2-1.8 3.6-1.8a4.8 4.8 0 014.8 4.8z" fill="none" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                        <div class="p-3">
                            <h3 class="font-semibold text-gray-900 truncate mb-1 text-base" title="{{ $servicio->nombre }}">{{ $servicio->nombre }}</h3>
                            <p class="text-xs text-gray-500 mb-2">{{ $servicio->categoria?->nombre ?? 'Sin categoría' }} • ${{ number_format($servicio->precio, 2) }}</p>
                            <p class="text-xs text-gray-600 line-clamp-2">{{ \Illuminate\Support\Str::limit($servicio->descripcion, 80) }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </main>
@endsection

@push('scripts')
    @vite(['resources/js/home.js','resources/js/header-search.js','resources/js/evify-categories.js','resources/js/evify-modal.js'])
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
@endpush

@include('partials.servicio-modal')
@include('partials.evento-modal')
@include('partials.cotizacion-modal')
