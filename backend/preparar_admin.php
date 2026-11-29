<?php
// Gera o SQL de instalação para o DBA e uma senha inicial em arquivo separado.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if ($argc !== 4) { fwrite(STDERR, "Uso: php preparar_admin.php banco destino.sql acesso.txt\n"); exit(1); }
[, $banco, $arquivo, $acesso] = $argv;
if (!preg_match('/^[a-zA-Z0-9_]+$/D', $banco) || file_exists($arquivo) || file_exists($acesso)) {
    fwrite(STDERR, "Use um banco válido e caminhos novos, fora da pasta pública.\n"); exit(1);
}
require __DIR__ . '/src/conexao.php';
$pdo = conectarBanco();
$conta = $pdo->query('SELECT CURRENT_USER()')->fetchColumn();
[$usuario,$host] = explode('@', $conta, 2);
$contaSql = $pdo->quote($usuario) . '@' . $pdo->quote($host);
$senha = bin2hex(random_bytes(14));
$migracao = file_get_contents(__DIR__ . '/../database/009_administracao.sql');
if ($migracao === false) exit(1);
$sql = "USE `$banco`;\n" . $migracao
    . "\nINSERT INTO administradores (usuario,senha_hash) VALUES ('admin'," . $pdo->quote(password_hash($senha,PASSWORD_DEFAULT)) . ");\n"
    . "GRANT SELECT, UPDATE (falhas,ultima_falha) ON `$banco`.administradores TO $contaSql;\n"
    . "GRANT INSERT (nome,descricao,preco,custo_unitario,estoque,disponivel,imagem,id_categoria), UPDATE (nome,descricao,preco,custo_unitario,estoque,disponivel,imagem,id_categoria) ON `$banco`.produtos TO $contaSql;\n";
if (file_put_contents($acesso, "Usuário: admin\nSenha: $senha\n") === false || file_put_contents($arquivo,$sql) === false) exit(1);
echo "Arquivos de instalação e acesso gerados. Execute o SQL uma vez como DBA.\n";
