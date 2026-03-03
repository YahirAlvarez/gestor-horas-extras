<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index()
    {
        $usuarios = User::select('id', 'nombre', 'correo', 'rol')
            ->orderBy('nombre')
            ->get();
            
        return response()->json([
            'success' => true,
            'data' => $usuarios
        ]);
    }

    public function colaboradores()
    {
        $colaboradores = User::where('rol', 'colaborador')
            ->select('id', 'nombre', 'correo', 'rol')
            ->orderBy('nombre')
            ->get();
            
        return response()->json([
            'success' => true,
            'data' => $colaboradores
        ]);
    }
}