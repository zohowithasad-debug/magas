@props(['title' => null, 'description' => null, 'robots' => null, 'canonical' => null])
@include('layouts.public', ['title' => $title, 'description' => $description, 'robots' => $robots, 'canonical' => $canonical, 'slot' => $slot])
