@php
    // Modal partial: large carousel left, content right with tabs and price block.
@endphp

<div id="servicio-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-6 min-h-screen">
    <div class="absolute inset-0 bg-black/45" data-modal-close aria-hidden="true"></div>
    <style>
        /* Theme variables for modal - use app gradient (matches Iniciar sesión / Buscar buttons) */
        #servicio-modal {
            --evify-accent-start: #4f46e5; /* indigo-600 */
            --evify-accent-end: #7c3aed;   /* purple-600 */
            --evify-accent-grad: linear-gradient(135deg, var(--evify-accent-start), var(--evify-accent-end));
            --evify-divider: #eff2f7; /* very light divider */
            --evify-shadow: 0 6px 20px rgba(15,23,42,0.06);
        }

        /* color utilities scoped to modal */
    /* solid fallback color for icons/text (gradient is used for buttons/thumbs) */
    #servicio-modal .accent-text{ color: var(--evify-accent-start) !important; }
    #servicio-modal .text-evify-accent{ color: var(--evify-accent-start) !important; }

        /* subtle divider and small shadow for separators */
        #servicio-modal .divider-light{
            border-color: var(--evify-divider) !important;
            box-shadow: 0 1px 0 rgba(0,0,0,0.02) inset, 0 2px 6px rgba(124,58,237,0.02);
        }

        /* ensure modal left/right column split line uses the subtle tinted divider + faint inner shadow */
        #servicio-modal #servicio-modal-dialog > .border-l{
            border-color: var(--evify-divider) !important;
            box-shadow: -4px 0 12px rgba(124,58,237,0.03) inset;
        }

        /* ensure any border-b inside modal uses the modal divider color */
        #servicio-modal #servicio-modal-dialog .border-b{ border-color: var(--evify-divider) !important; }

        /* style primary action to use the same gradient used by main app buttons */
        #servicio-modal #btn-cotizar{
            background: var(--evify-accent-grad) !important;
            color: #fff !important;
            box-shadow: 0 10px 30px -16px rgba(79,70,229,0.45), 0 6px 18px rgba(15,23,42,0.06);
            border: none !important;
        }
        #servicio-modal #btn-cotizar:hover{
            filter: brightness(0.98);
        }

        /* custom scrollbar for modal tab panes - scoped to modal for specificity */
        /* base (Firefox) */
        #servicio-modal .custom-scroll{
            scrollbar-width: thin; /* Firefox */
            scrollbar-color: rgba(139,92,246,0.9) rgba(229,231,235,0.6);
            -ms-overflow-style: -ms-autohiding-scrollbar; /* IE/Edge legacy */
            -webkit-overflow-scrolling: touch; /* smooth scrolling on iOS */
            /* ensure children can shrink inside flex/grid parents */
            min-height: 0;
            /* enforce vertical-only scrolling for modal panes that use this helper */
            overflow-y: auto !important;
            overflow-x: hidden !important;
        }
        /* add a more specific selector to improve precedence over global rules */
        #servicio-modal #servicio-modal-dialog .custom-scroll{
            scrollbar-width: thin;
            -webkit-overflow-scrolling: touch;
        }

        /* WebKit browsers (Chrome/Edge/Safari) - higher specificity */
        #servicio-modal #servicio-modal-dialog .custom-scroll::-webkit-scrollbar{ width:10px; height:10px; }
        #servicio-modal #servicio-modal-dialog .custom-scroll::-webkit-scrollbar-track{ background: var(--evify-divider); border-radius:10px; }
        #servicio-modal #servicio-modal-dialog .custom-scroll::-webkit-scrollbar-thumb{
            background: var(--evify-accent-grad);
            border-radius:10px;
            border: 2px solid var(--evify-divider);
            box-shadow: inset 0 0 0 1px rgba(0,0,0,0.03);
            min-height: 24px;
        }
        #servicio-modal #servicio-modal-dialog .custom-scroll::-webkit-scrollbar-thumb:hover{
            filter: brightness(0.95);
        }
        #servicio-modal #servicio-modal-dialog .custom-scroll::-webkit-scrollbar-corner{ background: transparent; }

        /* Force the service description area to use vertical scrolling only and wrap long text */
        #servicio-modal #modal-servicio-descripcion{
            overflow-y: auto !important;
            overflow-x: hidden !important;
            white-space: pre-wrap; /* preserve paragraphs but wrap long lines */
            word-break: break-word; /* prevent long words/URLs from creating horizontal scroll */
        }

        /* Responsive: full-screen modal on small screens for better mobile UX */
        @media (max-width: 1024px) {
            #servicio-modal #servicio-modal-dialog {
                width: 100vw !important;
                max-width: 100vw !important;
                height: 100vh !important;
                max-height: 100vh !important;
                border-radius: 0 !important;
                grid-template-columns: 1fr !important;
            }
            /* force internal column spans to stack */
            #servicio-modal #servicio-modal-dialog > div[class*="lg:col-span-7"],
            #servicio-modal #servicio-modal-dialog > div[class*="lg:col-span-5"]{
                grid-column: 1 / -1 !important;
            }
            /* make image pane taller and allow thumbs horizontal scroll */
            #servicio-modal #modal-carousel { height: 40vh !important; }
            #servicio-modal #modal-thumbs { overflow-x: auto; white-space: nowrap; }
            /* keep price/button accessible at bottom */
            #servicio-modal #servicio-modal-dialog { display: grid; grid-template-rows: 1fr auto; }
        }
    </style>

    <div id="servicio-modal-dialog" class="relative w-full max-w-6xl bg-white rounded-2xl shadow-2xl overflow-hidden max-h-[85vh] grid grid-cols-12 transform transition-all duration-300 ease-out opacity-0 translate-y-4 scale-95 will-change-transform">
        <!-- top-right close X -->
        <button data-modal-close class="absolute top-4 right-4 z-50 inline-flex items-center justify-center h-9 w-9 rounded-full bg-white/90 hover:bg-indigo-50 shadow-md transform transition hover:scale-105" aria-label="Cerrar">
            <svg class="h-5 w-5 text-gray-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    <!-- Left: images -->
    <!-- add `min-h-0` so flex children can shrink and internal overflow works (prevents the modal from growing) -->
    <!-- Left column: images and description - make this pane vertically scrollable when content overflows -->
    <div class="col-span-12 lg:col-span-7 p-6 flex flex-col min-h-0 custom-scroll left-pane overflow-y-auto overflow-x-hidden pr-2" style="max-height:85vh;height:85vh;">
            <div class="relative rounded-lg overflow-hidden bg-gray-100">
                <div id="modal-carousel" class="h-80 bg-gray-100 flex items-center justify-center"></div>

                <!-- arrows -->
                <button id="carousel-prev" class="absolute left-3 top-1/2 -translate-y-1/2 bg-white/90 hover:bg-white rounded-full p-2 shadow">
                    <svg class="h-5 w-5 text-gray-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                </button>
                <button id="carousel-next" class="absolute right-3 top-1/2 -translate-y-1/2 bg-white/90 hover:bg-white rounded-full p-2 shadow">
                    <svg class="h-5 w-5 text-gray-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                </button>
            </div>

            <div id="modal-thumbs" class="mt-4 flex items-center gap-2 overflow-auto"></div>

            <div class="mt-4">
                <h3 id="modal-servicio-nombre" class="text-2xl font-semibold text-gray-900"></h3>
                <p id="modal-servicio-categoria" class="text-sm text-gray-500 mt-1"></p>
            </div>

            <!-- description: let the LEFT pane handle scrolling to avoid nested scrollbars -->
            

            <div class="mt-6">
                <!-- tabs moved to right column (will render there) -->
                <div class="text-sm text-gray-700" id="modal-detalles-container">
                    <div id="modal-detalles" class="text-sm text-gray-700"></div>
                </div>
            </div>
        </div>

        <!-- Right: price block -->
        <!-- add `min-h-0` so the right column doesn't force the dialog to expand and its internal scrolls work -->
        <div class="col-span-12 lg:col-span-5 border-l p-6 flex flex-col justify-between min-h-0">
            <div class="flex-1 overflow-y-auto custom-scroll pr-2 min-h-0">
                <!-- Tabs placed here in the middle of right column -->
                <nav class="border-b mt-6">
                    <ul id="modal-tabs" class="flex gap-4 text-sm text-indigo-600">
                        <li class="py-3 border-b-2 border-transparent cursor-pointer flex items-center gap-2" data-tab="proveedor">
                            <!-- provider icon -->
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-evify-accent" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 21v-2a4 4 0 014-4h4a4 4 0 014 4v2"/></svg>
                            <span>Proveedor</span>
                        </li>
                        <li class="py-3 border-b-2 border-transparent cursor-pointer flex items-center gap-2" data-tab="caracteristicas">
                            <!-- características icon -->
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-evify-accent" fill="none" viewBox="0 0 24 24" stroke="currentColor"><circle cx="12" cy="12" r="10"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6l4 2"/></svg>
                            <span>Detalles</span>
                        </li>
                        <li class="py-3 border-b-2 border-transparent cursor-pointer flex items-center gap-2" data-tab="resenas">
                            <!-- reviews icon -->
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-evify-accent" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.966a1 1 0 00.95.69h4.18c.969 0 1.371 1.24.588 1.81l-3.388 2.46a1 1 0 00-.364 1.118l1.287 3.966c.3.921-.755 1.688-1.54 1.118l-3.388-2.46a1 1 0 00-1.176 0l-3.388 2.46c-.784.57-1.839-.197-1.54-1.118l1.287-3.966a1 1 0 00-.364-1.118L2.045 9.393c-.783-.57-.38-1.81.588-1.81h4.18a1 1 0 00.95-.69l1.286-3.966z"/></svg>
                            <span>Reseñas</span>
                        </li>
                        <li class="py-3 border-b-2 border-transparent cursor-pointer flex items-center gap-2" data-tab="disponibilidad">
                            <!-- availability / calendar icon -->
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-evify-accent" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3M3 11h18M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <span>Disponibilidad</span>
                        </li>
                    </ul>
                </nav>

                <div id="tab-contents" class="mt-4">
                    <div data-content="proveedor" class="tab-pane h-full">
                        <div class="flex justify-center">
                            <div class="bg-gray-50 rounded-lg shadow p-4 w-full max-w-md">
                                <div class="flex items-center gap-3">
                                    <img id="modal-provider-foto" class="h-10 w-10 rounded-full object-cover bg-gray-100 transition-opacity duration-200 ease-in-out" alt="Foto proveedor" style="display:none; opacity:0;" />
                                    <div id="modal-provider-empresa" class="font-semibold text-lg accent-text"></div>
                                </div>
                                <div class="mt-3 space-y-2 text-sm text-gray-700">
                                    <div class="flex items-center gap-2">
                                        <!-- Teléfono: Material Icons -->
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-evify-accent" viewBox="0 0 24 24" fill="currentColor">
                                            <path d="M6.62 10.79a15.05 15.05 0 006.59 6.59l2.2-2.2a1 1 0 011.11-.27c1.21.49 2.53.76 3.88.76a1 1 0 011 1v3.5a1 1 0 01-1 1C10.07 22 2 13.93 2 4.5a1 1 0 011-1H6.5a1 1 0 011 1c0 1.35.27 2.67.76 3.88a1 1 0 01-.27 1.11l-2.2 2.2z"/>
                                        </svg>
                                        <span id="modal-provider-telefono"></span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <!-- Correo: Material Icons -->
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-evify-accent" viewBox="0 0 24 24" fill="currentColor">
                                            <path d="M20 4H4a2 2 0 00-2 2v12a2 2 0 002 2h16a2 2 0 002-2V6a2 2 0 00-2-2zm0 2v.01L12 13 4 6.01V6h16zm0 12H4V8l8 5 8-5v10z"/>
                                        </svg>
                                        <span id="modal-provider-email"></span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <!-- Sitio web: Material Icons -->
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-evify-accent" viewBox="0 0 24 24" fill="currentColor">
                                            <path d="M3.9 12a5 5 0 017.07-7.07l1.41 1.41a1 1 0 01-1.41 1.41l-1.41-1.41A3 3 0 105.32 13.41l1.41-1.41a1 1 0 011.41 1.41l-1.41 1.41A5 5 0 013.9 12zm16.2 0a5 5 0 01-7.07 7.07l-1.41-1.41a1 1 0 011.41-1.41l1.41 1.41A3 3 0 1018.68 10.59l-1.41 1.41a1 1 0 01-1.41-1.41l1.41-1.41A5 5 0 0120.1 12z"/>
                                        </svg>
                                        <a id="modal-provider-web" href="#" target="_blank" class="text-evify-accent underline"></a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div data-content="caracteristicas" class="tab-pane hidden">
                        <!-- Descripción del servicio (Detalles) -->
                        <div id="modal-servicio-descripcion" class="mt-2 text-sm text-gray-700 pr-2 min-h-0 break-words custom-scroll bg-white p-3 rounded-lg max-h-36 overflow-y-auto">
                            <!-- La descripción se inyecta desde JS -->
                        </div>
                        <div id="modal-caracteristicas" class="space-y-2 text-sm text-gray-700 p-4 bg-gray-50 rounded-lg shadow mt-3">
                            <!-- Aquí se mostrarán las características del servicio -->
                        </div>
                    </div>
                    <div data-content="resenas" class="tab-pane hidden">
                        <div id="modal-opiniones" class="space-y-3 max-h-48 overflow-y-auto custom-scroll text-sm text-gray-700 pr-2 min-h-0"></div>
                    </div>
                    <div data-content="disponibilidad" class="tab-pane hidden">
                        <div class="text-sm text-gray-700">Disponibilidad (pendiente de implementación)</div>
                    </div>
                </div>

                <!-- Sección de cotización dinámica eliminada según indicación -->
            </div>

            <!-- divider above price -->
            <div class="border-t divider-light mb-2"></div>
            <!-- Bloque de precio movido abajo, sticky footer on mobile -->
            <div id="servicio-modal-footer" class="mt-3 bg-white">
                <div class="max-w-full px-0 sm:px-0">
                    <div class="flex items-start gap-3 mb-4 p-3">
                        <div class="flex-1">
                            <div id="modal-price-label" class="text-sm text-gray-500">Precio</div>
                            <div class="mt-2 flex items-end gap-3 whitespace-nowrap">
                                <div id="modal-price-big" class="text-2xl font-semibold accent-text">$0.00</div>
                                <div id="modal-price-note" class="text-sm divider-light">/ <span id="modal-price-note-text" class="align-baseline accent-text"></span></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="p-3 border-t bg-white">
                    <div id="modal-cotizar-exception" class="text-sm text-gray-600 mb-2"></div>
                    <button id="btn-cotizar" class="w-full px-4 py-3 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold transition transform hover:-translate-y-0.5">Cotizar servicio</button>
                </div>
            </div>

    <style>
        /* Make the footer sticky on small screens so the Cotizar button is always reachable */
        @media (max-width: 1024px) {
            #servicio-modal-footer { position: sticky; bottom: 0; z-index: 40; box-shadow: 0 -8px 24px -12px rgba(2,6,23,0.12); }
            #servicio-modal-footer .p-3 { padding-bottom: env(safe-area-inset-bottom, 12px); }
        }
    </style>
        </div

    </div>
    <script>window.EvifyAuth = {!! auth()->check() ? 'true' : 'false' !!};</script>
</div>
