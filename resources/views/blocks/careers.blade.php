@php($jobs = \App\Models\CareerOpening::active()->get())
<x-site.section :d="$d">
    <div class="container-x">
        <x-site.heading :d="$d" />
        @include('site.partials.job-list', ['jobs' => $jobs])
    </div>
</x-site.section>
