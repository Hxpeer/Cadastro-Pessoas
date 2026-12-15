import { cpfValido, somenteDigitos } from './cpf.js';
import { hojeIso } from './data.js';

const NOME_MINIMO = 3;
const NOME_MAXIMO = 120;
const RG_MINIMO = 4;
const RG_MAXIMO = 20;
const EMAIL_MAXIMO = 120;
const ANO_MINIMO = 1900;
// Letras, acento solto (\p{M}), espaço, apóstrofo reto ou tipográfico, ponto e hífen.
const PADRAO_NOME = /^\p{L}[\p{L}\p{M} '’.-]*$/u;
// Aproximação do que o navegador aceita; a fonte da verdade é a API (PHP).
const PADRAO_EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const PADRAO_RG = /^[A-Za-z0-9./\- ]+$/;

function normalizar(valor) {
  return String(valor ?? '').trim().replace(/\s+/g, ' ');
}

function validarNome(valor, rotulo) {
  if (valor === '') {
    return `O ${rotulo} é obrigatório.`;
  }

  if (valor.length < NOME_MINIMO) {
    return `O ${rotulo} deve ter no mínimo ${NOME_MINIMO} caracteres.`;
  }

  if (valor.length > NOME_MAXIMO) {
    return `O ${rotulo} deve ter no máximo ${NOME_MAXIMO} caracteres.`;
  }

  if (!PADRAO_NOME.test(valor)) {
    return `O ${rotulo} contém caracteres inválidos.`;
  }

  return null;
}

function validarCpf(valor) {
  const digitos = somenteDigitos(valor);

  if (digitos === '') {
    return 'O CPF é obrigatório.';
  }

  if (digitos.length !== 11) {
    return 'O CPF deve conter 11 dígitos.';
  }

  if (!cpfValido(digitos)) {
    return 'O CPF informado é inválido.';
  }

  return null;
}

function validarRg(valor) {
  if (valor === '') {
    return 'O RG é obrigatório.';
  }

  if (valor.length < RG_MINIMO || valor.length > RG_MAXIMO) {
    return `O RG deve ter entre ${RG_MINIMO} e ${RG_MAXIMO} caracteres.`;
  }

  if (!PADRAO_RG.test(valor)) {
    return 'O RG contém caracteres inválidos.';
  }

  return null;
}

function validarDataNascimento(valor, hoje) {
  if (valor === '') {
    return 'A data de nascimento é obrigatória.';
  }

  const partes = /^(\d{4})-(\d{2})-(\d{2})$/.exec(valor);

  if (partes === null) {
    return 'A data de nascimento deve estar no formato AAAA-MM-DD.';
  }

  const [, ano, mes, dia] = partes.map(Number);
  const data = new Date(Date.UTC(ano, mes - 1, dia));

  // 31/02 vira 03/03 no Date: se algo mudou, a data digitada não existe.
  if (data.getUTCFullYear() !== ano || data.getUTCMonth() !== mes - 1 || data.getUTCDate() !== dia) {
    return 'A data de nascimento não é uma data válida.';
  }

  // Datas ISO (AAAA-MM-DD) comparam certo como texto.
  if (valor > hoje) {
    return 'A data de nascimento não pode ser no futuro.';
  }

  return ano < ANO_MINIMO ? `A data de nascimento deve ser a partir de ${ANO_MINIMO}.` : null;
}

function validarEmail(valor) {
  if (valor === '') {
    return 'O e-mail é obrigatório.';
  }

  if (valor.length > EMAIL_MAXIMO) {
    return `O e-mail deve ter no máximo ${EMAIL_MAXIMO} caracteres.`;
  }

  return PADRAO_EMAIL.test(valor) ? null : 'O e-mail informado é inválido.';
}

/** Opcional. Se vier: DDD + 8 dígitos (fixo) ou DDD + 9 dígitos começando em 9 (celular). */
function validarTelefone(valor) {
  const digitos = somenteDigitos(valor);

  if (digitos === '') {
    return null;
  }

  if (digitos.length !== 10 && digitos.length !== 11) {
    return 'O telefone deve ter 10 ou 11 dígitos, com DDD.';
  }

  const celularSemNove = digitos.length === 11 && digitos[2] !== '9';

  return Number(digitos.slice(0, 2)) < 11 || celularSemNove ? 'O telefone informado é inválido.' : null;
}

/**
 * Valida o formulário no navegador.
 * Devolve um objeto { campo: mensagem } — o mesmo formato usado pela API.
 */
export function validarPessoa(dados, hoje = hojeIso()) {
  const erros = {};
  const validacoes = {
    nome: validarNome(normalizar(dados.nome), 'nome'),
    cpf: validarCpf(dados.cpf),
    rg: validarRg(normalizar(dados.rg)),
    nome_genitora: validarNome(normalizar(dados.nome_genitora), 'nome da genitora'),
    data_nascimento: validarDataNascimento(String(dados.data_nascimento ?? '').trim(), hoje),
    email: validarEmail(String(dados.email ?? '').trim().toLowerCase()),
    telefone: validarTelefone(dados.telefone),
  };

  Object.entries(validacoes).forEach(([campo, mensagem]) => {
    if (mensagem !== null) {
      erros[campo] = mensagem;
    }
  });

  return erros;
}
