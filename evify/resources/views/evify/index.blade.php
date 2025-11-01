@extends('layouts.app')

@section('title', 'Explora servicios | Evify')
@section('main_class', 'min-h-[70vh]')
@push('styles')
    <style>
        [data-suggest]{ position:absolute; top:100%; left:0; right:0; z-index:40; transform-origin: top; }
        [data-suggest].enter{ animation: suggestIn .22s cubic-bezier(.21,1,.21,1) forwards; }
        @keyframes suggestIn{ from{ opacity:0; transform: translateY(-8px) scale(.97);} to{ opacity:1; transform: translateY(0) scale(1);} }

        [data-header-search]{ transition: transform .22s cubic-bezier(.21,1,.21,1), box-shadow .22s ease, background-color .22s ease, border-color .22s ease; }
        [data-header-search].is-focused{
            transform: scale(1.04);
            box-shadow: 0 28px 64px -28px rgba(2,6,23,.35), 0 8px 20px -12px rgba(79,70,229,.25);
            background-color: #fff;
            border-color: rgb(165,180,252); /* indigo-300 */
        }

        [data-popover]{ transform-origin: top right; animation: popIn .2s cubic-bezier(.21,1,.21,1) forwards; }
        @keyframes popIn{ from{ opacity:0; transform: translateY(-8px) scale(.97);} to{ opacity:1; transform: translateY(0) scale(1);} }

        /* Field highlight when advancing */
        .field-flash{ animation: fieldFlash .9s ease-out 1; }
        @keyframes fieldFlash{
            0%{ box-shadow: 0 0 0 0 rgba(99,102,241,.0); background-color: transparent; }
            20%{ box-shadow: 0 0 0 4px rgba(99,102,241,.18); background-color: rgba(238,242,255,.6); }
            55%{ box-shadow: 0 0 0 2px rgba(99,102,241,.12); background-color: rgba(238,242,255,.25); }
            100%{ box-shadow: 0 0 0 0 rgba(99,102,241,0); background-color: transparent; }
        }

        /* Sub-field focus accent */
    [data-field]{ border-radius: 0.75rem; transition: background-color .18s ease, box-shadow .18s ease, transform .18s ease; }
    /* Use ring-like shadow instead of outline to avoid flicker */
    [data-field].is-active{ box-shadow: 0 0 0 2px rgba(165,180,252,.5), 0 8px 20px -16px rgba(2,6,23,.15); background-color: rgba(238,242,255,.25); }
    [data-field]:hover{ box-shadow: 0 0 0 2px rgba(165,180,252,.35), 0 6px 14px -10px rgba(2,6,23,.12); background-color: rgba(238,242,255,.18); transform: translateY(-1px) scale(1.005); }
    </style>
@endpush

@section('header_search')
    <form action="{{ route('evify') }}" method="GET" class="w-full max-w-4xl" id="evify-search-compact">
        <div class="relative rounded-2xl border border-gray-200 bg-white px-3 py-2.5 shadow-sm hover:shadow transition" data-header-search>
            <div class="grid grid-cols-12 gap-1 md:gap-2 items-center pr-24 sm:pr-28 md:pr-36">
                <!-- Lugar -->
                <div class="relative col-span-6 md:col-span-5" data-field="lugar">
                    <div class="px-2">
                        <div class="text-[11px] leading-none text-gray-600 mb-1 truncate font-semibold">
                            <span data-label data-label-full="Lugar">Lugar</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <input id="lugar" name="lugar" value="{{ $filters['lugar'] ?? '' }}" autocomplete="off" placeholder="Agrega el lugar del evento" class="w-full bg-transparent text-sm focus:outline-none truncate placeholder:truncate placeholder:overflow-ellipsis" style="white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" />
                            <button type="button" class="inline-flex items-center text-[11px] font-medium text-indigo-700 rounded-lg px-2 py-1 hover:bg-indigo-50" data-use-geoloc>
                                Ubicar
                            </button>
                        </div>
                    </div>
                    <input type="hidden" name="lat" value="{{ $filters['lat'] ?? '' }}" />
                    <input type="hidden" name="lng" value="{{ $filters['lng'] ?? '' }}" />
                    <div class="hidden mt-2 bg-white border border-gray-200 rounded-xl shadow-2xl overflow-hidden" data-suggest></div>
                </div>

                <!-- Servicio -->
                <div class="col-span-6 md:col-span-3" data-field="servicio">
                    <div class="px-2 md:border-l border-gray-200">
                        <div class="text-[11px] leading-none text-gray-600 mb-1 truncate font-semibold">
                            <span data-label data-label-full="Servicio">Servicio</span>
                        </div>
                        <input id="servicio" name="servicio" value="{{ $filters['servicio'] ?? '' }}" placeholder="Escribe el nombre del servicio" class="w-full bg-transparent text-sm focus:outline-none" />
                    </div>
                </div>

                <!-- Categoría (dropdown custom) -->
                <div class="relative col-span-6 md:col-span-2" data-field="categoria">
                    <div class="px-2 md:border-l border-gray-200">
                        <div class="text-[11px] leading-none text-gray-600 mb-1 truncate font-semibold">
                            <span data-label data-label-full="Categoría">Categoría</span>
                        </div>
                        <button type="button" class="w-full flex items-center gap-2 text-sm truncate" data-cat-toggle style="white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                            <span data-cat-label class="truncate">{{ ($categorias->firstWhere('id_categoria', ($filters['categoria'] ?? null))?->nombre) ?? 'Selecciona una categoría para tu evento' }}</span>
                        </button>
                    </div>
                    <input type="hidden" name="categoria" value="{{ $filters['categoria'] ?? '' }}" />
                    <div class="absolute right-0 mt-2 w-56 rounded-2xl border border-gray-100 bg-white shadow-2xl hidden" data-cat-pop data-popover>
                        <div class="max-h-64 overflow-auto py-2">
                            <button type="button" class="flex w-full items-center gap-2 px-3 py-2 text-sm hover:bg-indigo-50" data-cat-value="">Todas las categorías</button>
                            @foreach ($categorias as $cat)
                                <button type="button" class="flex w-full items-center gap-2 px-3 py-2 text-sm hover:bg-indigo-50" data-cat-value="{{ $cat->id_categoria }}">{{ $cat->nombre }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- Fecha (calendario popover) -->
                <div class="relative col-span-6 md:col-span-2" data-field="fecha">
                    <div class="px-2 md:border-l border-gray-200">
                        <div class="text-[11px] leading-none text-gray-600 mb-1 truncate font-semibold">
                            <span data-label data-label-full="Día del evento">Día del evento</span>
                        </div>
                        <button type="button" class="w-full flex items-center gap-2 text-sm truncate" data-date-toggle style="white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                            <span data-date-label class="truncate">{{ $filters['fecha'] ? \Illuminate\Support\Carbon::parse($filters['fecha'])->isoFormat('DD/MM/YYYY') : 'Selecciona el día del evento' }}</span>
                        </button>
                    </div>
                    <input type="hidden" name="fecha" value="{{ $filters['fecha'] ?? '' }}" />
                    <div class="absolute right-0 mt-2 w-72 rounded-2xl border border-gray-100 bg-white shadow-2xl hidden" data-date-pop data-popover>
                        <div class="flex items-center justify-between px-3 py-2 border-b">
                            <button type="button" class="p-2 hover:bg-gray-50 rounded" data-cal-prev>
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                            </button>
                            <div class="text-sm font-semibold" data-cal-title>Mes Año</div>
                            <button type="button" class="p-2 hover:bg-gray-50 rounded" data-cal-next>
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                            </button>
                        </div>
                        <div class="grid grid-cols-7 gap-1 p-3 text-xs text-gray-600">
                            <div class="text-center">L</div><div class="text-center">M</div><div class="text-center">M</div><div class="text-center">J</div><div class="text-center">V</div><div class="text-center">S</div><div class="text-center">D</div>
                            <div class="col-span-7 grid grid-cols-7 gap-1" data-cal-grid></div>
                        </div>
                    </div>
                </div>

                <!-- (Se elimina el botón dentro del grid para permitir distribución perfecta) -->
            </div>
            <!-- Botón Buscar alineado a la derecha y centrado verticalmente -->
            <button type="submit" class="absolute right-2 sm:right-3 top-1/2 -translate-y-1/2 inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-gradient-to-r from-indigo-600 to-purple-600 text-white text-sm font-semibold shadow hover:opacity-95">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 18a7 7 0 100-14 7 7 0 000 14z"/></svg>
                Buscar
            </button>
        </div>
    </form>
@endsection

@section('content')
    <main class="max-w-7xl mx-auto px-6 py-10 space-y-10">
        @if(($sections ?? null) && count($sections))
            @foreach($sections as $section)
                <section class="space-y-4" data-cat-slider data-items-per-page="6">
                    <div class="flex items-center justify-between">
                        <a href="{{ route('evify.categoria', $section['categoria']->id_categoria) }}" class="text-lg sm:text-xl font-semibold text-gray-900 hover:text-indigo-700">
                            Servicios de {{ $section['categoria']->nombre }}
                        </a>
                        <div class="flex items-center gap-2">
                            <button type="button" class="p-2 rounded-lg border border-gray-200 bg-white hover:bg-indigo-50 disabled:opacity-30" data-prev aria-label="Anterior">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                            </button>
                            <button type="button" class="p-2 rounded-lg border border-gray-200 bg-white hover:bg-indigo-50 disabled:opacity-30" data-next aria-label="Siguiente">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                            </button>
                        </div>
                    </div>
                    <div class="flex gap-4 overflow-x-auto pb-2 show-scrollbar" data-items style="scroll-snap-type:x mandatory;">
                        @foreach($section['servicios'] as $idx => $servicio)
                            <div class="group relative rounded-xl overflow-hidden bg-white border border-gray-100 shadow-sm hover:shadow-md transition flex-shrink-0 w-full sm:w-64 sm:min-w-[16rem] sm:max-w-[16rem]" data-item-index="{{ $idx }}" data-service-id="{{ $servicio->id_servicio }}" style="scroll-snap-align:start;">
                                <div class="aspect-[4/3] bg-gray-100 overflow-hidden relative">
                                    @php
                                        $firstImg = optional($servicio->imagenes->first());
                                        $imgUrl = $firstImg ? $firstImg->url_imagen : null;
                                        $imgSrc = $imgUrl ? (\Illuminate\Support\Str::startsWith($imgUrl, ['http://','https://']) ? $imgUrl : asset('storage/'.ltrim($imgUrl,'/'))) : null;
                                    @endphp
                                    @if($imgSrc)
                                        <img src="{{ $imgSrc }}" alt="{{ $servicio->nombre }}" loading="lazy" decoding="async" srcset="{{ $imgSrc }} 1x" class="h-full w-full object-cover opacity-90 group-hover:opacity-100 transition" onerror="this.style.display='none'; this.parentElement.classList.add('bg-purple-50');">
                                    @else
                                        <div class="h-full w-full flex items-center justify-center bg-gradient-to-br from-purple-100 to-pink-100">
                                            <svg class="h-10 w-10 text-purple-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                        </div>
                                    @endif
                                    <div class="absolute top-2 right-2">
                                        <!-- Favorite button: toggles favorite state for this service -->
                                        @php $isFav = isset($servicio->es_favorito) && $servicio->es_favorito; @endphp
                                        <button type="button" data-fav-btn class="fav-btn inline-flex items-center justify-center h-8 w-8 rounded-full bg-white border border-gray-100 shadow-sm hover:shadow-md transition {{ $isFav ? 'text-red-500 is-fav' : 'text-gray-400' }}" aria-label="Agregar a favoritos" title="Agregar a favoritos" data-favorito="{{ $isFav ? 1 : 0 }}">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                                <path class="heart-shape" d="M20.8 7.2c0 5.2-8.8 11.1-8.8 11.1S3.2 12.4 3.2 7.2A4.8 4.8 0 018 2.4c1.6 0 2.8.8 3.6 1.8.8-1 2-1.8 3.6-1.8a4.8 4.8 0 014.8 4.8z" fill="none" />
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                                <div class="p-3 sm:p-3 md:p-3 lg:p-4">
                                    <h3 class="font-semibold text-gray-900 truncate mb-1 text-base" title="{{ $servicio->nombre }}">{{ $servicio->nombre }}</h3>
                                    <p class="text-xs text-gray-500 mb-2">{{ $servicio->categoria?->nombre ?? 'Sin categoría' }} • ${{ number_format($servicio->precio, 2) }}</p>
                                    <p class="text-xs text-gray-600 line-clamp-2">{{ \Illuminate\Support\Str::limit($servicio->descripcion, 80) }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach
        @else
            <div class="rounded-2xl border border-gray-200 bg-white p-8 text-center">
                <p class="text-sm text-gray-600">No encontramos servicios con los filtros aplicados.</p>
            </div>
        @endif
    </main>
@push('scripts')
    @vite(['resources/js/home.js','resources/js/header-search.js','resources/js/evify-categories.js','resources/js/evify-modal.js'])
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
@endpush
@include('partials.servicio-modal')
@include('partials.evento-modal')
@include('partials.cotizacion-modal')
@endsection
