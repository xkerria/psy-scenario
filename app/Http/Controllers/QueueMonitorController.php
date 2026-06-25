<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class QueueMonitorController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::location('/'.config('horizon.path'));
    }
}
