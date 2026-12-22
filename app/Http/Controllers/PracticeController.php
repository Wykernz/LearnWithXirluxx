<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class PracticeController extends Controller
{
    public function index(Request $request): View
    {
        $mode = (string) $request->query('mode', 'quiz');
        if (! in_array($mode, ['quiz', 'coding', 'debugging', 'making'], true)) {
            $mode = 'quiz';
        }

        return view('practice.index', [
            'initialMode' => $mode,
        ]);
    }
}
