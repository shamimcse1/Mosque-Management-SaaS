<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Api\ApiResponse;

/**
 * Base controller for the mobile/JSON API. Provides the standard response
 * envelope (see ApiResponse) to every API endpoint. All /api/v1 controllers
 * extend this so success/error payloads stay consistent.
 */
abstract class ApiController extends Controller
{
    use ApiResponse;
}
