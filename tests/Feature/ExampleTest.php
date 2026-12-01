<?php

it('redirects guest user to login', function () {
    $response = $this->get('/');

    $response->assertRedirect('/login');
});
