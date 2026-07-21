<?php
/**
 * Gerador de Senhas Hash
 * Utilitário para gerar hashes de senhas para o sistema
 */

// Exemplo de uso:
// php utils/password_generator.php

echo "=== GERADOR DE SENHAS HASH ===\n\n";

// Senhas padrão do sistema
$senhas = [
    'admin123',
    'gerente123'
];

echo "Senhas geradas:\n\n";

foreach ($senhas as $senha) {
    $hash = password_hash($senha, PASSWORD_DEFAULT);
    echo "Senha: $senha\n";
    echo "Hash: $hash\n\n";
}

// Para gerar uma senha customizada, descomente e modifique:
// $minha_senha = "minha_senha_aqui";
// echo "Hash da sua senha: " . password_hash($minha_senha, PASSWORD_DEFAULT) . "\n";

echo "=== FIM ===\n";
?>

