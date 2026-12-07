<?php

namespace App\Http\Controllers;

use App\Models\Nucleus;
use Illuminate\Http\Request;

abstract class Controller
{
    protected function currentNucleus(Request $request): ?Nucleus
    {
        $nucleus = $request->attributes->get('current_nucleus');

        return $nucleus instanceof Nucleus ? $nucleus : null;
    }

    protected function requireNucleus(Request $request): Nucleus
    {
        $nucleus = $this->currentNucleus($request);

        if ($nucleus === null) {
            abort(403, 'Não existe nenhum núcleo ativo selecionado.');
        }

        return $nucleus;
    }
}
