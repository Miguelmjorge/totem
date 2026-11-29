const respostaSuporte = document.querySelector("#resposta-suporte");

for (const botao of document.querySelectorAll("#suporte button[data-resposta]")) {
  botao.addEventListener("click", () => {
    respostaSuporte.textContent = botao.dataset.resposta;
  });
}