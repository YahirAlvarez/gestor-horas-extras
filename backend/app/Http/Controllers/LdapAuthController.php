<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Auth\Services\LdapService;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class LdapAuthController extends Controller
{
    protected $ldapService;
    
    public function __construct(LdapService $ldapService)
    {
        $this->ldapService = $ldapService;
    }
    
    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string'
        ]);
        
        try {
            $username = $request->username;
            $password = $request->password;
            
            $username = str_replace(['@iusa.com.mx', '@MAIL'], '', $username);
            
            $ldapResult = $this->ldapService->autenticar($username, $password);
            
            if (!$ldapResult) {
                return response()->json([
                    'success' => false,
                    'message' => 'Credenciales incorrectas'
                ], 401);
            }
            
            $user = $this->findOrCreateUser($username, $ldapResult['user_info']);
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario no autorizado en el sistema'
                ], 403);
            }
            
            $token = $user->createToken('auth_token')->plainTextToken;
            
            Log::info('Login LDAP exitoso', [
                'user_id' => $user->id,
                'username' => $username,
                'rol' => $user->rol
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Autenticación exitosa',
                'token' => $token,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'rol' => $user->rol,
                    'departamento' => $user->departamento
                ]
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error en login LDAP: ' . $e->getMessage(), [
                'username' => $request->username,
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error en autenticación'
            ], 500);
        }
    }
    
    private function findOrCreateUser($username, $ldapInfo = null)
    {
        $user = User::where('username', $username)
            ->orWhere('email', $username . '@iusa.com.mx')
            ->first();
        
        if ($user) {
            if ($ldapInfo) {
                $user->name = $ldapInfo['cn'] ?? $user->name;
                $user->email = $ldapInfo['mail'] ?? $user->email;
                $user->save();
            }
            
            return $user;
        }
        
        if (config('ldap.auto_create_users', false)) {
            return $this->createUserFromLdap($username, $ldapInfo);
        }
        
        return null;
    }
    
    private function createUserFromLdap($username, $ldapInfo)
    {
        try {
            $rol = 'Colaborador';
            $user = User::create([
                'name' => $ldapInfo['cn'] ?? $username,
                'email' => $ldapInfo['mail'] ?? $username . '@iusa.com.mx',
                'username' => $username,
                'password' => Hash::make(Str::random(16)),
                'rol' => $rol,
                'departamento' => $ldapInfo['department'] ?? null,
                'telefono' => $ldapInfo['telephone'] ?? null,
                'activo' => true,
                'auth_type' => 'ldap'
            ]);
            
            Log::info('Usuario creado desde LDAP', [
                'user_id' => $user->id,
                'username' => $username
            ]);
            
            return $user;
            
        } catch (\Exception $e) {
            Log::error('Error creando usuario desde LDAP: ' . $e->getMessage());
            return null;
        }
    }
    
    public function testConnection(Request $request)
    {
        if (Auth::user()->rol !== 'Director') {
            return response()->json([
                'success' => false,
                'message' => 'No autorizado'
            ], 403);
        }
        
        $result = $this->ldapService->probarConexion();
        
        return response()->json($result);
    }
    
    public function searchUsers(Request $request)
    {
        if (Auth::user()->rol !== 'Director') {
            return response()->json([
                'success' => false,
                'message' => 'No autorizado'
            ], 403);
        }
        
        $filtro = $request->get('filtro', '(objectclass=inetOrgPerson)');
        $usuarios = $this->ldapService->buscarUsuarios($filtro);
        
        return response()->json([
            'success' => true,
            'data' => $usuarios
        ]);
    }
}