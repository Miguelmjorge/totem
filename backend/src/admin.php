<?php
declare(strict_types=1);

function h(mixed $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function dinheiro(mixed $valor): string
{
    return 'R$ ' . number_format((float) $valor, 2, ',', '.');
}

function produtosAdmin(PDO $pdo): array
{
    return $pdo->query('SELECT p.*, c.nome_categoria FROM produtos p
        JOIN categorias c USING (id_categoria) ORDER BY c.id_categoria, p.nome')->fetchAll();
}

function versaoProduto(array $p): string
{
    return hash('sha256', serialize(array_map('strval', [
        $p['nome'], $p['descricao'], $p['preco'], $p['custo_unitario'],
        $p['estoque'], $p['disponivel'], $p['imagem'], $p['id_categoria']
    ])));
}

function campo(string $nome, int $limite): string
{
    $valor = $_POST[$nome] ?? '';
    if (!is_string($valor) || !preg_match('//u', $valor) || mb_strlen($valor, 'UTF-8') > $limite) {
        throw new DomainException('Confira o tamanho e o conteúdo dos campos.');
    }
    return trim($valor);
}

function decimalAdmin(string $nome, bool $opcional = false): ?string
{
    $valor = str_replace(',', '.', campo($nome, 12));
    if ($opcional && $valor === '') return null;
    if (!preg_match('/^\d{1,6}(\.\d{1,2})?$/D', $valor)) {
        throw new DomainException('Informe um valor entre 0 e 999999,99.');
    }
    return $valor;
}

function salvarProduto(PDO $pdo): void
{
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $nome = campo('nome', 100);
    $descricao = campo('descricao', 150);
    $imagem = campo('imagem', 2048);
    $estoque = filter_input(INPUT_POST, 'estoque', FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 0, 'max_range' => 2147483647]]);
    $categoria = filter_input(INPUT_POST, 'categoria', FILTER_VALIDATE_INT);
    if ($id === null || $id === false || $id < 0 || !$categoria || $nome === '' || $estoque === false || $estoque === null) {
        throw new DomainException('Confira o nome, a categoria e o estoque.');
    }
    if ($imagem !== '' && (!filter_var($imagem, FILTER_VALIDATE_URL)
        || !in_array(parse_url($imagem, PHP_URL_SCHEME), ['https','http'], true))) {
        throw new DomainException('Use uma URL de imagem HTTP ou HTTPS.');
    }
    $preco = decimalAdmin('preco');
    $custo = decimalAdmin('custo', true);
    $pdo->beginTransaction();
    try {
        $q = $pdo->prepare('SELECT 1 FROM categorias WHERE id_categoria = ?');
        $q->execute([$categoria]);
        if (!$q->fetchColumn()) throw new DomainException('Categoria inválida.');
        $valores = [$nome, $descricao, $preco, $custo, $estoque,
            isset($_POST['ativo']) ? 1 : 0, $imagem, $categoria];
        if ($id === 0) {
            $q = $pdo->prepare('INSERT INTO produtos (nome,descricao,preco,custo_unitario,estoque,disponivel,imagem,id_categoria)
                VALUES (?,?,?,?,?,?,?,?)');
        } else {
            $q = $pdo->prepare('SELECT * FROM produtos WHERE id_produto = ? FOR UPDATE');
            $q->execute([$id]);
            $p = $q->fetch();
            if (!$p || !hash_equals(versaoProduto($p), campo('versao', 64))) {
                throw new DomainException('O estoque ou o cadastro mudou. Confira os valores atuais e tente novamente.');
            }
            $q = $pdo->prepare('UPDATE produtos SET nome=?, descricao=?, preco=?, custo_unitario=?,
                estoque=?, disponivel=?, imagem=?, id_categoria=? WHERE id_produto=?');
            $valores[] = $id;
        }
        $q->execute($valores);
        $pdo->commit();
    } finally {
        if ($pdo->inTransaction()) $pdo->rollBack();
    }
}
