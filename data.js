/** A API usa AAAA-MM-DD (igual ao <input type="date">); a tela mostra DD/MM/AAAA. */
export function formatarData(iso) {
  const partes = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(iso ?? ''));

  return partes === null ? String(iso ?? '') : `${partes[3]}/${partes[2]}/${partes[1]}`;
}

/** Data de hoje (do computador do usuário) como AAAA-MM-DD. */
export function hojeIso(agora = new Date()) {
  const mes = String(agora.getMonth() + 1).padStart(2, '0');
  const dia = String(agora.getDate()).padStart(2, '0');

  return `${agora.getFullYear()}-${mes}-${dia}`;
}
