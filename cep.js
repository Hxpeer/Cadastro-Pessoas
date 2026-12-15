import { somenteDigitos } from './cpf.js';

/** "74000000" → "74000-000" (aceita digitação parcial). */
export function formatarCep(valor) {
  const digitos = somenteDigitos(valor).slice(0, 8);

  return digitos.length > 5 ? `${digitos.slice(0, 5)}-${digitos.slice(5)}` : digitos;
}
