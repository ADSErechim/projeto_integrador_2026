<?php

namespace App\Http\Controllers;

/**
 * Base dos controllers da aplicação. A autorização é feita em cada controller
 * pelas Policies e Gates (Gate::authorize), e não por herança.
 */
abstract class Controller
{
}
