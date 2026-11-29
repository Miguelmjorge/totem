const painelPagamento = document.getElementById("painelPagamento");
const mensagemCarregamento = document.getElementById("mensagemCarregamento");
const numeroPedido = document.getElementById("numeroPedido");
const totalPedido = document.getElementById("totalPedido");
const instrucaoPagamento = document.getElementById("instrucaoPagamento");
const estadoPagamento = document.getElementById("estadoPagamento");
const botoesMetodo = document.querySelectorAll("[data-metodo]");

let pedidoAtual = null;
let metodoSelecionado = null;

const instrucoes = {
    credito: "Aproxime ou insira o cartão de crédito na maquininha.",
    debito: "Aproxime ou insira o cartão de débito na maquininha.",
    pix: "Escaneie o QR Code exibido na maquininha.",
};

let pagamentoEmAndamento = false;
let pagamentoConcluido = false;

function mostrarPagamentoAprovado(id) {
    pagamentoConcluido = true;
    botoesMetodo.forEach((botao) => { botao.disabled = true; });
    instrucaoPagamento.textContent = '';
    estadoPagamento.textContent = 'Pagamento simulado aprovado.';
    document.getElementById('novoPedido').hidden = false;

    try {
        if (sessionStorage.getItem("laricafePedidoEmPagamento") === String(id)) {
            const referencia = JSON.parse(
                sessionStorage.getItem("laricafeCarrinhoEmPagamento") || "null"
            );

            if (referencia?.idPedido === id) {
                // O carrinho pode ter sido alterado em outra aba após o envio.
                if (localStorage.getItem("laricafeCarrinho") === referencia.carrinhoSalvo) {
                    localStorage.removeItem("laricafeCarrinho");
                }
                sessionStorage.removeItem("laricafeCarrinhoEmPagamento");
            }

            sessionStorage.removeItem("laricafePedidoEmPagamento");
        }
    } catch (erro) {
        console.error("Não foi possível limpar a referência do pedido:", erro);
    }
}

async function selecionarMetodo(metodo) {
    if (!pedidoAtual || pagamentoEmAndamento || pagamentoConcluido || !Object.hasOwn(instrucoes, metodo)) {
        return;
    }

    metodoSelecionado = metodo;

    botoesMetodo.forEach((botao) => {
        botao.setAttribute(
            "aria-pressed",
            String(botao.dataset.metodo === metodoSelecionado)
        );
    });

    instrucaoPagamento.textContent = instrucoes[metodoSelecionado];
    pagamentoEmAndamento = true;
    botoesMetodo.forEach((botao) => { botao.disabled = true; });
    estadoPagamento.textContent = "Processando pagamento simulado...";

    try {
        await new Promise((resolver) => setTimeout(resolver, 5000));
        const resposta = await fetch("../../backend/public/pagamento.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                id_pedido: pedidoAtual.id_pedido,
                metodo,
                resultado: "aprovado",
            }),
            signal: AbortSignal.timeout(15000),
        });
        const dados = await resposta.json();

        if (!resposta.ok) {
            throw new Error(dados.erro || "Não foi possível confirmar o pagamento.");
        }

        if (dados.id_pedido !== pedidoAtual.id_pedido) {
            throw new Error("O servidor retornou um pagamento inválido.");
        }

        if (dados.resultado === "recusado") {
            estadoPagamento.textContent = "Pagamento recusado. Tente outro método.";
        } else if (dados.resultado === "aprovado" && Number.isInteger(dados.id_pagamento)) {
            mostrarPagamentoAprovado(pedidoAtual.id_pedido);
        } else {
            throw new Error("O servidor retornou um pagamento inválido.");
        }
    } catch (erro) {
        estadoPagamento.textContent = erro.name === "TimeoutError" || erro instanceof TypeError
            ? "Não foi possível confirmar a resposta. Tente novamente."
            : erro.message;
    } finally {
        pagamentoEmAndamento = false;
        if (!pagamentoConcluido) {
            botoesMetodo.forEach((botao) => { botao.disabled = false; });
        }
    }
}

botoesMetodo.forEach((botao) => {
    botao.addEventListener("click", () => {
        selecionarMetodo(botao.dataset.metodo);
    });
});

async function carregarPedido() {
    const idTexto = new URLSearchParams(window.location.search).get("id");

    if (
        !idTexto ||
        !/^[1-9][0-9]{0,9}$/.test(idTexto) ||
        Number(idTexto) > 2147483647
    ) {
        mensagemCarregamento.textContent =
            "Número de pedido inválido. Abra o pagamento a partir do pedido criado.";
        return;
    }

    const controle = new AbortController();
    const tempoLimite = setTimeout(() => controle.abort(), 15000);

    try {
        const resposta = await fetch(
            `../../backend/public/pedido.php?id=${encodeURIComponent(idTexto)}`,
            {
                cache: "no-store",
                signal: controle.signal,
            }
        );

        if (!resposta.ok) {
            throw new Error(
                resposta.status === 404
                    ? "Pedido não encontrado."
                    : "Não foi possível consultar o pedido."
            );
        }

        const dados = await resposta.json();
        const pedido = dados.pedido;

        if (
            !Number.isInteger(pedido?.id_pedido) ||
            pedido.id_pedido !== Number(idTexto) ||
            typeof pedido.valor_total !== "string" ||
            !/^\d+\.\d{2}$/.test(pedido.valor_total)
        ) {
            throw new Error("O servidor retornou dados de pedido inválidos.");
        }

        pedidoAtual = pedido;

        // Recupera também pedidos existentes abertos diretamente pela URL.
        // Não substitui uma referência diferente já registrada nesta aba.
        try {
            const chave = "laricafePedidoEmPagamento";
            const existente = sessionStorage.getItem(chave);

            if (!pedido.pago && (existente === null || existente === String(pedido.id_pedido))) {
                sessionStorage.setItem(chave, String(pedido.id_pedido));
            }
        } catch (erro) {
            console.error("Não foi possível guardar a referência do pedido:", erro);
        }

        numeroPedido.textContent = `Pedido nº ${pedido.id_pedido}`;

        totalPedido.textContent =
            "Total: " +
            Number(pedido.valor_total).toLocaleString("pt-BR", {
                style: "currency",
                currency: "BRL",
            });

        mensagemCarregamento.hidden = true;
        painelPagamento.hidden = false;
        if (pedido.pago === true) {
            mostrarPagamentoAprovado(pedido.id_pedido);
        }
    } catch (erro) {
        console.error("Falha ao carregar pagamento:", erro);

        mensagemCarregamento.textContent =
            erro.name === "AbortError"
                ? "A consulta demorou demais. Atualize a página para tentar novamente."
                : erro instanceof TypeError
                    ? "Não foi possível conectar ao servidor. Tente atualizar a página."
                    : erro.message;
    } finally {
        clearTimeout(tempoLimite);
    }
}

carregarPedido();
