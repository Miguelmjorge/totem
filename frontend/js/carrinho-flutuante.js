const linkCarrinhoFlutuante = document.querySelector(".carrinho-flutuante");
const contadorCarrinho = linkCarrinhoFlutuante.querySelector(".carrinho-contador");

function atualizarCarrinhoFlutuante() {
  let quantidade = 0;
  let aguardandoPagamento = false;

  try {
    aguardandoPagamento = sessionStorage.getItem("laricafePedidoEmPagamento") !== null;
    const itens = JSON.parse(localStorage.getItem("laricafeCarrinho") || "[]");
    if (Array.isArray(itens)) {
      for (const item of itens) {
        if (Number.isInteger(item?.quantidade) && item.quantidade > 0) {
          quantidade += item.quantidade;
        }
      }
    }
  } catch {
    // Um carrinho ilegível não impede o acesso a um pedido em pagamento.
  }

  linkCarrinhoFlutuante.hidden = quantidade === 0 && !aguardandoPagamento;
  contadorCarrinho.textContent = quantidade;
  contadorCarrinho.hidden = quantidade === 0;
  const unidade = quantidade === 1 ? "item" : "itens";
  const rotulo = quantidade > 0
    ? "Meu pedido, " + quantidade + " " + unidade
    : "Meu pedido, aguardando pagamento";
  linkCarrinhoFlutuante.setAttribute("aria-label", rotulo);
}

window.addEventListener("pageshow", atualizarCarrinhoFlutuante);
window.addEventListener("storage", (evento) => {
  if (evento.key === "laricafeCarrinho" || evento.key === null) atualizarCarrinhoFlutuante();
});
window.addEventListener("laricafe:carrinho", atualizarCarrinhoFlutuante);
atualizarCarrinhoFlutuante();
