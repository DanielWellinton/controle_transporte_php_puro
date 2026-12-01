<?php

if (!function_exists('has_role')) {
    function has_role(string|array $roles): bool {
        $userRoles = $_SESSION['usuario']['papeis'] ?? [];

        if (!is_iterable($userRoles)) {
            return false;
        }

        $requiredRoles = is_string($roles) ? [$roles] : $roles;

        foreach ($userRoles as $role) {
            if ($role instanceof \__PHP_Incomplete_Class) {
                continue;
            }

            $roleName = null;
            if (is_object($role)) {
                if (method_exists($role, 'getDescricao')) {
                    $roleName = $role->getDescricao();
                }
            } elseif (is_string($role)) {
                $roleName = $role;
            }

            if ($roleName !== null && in_array($roleName, $requiredRoles, true)) {
                return true;
            }
        }

        return false;
    }
}