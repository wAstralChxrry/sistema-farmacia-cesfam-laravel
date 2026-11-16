<aside class="fixed inset-y-0 left-0 z-30 hidden w-16 border-r border-[#CBD5E1] bg-white sm:flex sm:flex-col min-[75rem]:w-64">
    @include('layouts.sidebar-menu')
</aside>

<div id="navegacion-movil" x-show="mobileNavOpen" x-cloak class="fixed inset-0 z-40 bg-slate-950/40 sm:hidden" @click="mobileNavOpen = false" @keydown.escape.window="mobileNavOpen = false">
    <aside class="h-full w-72 max-w-[85vw] bg-white shadow-xl" @click.stop>
        @include('layouts.sidebar-menu')
    </aside>
</div>
