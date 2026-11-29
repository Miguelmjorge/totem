const painelPagamento = document.getElementById("painelPagamento");
const mensagemCarregamento = document.getElementById("mensagemCarregamento");
const numeroPedido = document.getElementById("numeroPedido");
const totalPedido = document.getElementById("totalPedido");
const instrucaoPagamento = document.getElementById("instrucaoPagamento");
const estadoPagamento = document.getElementById("estadoPagamento");
const botoesMetodo = document.querySelectorAll("[data-metodo]");
const botaoCancelar = document.getElementById("cancelarPedido");
const confirmacaoCancelamento = document.getElementById("confirmacaoCancelamento");
const novoPedido = document.getElementById("novoPedido");

let pedidoAtual = null;
let metodoSelecionado = null;

const instrucoes = {
    credito: "Aproxime ou insira o cartão de crédito na maquininha.",
    debito: "Aproxime ou insira o cartão de débito na maquininha.",
    pix: "Escaneie o QR Code exibido na maquininha.",
};

let operacaoEmAndamento = false;
let pedidoEncerrado = false;

const relogioPagamento = document.getElementById("relogioPagamento");
const tempoPagamento = document.getElementById("tempoPagamento");
let intervaloRelogio;
let prazoEsgotado = false;

function iniciarRelogio(segundosRestantes) {
    clearInterval(intervaloRelogio);
    const fim = Date.now() + segundosRestantes * 1000;
    relogioPagamento.hidden = false;

    function atualizarRelogio() {
        const restante = Math.max(0, Math.ceil((fim - Date.now()) / 1000));
        const minutos = String(Math.floor(restante / 60)).padStart(2, "0");
        const segundos = String(restante % 60).padStart(2, "0");

        prazoEsgotado = restante === 0;
        tempoPagamento.textContent = minutos + ":" + segundos;
        relogioPagamento.classList.toggle("relogio-urgente", restante <= 60);

        if (prazoEsgotado) {
            atualizarControles();

            if (!operacaoEmAndamento) {
                clearInterval(intervaloRelogio);
                carregarPedido();
            }
        }

    } // fim de atualizarRelogio

    intervaloRelogio = setInterval(atualizarRelogio, 250);
    atualizarRelogio();
} // fim de iniciarRelogio

function atualizarControles() {
    const bloquear = operacaoEmAndamento || pedidoEncerrado || prazoEsgotado;
    botoesMetodo.forEach((botao) => { botao.disabled = bloquear; });
    botaoCancelar.disabled = bloquear;
}

function mostrarPedidoEncerrado(id, mensagem) {
    clearInterval(intervaloRelogio);
    relogioPagamento.hidden = true;
    pedidoEncerrado = true;
    atualizarControles();
    document.getElementById("opcoesPagamento").hidden = true;
    document.getElementById("avisoRetorno").hidden = true;
    botaoCancelar.hidden = true;
    instrucaoPagamento.textContent = "";
    estadoPagamento.textContent = mensagem;
    novoPedido.hidden = false;

    try {
        if (sessionStorage.getItem("laricafePedidoEmPagamento") === String(id)) {
            const carrinhoEmPagamento = sessionStorage.getItem("laricafeCarrinhoEmPagamento");
            sessionStorage.removeItem("laricafePedidoEmPagamento");
            sessionStorage.removeItem("laricafeCarrinhoEmPagamento");

            const referencia = JSON.parse(carrinhoEmPagamento || "null");

            if (referencia?.idPedido === id) {
                // O carrinho pode ter sido alterado em outra aba após o envio.
                if (localStorage.getItem("laricafeCarrinho") === referencia.carrinhoSalvo) {
                    localStorage.removeItem("laricafeCarrinho");
                }
            }
        }
    } catch (erro) {
        console.error("Não foi possível limpar a referência do pedido:", erro);
    }
}

function mostrarPedidoCancelado(id, motivo) {
    const mensagem = motivo === "expirado"
        ? "O prazo de pagamento expirou. Pedido cancelado."
        : "Pedido cancelado.";
    mostrarPedidoEncerrado(id, mensagem);
}

async function cancelarPedido() {
    if (!pedidoAtual || operacaoEmAndamento || pedidoEncerrado) {
        return;
    }

    const id = pedidoAtual.id_pedido;
    operacaoEmAndamento = true;
    atualizarControles();
    instrucaoPagamento.textContent = "";
    estadoPagamento.textContent = "Cancelando pedido...";

    try {
        const resposta = await fetch("../../backend/public/cancelamento.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ id_pedido: id }),
            signal: AbortSignal.timeout(15000),
        });
        const dados = await resposta.json();

        if (resposta.status === 409) {
            estadoPagamento.textContent = dados.erro || "O pedido mudou de situação.";
            await carregarPedido();
            return;
        }

        if (!resposta.ok || dados.id_pedido !== id || dados.cancelado !== true) {
            throw new Error(dados.erro || "Não foi possível confirmar o cancelamento.");
        }

        mostrarPedidoCancelado(id, dados.motivo_cancelamento);
        novoPedido.focus();
    } catch (erro) {
        estadoPagamento.textContent = erro.name === "TimeoutError" || erro instanceof TypeError
            ? "Não foi possível confirmar o cancelamento. Tente novamente."
            : erro.message;
    } finally {
        operacaoEmAndamento = false;
        atualizarControles();
    }
}

botaoCancelar.addEventListener("click", () => {
    if (!pedidoAtual || operacaoEmAndamento || pedidoEncerrado) {
        return;
    }
    confirmacaoCancelamento.returnValue = "manter";
    confirmacaoCancelamento.showModal();
});

confirmacaoCancelamento.addEventListener("close", () => {
    if (confirmacaoCancelamento.returnValue === "cancelar") {
        cancelarPedido();
    }
});

async function selecionarMetodo(metodo) {
    if (!pedidoAtual || operacaoEmAndamento || pedidoEncerrado || !Object.hasOwn(instrucoes, metodo)) {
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
    operacaoEmAndamento = true;
    atualizarControles();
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

        if (resposta.status === 409) {
            estadoPagamento.textContent = dados.erro || "O pedido mudou de situação.";
            await carregarPedido();
            return;
        }

        if (!resposta.ok) {
            throw new Error(dados.erro || "Não foi possível confirmar o pagamento.");
        }

        if (dados.id_pedido !== pedidoAtual.id_pedido) {
            throw new Error("O servidor retornou um pagamento inválido.");
        }

        if (dados.resultado === "recusado") {
            estadoPagamento.textContent = "Pagamento recusado. Tente outro método.";
        } else if (dados.resultado === "aprovado" && Number.isInteger(dados.id_pagamento)) {
            mostrarPedidoEncerrado(pedidoAtual.id_pedido, "Pagamento simulado aprovado.");
        } else {
            throw new Error("O servidor retornou um pagamento inválido.");
        }
    } catch (erro) {
        estadoPagamento.textContent = erro.name === "TimeoutError" || erro instanceof TypeError
            ? "Não foi possível confirmar a resposta. Tente novamente."
            : erro.message;
    } finally {
        operacaoEmAndamento = false;
        atualizarControles();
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

            if (!pedido.pago && !pedido.cancelado && (existente === null || existente === String(pedido.id_pedido))) {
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
            mostrarPedidoEncerrado(pedido.id_pedido, "Pagamento simulado aprovado.");
        } else if (pedido.cancelado === true) {
            mostrarPedidoCancelado(pedido.id_pedido, pedido.motivo_cancelamento);
        } else if (pedido.segundos_restantes === 0) {
            mostrarPedidoEncerrado(pedido.id_pedido, "O prazo de pagamento expirou.");
        } else {
            document.getElementById("avisoRetorno").hidden = false;
            iniciarRelogio(pedido.segundos_restantes);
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
