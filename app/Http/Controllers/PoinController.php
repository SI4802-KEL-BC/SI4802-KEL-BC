<?php

namespace App\Http\Controllers;

use App\Services\PointBalanceService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Throwable;

class PoinController extends Controller
{
    public function __construct(private readonly PointBalanceService $saldoPoin) {}

    public function index(Request $request): View|Response
    {
        try {
            return view('poin.index', $this->saldoPoin->dashboard($request->user()));
        } catch (Throwable $exception) {
            report($exception);

            return response()->view('poin.error', [], 503);
        }
    }
}
