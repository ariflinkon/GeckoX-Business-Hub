{{-- Header of the pages that belong to an online tool with a look of its own ($face). --}}
<header class="border-b border-line bg-surface">
    <div class="container-x flex h-16 items-center justify-between gap-4">
        <x-site.face-logo :face="$face" />
        @include('partials.lang-switch')
    </div>
</header>
