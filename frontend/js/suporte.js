const respostaSuporte = document.querySelector("#resposta-suporte");

for (const botao of document.querySelectorAll("#suporte button[data-resposta]")) {
  botao.addEventListener("click", () => {
    respostaSuporte.textContent = botao.dataset.resposta;
  });
}
const formularioChat = document.querySelector("#formulario-chat");
const perguntaChat = document.querySelector("#pergunta-chat");
const respostaChat = document.querySelector("#resposta-chat");
const sugestaoChat = document.querySelector("#sugestao-chat");
const itensChat = document.querySelector("#itens-chat");
const confirmarChat = document.querySelector("#confirmar-chat");
const enviarChat = document.querySelector("#enviar-chat");
let selecaoChat = [];
const reaisChat = new Intl.NumberFormat("pt-BR", { style: "currency", currency: "BRL" });

formularioChat.addEventListener("submit", async (evento) => {
  evento.preventDefault();
  const mensagem = perguntaChat.value.trim();
  if (!mensagem || enviarChat.disabled) return;

  enviarChat.disabled = true;
  sugestaoChat.hidden = true;
  selecaoChat = [];
  respostaChat.textContent = "Consultando o cardápio…";

  try {
    const resposta = await fetch("../../backend/public/chat.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ mensagem }),
      signal: AbortSignal.timeout(23000),
    });
    const dados = await resposta.json();
    if (!resposta.ok) throw new Error(dados.erro || "O suporte está indisponível.");
    respostaChat.textContent = dados.resposta;
    selecaoChat = dados.itens;
    itensChat.replaceChildren();
    for (const item of selecaoChat) {
      const linha = document.createElement("li");
      linha.textContent = item.quantidade + " × " + item.nome + " · " +
        reaisChat.format(Number(item.preco)) + " por unidade";
      itensChat.append(linha);
    }
    sugestaoChat.hidden = selecaoChat.length === 0;
  } catch (erro) {
    respostaChat.textContent = erro.name === "TimeoutError" || erro instanceof TypeError
      ? "O suporte não respondeu. Tente novamente ou use as perguntas rápidas."
      : erro.message;
  } finally {
    enviarChat.disabled = false;
  }
});

confirmarChat.addEventListener("click", () => {
  if (!selecaoChat.length) return;
  try {
    adicionarProdutosAoCarrinho(selecaoChat);
    selecaoChat = [];
    sugestaoChat.hidden = true;
    respostaChat.textContent = "Seleção adicionada. Confira os itens em Meu pedido.";
  } catch (erro) {
    respostaChat.textContent = erro.message;
  }
});

const painelChat = document.querySelector("#suporte");
const abrirChat = document.querySelector("#abrir-chat");
const alternarTeclado = document.querySelector("#alternar-teclado");
const tecladoChat = document.querySelector("#teclado-chat");

abrirChat.addEventListener("click", () => painelChat.showModal());

alternarTeclado.addEventListener("click", () => {
  tecladoChat.hidden = !tecladoChat.hidden;
  alternarTeclado.setAttribute("aria-expanded", String(!tecladoChat.hidden));
  perguntaChat.inputMode = tecladoChat.hidden ? "text" : "none";
});

const linhasTeclado = [
  [..."1234567890"],
  [..."qwertyuiop"],
  [..."asdfghjkl"],
  [..."zxcvbnmç"],
  [..."áàâãéêíóôõú", "?", ","],
  ["Espaço", "Apagar"],
];

for (const linha of linhasTeclado) {
  const fileira = document.createElement("div");
  fileira.className = "fileira-teclado";
  for (const tecla of linha) {
    const botao = document.createElement("button");
    botao.type = "button";
    botao.textContent = tecla;
    botao.addEventListener("click", () => {
      let inicio = perguntaChat.selectionStart;
      const fim = perguntaChat.selectionEnd;
      const apagar = tecla === "Apagar";
      const texto = apagar ? "" : tecla === "Espaço" ? " " : tecla;
      if (apagar && inicio === fim) inicio = Math.max(0, inicio - 1);
      if (perguntaChat.value.length - (fim - inicio) + texto.length <= perguntaChat.maxLength) {
        perguntaChat.setRangeText(texto, inicio, fim, "end");
      }
    });
    fileira.append(botao);
  }
  tecladoChat.append(fileira);
}

const falarChat = document.querySelector("#falar-chat");
const rotuloFala = document.querySelector("#rotulo-fala");
const estadoVoz = document.querySelector("#estado-voz");
const ReconhecimentoDeFala = window.SpeechRecognition || window.webkitSpeechRecognition;

if (ReconhecimentoDeFala && window.isSecureContext) {
  const reconhecimento = new ReconhecimentoDeFala();
  reconhecimento.lang = "pt-BR";
  reconhecimento.interimResults = false;
  let ouvindo = false;

  function atualizarBotaoVoz(ativo) {
    ouvindo = ativo;
    rotuloFala.textContent = ativo ? "Parar" : "Falar";
    falarChat.setAttribute("aria-pressed", String(ativo));
  }

  falarChat.addEventListener("click", () => {
    if (ouvindo) {
      reconhecimento.stop();
      return;
    }
    try {
      reconhecimento.start();
      atualizarBotaoVoz(true);
      estadoVoz.textContent = "Ouvindo…";
    } catch {
      estadoVoz.textContent = "Não consegui iniciar a fala. Tente novamente ou use o teclado.";
    }
  });

  reconhecimento.addEventListener("result", (evento) => {
    if (!painelChat.open) return;
    perguntaChat.value = evento.results[0][0].transcript.trim().slice(0, perguntaChat.maxLength);
    estadoVoz.textContent = "Confira o texto e toque em Enviar.";
  });
  reconhecimento.addEventListener("error", (evento) => {
    if (!painelChat.open || evento.error === "aborted") return;
    estadoVoz.textContent = evento.error === "not-allowed" || evento.error === "service-not-allowed"
      ? "O navegador bloqueou a fala. Confira a permissão do microfone ou use o teclado."
      : "Não consegui reconhecer a fala. Tente novamente ou use o teclado.";
  });
  reconhecimento.addEventListener("end", () => {
    atualizarBotaoVoz(false);
    if (estadoVoz.textContent === "Ouvindo…") estadoVoz.textContent = "";
  });
  painelChat.addEventListener("close", () => {
    if (ouvindo) reconhecimento.abort();
    estadoVoz.textContent = "";
  });
} else {
  falarChat.addEventListener("click", () => {
    estadoVoz.textContent = window.isSecureContext
      ? "Este navegador não oferece reconhecimento de fala. Use o teclado na tela."
      : "Abra o Totem por HTTPS ou neste computador para usar a fala.";
  });
}
