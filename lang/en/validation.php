<?php

/*
| English validation messages (UI language "en").
| Laravel's built-in English messages are merged automatically; this file only
| provides friendly attribute names so errors read naturally, e.g. "The trip duration field is required."
| Indonesian messages live in lang/id/validation.php.
*/
return [
    'custom' => [],

    'attributes' => [
        // Authentication & profile
        'name' => 'name', 'email' => 'email', 'password' => 'password', 'password_confirmation' => 'password confirmation',
        'current_password' => 'current password',
        // Traveller
        'title' => 'title', 'rating' => 'rating', 'comment' => 'comment',
        'items' => 'destination list', 'items.*.id' => 'destination', 'items.*.planned_duration' => 'visit duration',
        // Recommendations, Trip Planner, Search & Filter
        'budget' => 'budget', 'duration' => 'duration', 'zone' => 'location', 'interests' => 'interests', 'interests.*' => 'interest',
        'start' => 'start time', 'picks' => 'chosen destinations', 'picks.*' => 'chosen destination', 'autofill' => 'auto-fill',
        'origin_lat' => 'starting latitude', 'origin_lng' => 'starting longitude',
        'q' => 'keyword', 'category' => 'category', 'priceMin' => 'minimum price', 'priceMax' => 'maximum price', 'sort' => 'sort order',
        // Admin
        'category_id' => 'category', 'slug' => 'slug', 'description' => 'description', 'address' => 'address',
        'latitude' => 'latitude', 'longitude' => 'longitude', 'price_min' => 'minimum price', 'price_max' => 'maximum price',
        'opening_hours' => 'opening hours', 'estimated_visit_minutes' => 'estimated visit time', 'status' => 'status',
        'source_url' => 'information source', 'verified' => 'verified flag', 'facilities' => 'facilities', 'facilities.*' => 'facility',
        'images' => 'images', 'images.*' => 'image', 'image_urls' => 'image URLs', 'alt.*' => 'alt text', 'order.*' => 'image order',
    ],
];
