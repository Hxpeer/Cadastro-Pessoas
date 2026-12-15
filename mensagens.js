/**
 * Feedback ao usuário. A página tem duas áreas de mensagem (pessoas e endereços);
 * cada uma tem o seu temporizador, para que o sucesso de um formulário não apague o do outro.
 */

const temporizadores = new Map();

export function exibirMensagem(texto, tipo = 'info', seletor = '#mensagem') {
  const area = document.querySelector(seletor);

  window.clearTimeout(temporizadores.get(seletor));
  area.textContent = texto;
  area.className = `mensagem mensagem--${tipo}`;
  area.hidden = false;

  if (tipo === 'sucesso') {
    temporizadores.set(seletor, window.setTimeout(() => {
      area.hidden = true;
    }, 5000));
  }
}
