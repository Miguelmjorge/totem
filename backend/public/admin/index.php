<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/conexao.php';
require_once __DIR__ . '/../../src/admin.php';

header('Cache-Control: no-store');
header('X-Frame-Options: DENY');
session_name('laricafe_adm');
session_start(['use_strict_mode' => 1, 'cookie_httponly' => true, 'cookie_samesite' => 'Strict',
    'cookie_secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'cookie_path' => rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/']);
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$aviso = $_SESSION['aviso'] ?? '';
unset($_SESSION['aviso']);
$erro = '';
$pronto = false;
try {
    $pdo = conectarBanco();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals($_SESSION['csrf'], campo('csrf', 64))) {
            http_response_code(403);
            throw new DomainException('Sessão inválida. Recarregue a página.');
        }
        $acao = campo('acao', 16);
        if ($acao === 'entrar') {
            $q = $pdo->prepare('SELECT usuario, senha_hash,
                (falhas >= 8 AND ultima_falha > NOW() - INTERVAL 10 MINUTE) AS bloqueado
                FROM administradores WHERE usuario=?');
            $usuario = campo('usuario', 80);
            $q->execute([$usuario]);
            $conta = $q->fetch();
            $senha = $_POST['senha'] ?? null;
            if (!$conta || $conta['bloqueado'] || !is_string($senha) || !password_verify($senha, $conta['senha_hash'])) {
                if ($conta && !$conta['bloqueado']) {
                    $pdo->prepare('UPDATE administradores SET falhas=IF(ultima_falha > NOW() - INTERVAL 10 MINUTE, falhas+1,1),
                        ultima_falha=NOW() WHERE usuario=?')->execute([$usuario]);
                }
                http_response_code(401);
                throw new DomainException('Acesso recusado. Confira os dados ou tente novamente em dez minutos.');
            }
            $pdo->prepare('UPDATE administradores SET falhas=0, ultima_falha=NULL WHERE usuario=?')->execute([$usuario]);
            session_regenerate_id(true);
            $_SESSION['usuario'] = $conta['usuario'];
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        } elseif (!isset($_SESSION['usuario'])) {
            http_response_code(403);
            throw new DomainException('Entre para continuar.');
        } elseif ($acao === 'sair') {
            $_SESSION = [];
            session_destroy();
        } elseif ($acao === 'salvar') {
            salvarProduto($pdo);
            $_SESSION['aviso'] = 'Produto salvo.';
        } else {
            throw new DomainException('Ação desconhecida.');
        }
        header('Location: ./', true, 303);
        exit;
    }
} catch (DomainException $e) {
    $erro = $e->getMessage();
} catch (Throwable $e) {
    error_log('Admin LariCafé: ' . $e->getMessage());
    http_response_code(503);
    $erro = 'O banco do painel está indisponível. Confira a instalação e as permissões.';
}

if (isset($_SESSION['usuario'], $pdo)) {
    try {
        $dataResumo = $pdo->query("SELECT DATE_FORMAT(CURDATE(), '%d/%m/%Y')")->fetchColumn();
        $dia = 'dt_pagamento >= CURDATE() AND dt_pagamento < CURDATE() + INTERVAL 1 DAY';
        $metodos = $pdo->query("SELECT metodo, COUNT(*) AS vendas, SUM(valor) AS total
            FROM pagamentos WHERE $dia GROUP BY metodo ORDER BY metodo")->fetchAll();
        $vendas = array_sum(array_column($metodos, 'vendas'));
        $total = array_sum(array_column($metodos, 'total'));
        $custos = $pdo->query("SELECT SUM(COALESCE(i.custo_unitario, i.preco_unitario * 0.35) * i.quantidade) AS custo,
            COUNT(DISTINCT CASE WHEN i.custo_unitario IS NULL THEN p.id_pedido END) AS incompletas
            FROM pagamentos p JOIN itens i USING (id_pedido) WHERE $dia")->fetch();
        $cancelados = $pdo->query('SELECT c.id_pedido, c.dt_cancelamento, c.motivo, p.vl_total
            FROM cancelamentos c JOIN pedidos p USING (id_pedido)
            WHERE c.dt_cancelamento >= CURDATE() AND c.dt_cancelamento < CURDATE() + INTERVAL 1 DAY
            ORDER BY c.dt_cancelamento DESC, c.id_pedido DESC')->fetchAll();
        $produtos = produtosAdmin($pdo);
        $categorias = $pdo->query('SELECT id_categoria,nome_categoria FROM categorias ORDER BY id_categoria')->fetchAll();
        $faixas = array_fill(0, 8, 0.0);
        $movimento = $pdo->query("SELECT HOUR(dt_pagamento) DIV 3 AS faixa, SUM(valor) AS total
            FROM pagamentos WHERE $dia GROUP BY faixa")->fetchAll();
        foreach ($movimento as $registro) {
            $faixas[(int) $registro['faixa']] = (float) $registro['total'];
        }
        $escala = max(1, max($faixas));
        $pausados = count(array_filter($produtos, fn(array $p): bool => !(bool) $p['disponivel']));
        $ticketMedio = $vendas ? $total / $vendas : 0;
        $pronto = true;
    } catch (Throwable $e) {
        error_log('Admin LariCafé: ' . $e->getMessage());
        http_response_code(503);
        $erro = 'Não foi possível carregar os dados do painel.';
    }
}
function csrf(): string { return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">'; }
?>
<!doctype html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Administração · LariCafé</title><link rel="stylesheet" href="admin.css"></head><body>
<header><strong>LariCafé</strong><span>Administração</span>
<?php if (isset($_SESSION['usuario'])): ?><form method="post"><?= csrf() ?><button name="acao" value="sair">Sair</button></form><?php endif; ?></header>
<main>
<?php if ($erro): ?><p class="alerta" role="alert"><?= h($erro) ?></p><?php endif; ?>
<?php if ($aviso): ?><p class="aviso" role="status"><?= h($aviso) ?></p><?php endif; ?>
<?php if (!isset($_SESSION['usuario'])): ?>
<form class="login" method="post"><?= csrf() ?><h1>Acesso ao painel</h1>
<label>Usuário<input name="usuario" autocomplete="username" maxlength="80" required></label>
<label>Senha<input type="password" name="senha" autocomplete="current-password" required></label>
<button name="acao" value="entrar">Entrar</button></form>
<?php elseif ($pronto): ?>
<nav aria-label="Seções do painel"><a href="#resumo">Visão geral</a><a href="#catalogo">Cardápio</a><a href="#cancelados">Cancelamentos</a></nav>
<div class="titulo-resumo">
    <div><h1 id="resumo">Movimento de hoje</h1><p>Dados dos pedidos no modo demonstração</p></div>
    <span><?= h($dataResumo) ?></span>
</div>
<div class="metricas">
    <article class="metrica-destaque">Faturamento simulado<b><?= dinheiro($total) ?></b><small>Pagamentos aprovados hoje</small></article>
    <article>Lucro bruto simulado<b><?= dinheiro($total - (float) $custos['custo']) ?></b>
        <small><?= $custos['incompletas'] ? 'Custo estimado em 35% do preço para itens sem custo registrado.' : 'Faturamento menos o custo dos produtos.' ?></small>
    </article>
    <article>Vendas aprovadas<b><?= h($vendas) ?></b><small>Ticket médio de <?= dinheiro($ticketMedio) ?></small></article>
    <article>Cancelamentos<b><?= count($cancelados) ?></b><small>Inclui pedidos expirados</small></article>
</div>
<div class="analises">
    <section class="cartao">
        <h2>Faturamento ao longo do dia</h2>
        <?php if (!$vendas): ?><p>Nenhum pagamento aprovado hoje.</p>
        <?php else: ?>
        <ol class="grafico" aria-label="Faturamento por faixa de três horas">
        <?php foreach ($faixas as $faixa => $valor): ?>
            <?php $hora = sprintf('%02dh', $faixa * 3); ?>
            <li aria-label="<?= h($hora . ' — ' . dinheiro($valor)) ?>">
                <div class="trilho" aria-hidden="true">
                    <span class="barra" style="--altura: <?= (int) round(100 * $valor / $escala) ?>%"></span>
                </div>
                <small aria-hidden="true"><?= h($hora) ?></small>
                <small class="valor-faixa" aria-hidden="true"><?= dinheiro($valor) ?></small>
            </li>
        <?php endforeach; ?>
        </ol>
        <?php endif; ?>
    </section>
    <section class="cartao">
        <h2>Formas de pagamento</h2>
        <?php if (!$metodos): ?><p>Nenhum pagamento aprovado hoje.</p><?php else: ?>
        <ul class="metodos">
        <?php foreach ($metodos as $m): ?>
            <li><span><strong><?= h([1=>'Crédito',2=>'Débito',3=>'Pix'][$m['metodo']] ?? 'Outro') ?></strong>
            <small><?= h($m['vendas']) ?> venda(s)</small></span><b><?= dinheiro($m['total']) ?></b></li>
        <?php endforeach; ?></ul><?php endif; ?>
    </section>
</div>
<h2 id="catalogo">Cardápio <small><?= count($produtos) ?> cadastrados · <?= h($pausados) ?> pausados</small></h2>
<?php
$novoProduto = ['id_produto'=>0,'nome'=>'','descricao'=>'','preco'=>'','custo_unitario'=>null,
    'estoque'=>0,'disponivel'=>0,'imagem'=>'','id_categoria'=>$categorias[0]['id_categoria'] ?? 0,'nome_categoria'=>''];
array_unshift($produtos, $novoProduto);
foreach ($produtos as $p): ?>
<details><summary>
<?php if ($p['imagem']): ?><img src="<?= h($p['imagem']) ?>" loading="lazy" alt=""><?php endif; ?>
<?php if (!$p['id_produto']): ?><span><strong>Cadastrar produto</strong></span><?php else: ?><span><strong><?= h($p['nome']) ?></strong><small><?= h($p['nome_categoria']) ?></small></span>
<span><?= dinheiro($p['preco']) ?><small><?= !$p['disponivel'] ? 'Pausado' : ($p['estoque'] > 0 ? 'Ativo' : 'Esgotado') ?> · <?= h($p['estoque']) ?> un.</small></span>
<?php endif; ?></summary><form class="editor" method="post"><?= csrf() ?>
<input type="hidden" name="id" value="<?= h($p['id_produto']) ?>"><input type="hidden" name="versao" value="<?= versaoProduto($p) ?>">
<label>Nome<input name="nome" maxlength="100" value="<?= h($p['nome']) ?>" required></label>
<label>Categoria<select name="categoria"><?php foreach ($categorias as $c): ?><option value="<?= h($c['id_categoria']) ?>" <?= $p['id_categoria']==$c['id_categoria']?'selected':'' ?>><?= h($c['nome_categoria']) ?></option><?php endforeach; ?></select></label>
<label class="largo">Descrição<input name="descricao" maxlength="150" value="<?= h($p['descricao']) ?>"></label>
<label>Preço (R$)<input name="preco" inputmode="decimal" value="<?= h($p['preco']) ?>" required></label>
<label>Custo unitário (R$)<input name="custo" inputmode="decimal" value="<?= h($p['custo_unitario']) ?>"></label>
<label>Estoque<input name="estoque" type="number" min="0" max="2147483647" value="<?= h($p['estoque']) ?>" required></label>
<label class="largo">URL da foto<input name="imagem" type="url" maxlength="2048" value="<?= h($p['imagem']) ?>"></label>
<label class="check"><input name="ativo" type="checkbox" <?= $p['disponivel']?'checked':'' ?>> Ativo para venda</label>
<button name="acao" value="salvar">Salvar produto</button></form></details>
<?php endforeach; ?>
<h2 id="cancelados">Pedidos cancelados hoje</h2>
<?php if (!$cancelados): ?><p>Nenhum cancelamento hoje.</p><?php else: ?><table><thead><tr><th>Pedido</th><th>Horário</th><th>Motivo</th><th>Valor</th></tr></thead><tbody>
<?php foreach ($cancelados as $c): ?><tr><td>#<?= h($c['id_pedido']) ?></td><td><?= h(substr($c['dt_cancelamento'],11)) ?></td><td><?= $c['motivo']==='expirado'?'Prazo expirado':'Cliente' ?></td><td><?= dinheiro($c['vl_total']) ?></td></tr><?php endforeach; ?></tbody></table><?php endif; endif; ?>
</main></body></html>
