{{-- How to use an online tool, as a video ('video' in config/tools.php). Nothing loads before the visitor presses play. --}}
<video controls playsinline preload="none" width="1920" height="1080" class="h-auto w-full rounded-xl" aria-label="{{ \App\Services\OnlineTools::text($tool, 'video_title') }}"
    poster="{{ asset(\App\Services\OnlineTools::video($tool).'.jpg') }}" src="{{ asset(\App\Services\OnlineTools::video($tool).'.mp4') }}"></video>
