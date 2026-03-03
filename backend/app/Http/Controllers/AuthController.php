<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\LdapService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    protected $ldapService;
    
    public function __construct(LdapService $ldapService)
    {
        $this->ldapService = $ldapService;
    }

    public function login(Request $request)
    {
        Log::info('Login attempt', ['correo' => $request->correo, 'method' => $request->method()]);
        
        if ($request->isMethod('options')) {
            return response('', 200)
                ->header('Access-Control-Allow-Origin', 'http://localhost:5173')
                ->header('Access-Control-Allow-Methods', 'POST, GET, OPTIONS')
                ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization')
                ->header('Access-Control-Allow-Credentials', 'true');
        }

        try {
            $request->validate([
                'correo' => 'required|email',
                'password' => 'required'
            ]);

            $correoParts = explode('@', $request->correo);
            $username = $correoParts[0];
            
            Log::info('Procesando login', ['username' => $username]);

            $user = User::where('correo', $request->correo)->first();

            if (!$user) {
                Log::warning('Usuario no encontrado en BD local', ['correo' => $request->correo]);
                throw ValidationException::withMessages([
                    'correo' => ['Usuario no registrado en el sistema.'],
                ]);
            }

            if (Hash::check($request->password, $user->password)) {
                Log::info('Login local exitoso', ['user_id' => $user->id]);
                
                $token = $user->createToken('auth-token')->plainTextToken;

                return response()->json([
                    'success' => true,
                    'token' => $token,
                    'user' => [
                        'id' => $user->id,
                        'nombre' => $user->nombre,
                        'correo' => $user->correo,
                        'rol' => $user->rol
                    ]
                ])->header('Access-Control-Allow-Origin', 'http://localhost:5173')
                  ->header('Access-Control-Allow-Credentials', 'true');
            }

            Log::warning('Contraseña incorrecta', ['correo' => $request->correo]);
            
            throw ValidationException::withMessages([
                'correo' => ['Las credenciales son incorrectas.'],
            ]);

        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error('Error en login: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Error en el servidor'
            ], 500)->header('Access-Control-Allow-Origin', 'http://localhost:5173')
                   ->header('Access-Control-Allow-Credentials', 'true');
        }
    }

    public function logout(Request $request)
    {
        try {
            $request->user()->currentAccessToken()->delete();
            
            return response()->json([
                'success' => true,
                'message' => 'Sesión cerrada exitosamente'
            ])->header('Access-Control-Allow-Origin', 'http://localhost:5173')
              ->header('Access-Control-Allow-Credentials', 'true');
              
        } catch (\Exception $e) {
            Log::error('Error en logout: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Error al cerrar sesión'
            ], 500)->header('Access-Control-Allow-Origin', 'http://localhost:5173')
                   ->header('Access-Control-Allow-Credentials', 'true');
        }
    }

    public function me(Request $request)
    {
        try {
            return response()->json([
                'success' => true,
                'user' => $request->user()
            ])->header('Access-Control-Allow-Origin', 'http://localhost:5173')
              ->header('Access-Control-Allow-Credentials', 'true');
              
        } catch (\Exception $e) {
            Log::error('Error en me: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener usuario'
            ], 500)->header('Access-Control-Allow-Origin', 'http://localhost:5173')
                   ->header('Access-Control-Allow-Credentials', 'true');
        }
    }
}