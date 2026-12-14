<?php

it('keeps the recruitment link disabled before an open period is loaded', function () {
    $this->get('/open-recruitment')
        ->assertOk()
        ->assertSee('aria-disabled="true"', false)
        ->assertSee('tabindex="-1"', false);
});
