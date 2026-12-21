<?php

test('public page routes are accessible without authentication', function () {
    $this->get(route('home'))->assertOk();

    $this->getJson(route('restaurants.index'))->assertOk();

    $this->getJson(route('about'))
        ->assertOk()
        ->assertJson([
            'page' => 'about',
        ]);

    $this->getJson(route('contact'))
        ->assertOk()
        ->assertJson([
            'page' => 'contact',
        ]);
});
