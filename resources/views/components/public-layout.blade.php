@props(['title' => null, 'description' => null, 'robots' => null])
@include('layouts.public', ['title' => $title, 'description' => $description, 'robots' => $robots, 'slot' => $slot])
