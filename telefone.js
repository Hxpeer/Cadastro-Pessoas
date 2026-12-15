import { somenteDigitos } from './cpf.js';

/**
 * Máscara de telefone brasileiro enquanto o usuário digita:
 *   "62" → "(62"   "629999" → "(62) 9999"
 *   "6299991234" → "(62) 9999-1234" (fixo)   "62999991234" → "(62) 99999-1234" (celular)
 */
export function formatarTelefone(valor) {
  const digitos = somenteDigitos(valor).slice(0, 11);

  if (digitos === '') {
    return '';
  }

  if (digitos.length <= 2) {
    return `(${digitos}`;
  }

  const ddd = digitos.slice(0, 2);
  const numero = digitos.slice(2);
  const corte = digitos.length === 11 ? 5 : 4;

  return numero.length <= corte ? `(${ddd}) ${numero}` : `(${ddd}) ${numero.slice(0, corte)}-${numero.slice(corte)}`;
}
