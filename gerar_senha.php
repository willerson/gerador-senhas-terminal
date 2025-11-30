#!/usr/bin/env php
<?php

function prompt(string $message): string
{
    echo $message;
    return trim(fgets(STDIN));
}

function yes(string $s): bool
{
    return in_array(strtolower(trim($s)), ['y', 's', 'yes', 'sim', '1']);
}

function rchar(string $chars): string
{
    return $chars[random_int(0, strlen($chars) - 1)];
}

function shuffleSecure(string $str): string
{
    $arr = str_split($str);
    for ($i = count($arr) - 1; $i > 0; $i--) {
        $j = random_int(0, $i);
        [$arr[$i], $arr[$j]] = [$arr[$j], $arr[$i]];
    }
    return implode('', $arr);
}

echo "\n=== GERADOR DE SENHAS 🔐 ===\n\n";

// Quantidade de senhas
$qty = (int) prompt("Quantas senhas deseja gerar? (padrão 1): ");
if ($qty <= 0) {
    $qty = 1;
}

// Pergunta ANTES de tudo sobre super forte
$superStrong = yes(prompt("Ativar modo SUPER FORTE (16 caracteres, todos os tipos)? [y/N]: "));

// Definição dos conjuntos
$lower  = 'abcdefghijkmnpqrstuvwxyz';
$upper  = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
$number = '23456789';
$special = '!@#$%&*()-_=+[]{}<>?';

// Flags de uso
$useLower  = false;
$useUpper  = false;
$useNumber = false;
$useSpecial = false;
$length    = 0;

// --- SUPER FORTE (não pergunta mais nada de tipo/tamanho) ---
if ($superStrong) {
    echo "\n⚙ Modo SUPER FORTE ativado!\n";
    $useLower  = true;
    $useUpper  = true;
    $useNumber = true;
    $useSpecial = true;
    $length    = 16;
    echo "⚙ Tamanho fixo definido em {$length} caracteres.\n";
} else {
    // --- Tamanho da senha (somente se NÃO for super forte) ---
    $length = (int) prompt("Tamanho da senha (padrão recomendado 12): ");
    if ($length <= 0) {
        echo "⚠ Tamanho inválido. Usando 12 como padrão.\n";
        $length = 12;
    }

    // --- Fluxo normal (Opção B: tem que escolher pelo menos 1 tipo) ---
    do {
        echo "\nSelecione os tipos de caracteres:\n";

        // [Y/n] → padrão S
        $resp = prompt("Incluir letras minúsculas? [Y/n]: ");
        $useLower = ($resp === '') ? true : yes($resp);

        // [Y/n] → padrão S
        $resp = prompt("Incluir letras maiúsculas? [Y/n]: ");
        $useUpper = ($resp === '') ? true : yes($resp);

        // [y/N] → padrão N
        $resp = prompt("Incluir números? [y/N]: ");
        $useNumber = ($resp === '') ? false : yes($resp);

        // [y/N] → padrão N
        $resp = prompt("Incluir caracteres especiais? [y/N]: ");
        $useSpecial = ($resp === '') ? false : yes($resp);

        if (!$useLower && !$useUpper && !$useNumber && !$useSpecial) {
            echo "\n❌ Você precisa selecionar pelo menos um tipo de caractere.\n   Tente novamente.\n";
        }
    } while (!$useLower && !$useUpper && !$useNumber && !$useSpecial);
}

// --- Construção do pool ---
$pool = '';
$mustSets = [];

if ($useLower) {
    $pool .= $lower;
    $mustSets[] = $lower;
}
if ($useUpper) {
    $pool .= $upper;
    $mustSets[] = $upper;
}
if ($useNumber) {
    $pool .= $number;
    $mustSets[] = $number;
}
if ($useSpecial) {
    $pool .= $special;
    $mustSets[] = $special;
}

// --- Verificador de força ---
function isStrongPassword(int $length, bool $useLower, bool $useUpper, bool $useNumber, bool $useSpecial): bool
{
    if ($length < 12) return false;
    if (!$useLower || !$useUpper || !$useNumber || !$useSpecial) return false;
    return true;
}

echo "\n=== RESULTADO ===\n\n";

$lastPassword = '';

for ($i = 1; $i <= $qty; $i++) {

    // Obrigatório: 1 de cada tipo escolhido
    $req = '';
    foreach ($mustSets as $set) {
        $req .= rchar($set);
    }

    // Completar restante
    while (strlen($req) < $length) {
        $req .= rchar($pool);
    }

    // Embaralhar
    $password = shuffleSecure($req);
    $lastPassword = $password;

    // Força
    $strong = isStrongPassword($length, $useLower, $useUpper, $useNumber, $useSpecial);

    echo "Senha #{$i}: {$password}\n";

    if ($strong) {
        echo "   ✅ Senha considerada FORTE.\n\n";
    } else {
        echo "   ⚠ AVISO: Senha considerada fraca.\n";
        echo "      - Recomendado: 12+ caracteres\n";
        echo "      - Usar minúscula, maiúscula, número e especial.\n\n";
    }
}

// --- Copiar automaticamente APENAS se for 1 senha ---
if ($qty == 1 && $lastPassword !== '') {

    function copyClipboard($text): bool
    {
        // Detecta se está rodando dentro do WSL
        $isWSL = false;

        $uname = php_uname('r');
        if (stripos($uname, 'microsoft') !== false || stripos($uname, 'WSL') !== false) {
            $isWSL = true;
        } elseif (is_file('/proc/sys/fs/binfmt_misc/WSLInterop')) {
            $isWSL = true;
        }

        // Se for WSL, usa o clip.exe do Windows
        if ($isWSL) {
            $cmd = '/mnt/c/Windows/System32/clip.exe';
            if (!is_file($cmd)) {
                // Caminho alternativo em algumas instalações
                $cmd = 'clip.exe';
            }

            $p = @proc_open($cmd, [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $pipes);
            if (is_resource($p)) {
                fwrite($pipes[0], $text);
                fclose($pipes[0]);
                return proc_close($p) === 0;
            }
            return false;
        }

        // Caso contrário, segue a lógica normal (Mac, Windows nativo, Linux com X/Wayland)
        $os = PHP_OS_FAMILY;
        $cmds = match ($os) {
            'Darwin'  => ['pbcopy'],
            'Windows' => ['clip'],
            default   => ['wl-copy', 'xclip -selection clipboard', 'xsel --clipboard --input']
        };

        foreach ($cmds as $cmd) {
            $p = @proc_open($cmd, [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $pipes);
            if (is_resource($p)) {
                fwrite($pipes[0], $text);
                fclose($pipes[0]);
                if (proc_close($p) === 0) return true;
            }
        }
        return false;
    }


    echo copyClipboard($lastPassword)
        ? "\n📋 Senha copiada para o clipboard!\n"
        : "\n⚠ Não foi possível copiar automaticamente.\n";
}

echo "\n🔒 Use com segurança!\n";
