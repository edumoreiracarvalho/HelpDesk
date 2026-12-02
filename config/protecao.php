<?php

if (session_status() === PHP_SESSION_NONE) {

    $https =
        !empty($_SERVER["HTTPS"]) &&
        $_SERVER["HTTPS"] !== "off";

    ini_set(
        "session.use_strict_mode",
        "1"
    );

    session_set_cookie_params([
        "lifetime" => 0,
        "path" => "/",
        "secure" => $https,
        "httponly" => true,
        "samesite" => "Lax"
    ]);

    session_start();
}

function protegerPagina(int $perfilPermitido): void
{
    if (
        !isset(
            $_SESSION["usuario_id"],
            $_SESSION["perfil_id"]
        )
    ) {
        header("Location: ../login.php");
        exit;
    }

    if (
        (int) $_SESSION["perfil_id"] !==
        $perfilPermitido
    ) {
        header("Location: ../login.php");
        exit;
    }
}

function gerarTokenCsrf(): string
{
    if (
        empty($_SESSION["csrf_token"])
    ) {
        $_SESSION["csrf_token"] =
            bin2hex(
                random_bytes(32)
            );
    }

    return $_SESSION["csrf_token"];
}

function validarTokenCsrf(string $token): bool
{
    if (
        empty($_SESSION["csrf_token"]) ||
        $token === ""
    ) {
        return false;
    }

    return hash_equals(
        $_SESSION["csrf_token"],
        $token
    );
}