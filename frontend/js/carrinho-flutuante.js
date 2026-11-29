const linkCarrinhoFlutuante = document.querySelector(".carrinho-flutuante");
const contadorCarrinho = linkCarrinhoFlutuante.querySelector(".carrinho-contador");

function atualizarCarrinhoFlutuante() {
  let quantidade = 0;

  try {
    const itens = JSON.parse(localStorage.getItem("laricafeCarrinho") || "[]");
    if (Array.isArray(itens)) {
      for (const item of itens) {
        if (Number.isInteger(item?.quantidade) && item.quantidade > 0) {
          quantidade += item.quantidade;
        }
      }
    }
  } catch {
    // O atalho continua disponível para abrir o carrinho.
  }

  contadorCarrinho.textContent = quantidade;
  contadorCarrinho.hidden = quantidade === 0;
  const unidade = quantidade === 1 ? "item" : "itens";
  linkCarrinhoFlutuante.setAttribute("aria-label", "Meu pedido, " + quantidade + " " + unidade);
}

window.addEventListener("pageshow", atualizarCarrinhoFlutuante);
window.addEventListener("storage", (evento) => {
  if (evento.key === "laricafeCarrinho" || evento.key === null) atualizarCarrinhoFlutuante();
});
window.addEventListener("laricafe:carrinho", atualizarCarrinhoFlutuante);
atualizarCarrinhoFlutuante();
