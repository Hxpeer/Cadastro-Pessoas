import { somenteDigitos } from './cpf.js';

/** Siglas dos estados; também montam o <select> de UF. */
export const SIGLAS_UF = [
  'AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA',
  'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO',
];

const PADRAO_ENDERECO = /^[\p{L}\p{N}][\p{L}\p{M}\p{N} .,'’ºª°/-]*$/u;
const PADRAO_CIDADE = /^\p{L}[\p{L}\p{M} '’.-]*$/u;
const PADRAO_NUMERO = /^[A-Za-z0-9./\- ]+$/;

function normalizar(valor) {
  return String(valor ?? '').trim().replace(/\s+/g, ' ');
}

/** `artigo` concorda com o substantivo: "O logradouro é obrigatório", "A cidade é obrigatória". */
function validarTexto(valor, { artigo, nome, minimo, maximo, padrao, obrigatorio }) {
  if (valor === '') {
    return obrigatorio ? `${artigo} ${nome} é ${artigo === 'A' ? 'obrigatória' : 'obrigatório'}.` : null;
  }

  if (valor.length < minimo) {
    return `${artigo} ${nome} deve ter no mínimo ${minimo} caracteres.`;
  }

  if (valor.length > maximo) {
    return `${artigo} ${nome} deve ter no máximo ${maximo} caracteres.`;
  }

  return padrao.test(valor) ? null : `${artigo} ${nome} contém caracteres inválidos.`;
}

function validarCep(valor) {
  const digitos = somenteDigitos(valor);

  if (digitos === '') {
    return 'O CEP é obrigatório.';
  }

  return digitos.length === 8 ? null : 'O CEP deve conter 8 dígitos.';
}

function validarUf(valor) {
  if (valor === '') {
    return 'A UF é obrigatória.';
  }

  return SIGLAS_UF.includes(valor) ? null : 'A UF informada é inválida.';
}

/** Valida o formulário de endereço. Devolve { campo: mensagem }, o mesmo formato da API. */
export function validarEndereco(dados) {
  const validacoes = {
    pessoa_id: /^[1-9][0-9]*$/.test(String(dados.pessoa_id ?? '').trim()) ? null : 'Selecione a pessoa deste endereço.',
    cep: validarCep(dados.cep),
    logradouro: validarTexto(normalizar(dados.logradouro), { artigo: 'O', nome: 'logradouro', minimo: 3, maximo: 120, padrao: PADRAO_ENDERECO, obrigatorio: true }),
    numero: validarTexto(normalizar(dados.numero), { artigo: 'O', nome: 'número', minimo: 1, maximo: 10, padrao: PADRAO_NUMERO, obrigatorio: true }),
    complemento: validarTexto(normalizar(dados.complemento), { artigo: 'O', nome: 'complemento', minimo: 1, maximo: 60, padrao: PADRAO_ENDERECO, obrigatorio: false }),
    bairro: validarTexto(normalizar(dados.bairro), { artigo: 'O', nome: 'bairro', minimo: 2, maximo: 80, padrao: PADRAO_ENDERECO, obrigatorio: true }),
    cidade: validarTexto(normalizar(dados.cidade), { artigo: 'A', nome: 'cidade', minimo: 2, maximo: 80, padrao: PADRAO_CIDADE, obrigatorio: true }),
    uf: validarUf(String(dados.uf ?? '').trim().toUpperCase()),
  };

  return Object.fromEntries(Object.entries(validacoes).filter(([, mensagem]) => mensagem !== null));
}
