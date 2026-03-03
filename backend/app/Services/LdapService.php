<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class LdapService
{
    private $ldapConn;
    private $ldapHost = 'mail.iusa.com.mx';
    private $ldapPort = 389;
    private $baseDn = 'ou=people,dc=iusa,dc=com,dc=mx';

    private function conectar()
    {
        try {
            $ldapUri = "ldaps://{$this->ldapHost}:{$this->ldapPort}";
            $this->ldapConn = ldap_connect($ldapUri);

            if (!$this->ldapConn) {
                Log::error('No se pudo conectar al servidor LDAP');
                return false;
            }

            ldap_set_option($this->ldapConn, LDAP_OPT_PROTOCOL_VERSION, 3);
            ldap_set_option($this->ldapConn, LDAP_OPT_REFERRALS, 0);
            ldap_set_option($this->ldapConn, LDAP_OPT_NETWORK_TIMEOUT, 10);

            ldap_set_option($this->ldapConn, LDAP_OPT_X_TLS_REQUIRE_CERT, LDAP_OPT_X_TLS_NEVER);
            ldap_set_option($this->ldapConn, LDAP_OPT_X_TLS_ALLOW, 1);

            return true;
        } catch (\Exception $e) {
            Log::error('Error conectando a LDAP: ' . $e->getMessage());
            return false;
        }
    }

    public function autenticar($username, $password)
    {
        try {
            if (empty($username) || empty($password)) {
                return false;
            }

            if (!$this->conectar()) {
                Log::warning('No se pudo conectar al servidor LDAP');
                return false;
            }

            $userDn = "uid={$username},{$this->baseDn}";

            Log::info('Intentando autenticar en LDAPS', [
                'username' => $username,
                'host' => $this->ldapHost,
                'port' => $this->ldapPort
            ]);

            $ldapBind = @ldap_bind($this->ldapConn, $userDn, $password);

            if ($ldapBind) {
                Log::info('Autenticación LDAPS exitosa', ['username' => $username]);

                $userInfo = $this->obtenerInfoUsuario($username);

                $this->desconectar();
                return $userInfo;
            }

            $error = ldap_error($this->ldapConn);
            Log::warning('Error en autenticación LDAPS', [
                'username' => $username,
                'error' => $error
            ]);

            $this->desconectar();
            return false;
        } catch (\Exception $e) {
            Log::error('Excepción en autenticación LDAPS: ' . $e->getMessage());
            return false;
        }
    }

    private function obtenerInfoUsuario($username)
    {
        try {
            $search = ldap_search(
                $this->ldapConn,
                $this->baseDn,
                "(uid={$username})",
                ['uid', 'cn', 'givenName', 'sn', 'mail', 'telephoneNumber', 'title']
            );

            if ($search) {
                $entries = ldap_get_entries($this->ldapConn, $search);

                if ($entries['count'] > 0) {
                    return [
                        'username' => $username,
                        'nombre_completo' => $entries[0]['cn'][0] ?? $username,
                        'nombre' => $entries[0]['givenname'][0] ?? '',
                        'apellidos' => $entries[0]['sn'][0] ?? '',
                        'email' => $entries[0]['mail'][0] ?? $username . '@iusa.com.mx',
                        'telefono' => $entries[0]['telephonenumber'][0] ?? '',
                        'puesto' => $entries[0]['title'][0] ?? ''
                    ];
                }
            }

            return [
                'username' => $username,
                'nombre_completo' => $username,
                'email' => $username . '@iusa.com.mx'
            ];
        } catch (\Exception $e) {
            Log::error('Error obteniendo info LDAP: ' . $e->getMessage());
            return [
                'username' => $username,
                'nombre_completo' => $username,
                'email' => $username . '@iusa.com.mx'
            ];
        }
    }

    private function desconectar()
    {
        if ($this->ldapConn) {
            ldap_close($this->ldapConn);
            $this->ldapConn = null;
        }
    }
}
