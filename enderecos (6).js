import { formatarCep } from '../cep.js';
import { formatarCpf } from '../cpf.js';
import { SIGLAS_UF } from '../validadorEndereco.js';
import { aplicarMascara } from './formulario.js';

/**
 * Segundo formulário: endereços. Mesmo desenho do formulário de pessoas (campos,
 * erros por campo, modo edição), com nomes terminados em "Endereco" para não colidir
 * com os de ui/formulario.js na fachada ui.js.
 */

const COLUNAS = 6;
const CAMPOS = ['pessoa_id', 'cep', 'logradouro', 'numero', 'complemento', 'bairro', 'cidade', 'uf'];

const elemento = (seletor) => document.querySelector(seletor);
const camposEndereco = () => Object.fromEntries(CAMPOS.map((campo) => [campo, elemento(`#endereco-${campo}`)]));

export function obterDadosEndereco() {
  const entradas = camposEndereco();

  return Object.fromEntries(CAMPOS.map((campo) => [campo, entradas[campo].value]));
}

export function obterIdEnderecoEmEdicao() {
  const valor = elemento('#endereco-id').value;

  return valor === '' ? null : Number(valor);
}

export function limparFormularioEndereco() {
  elemento('#form-endereco').reset();
  elemento('#endereco-id').value = '';
  limparErrosEndereco();
  elemento('#titulo-formulario-endereco').textContent = 'Novo endereço';
  elemento('#botao-salvar-endereco').textContent = 'Cadastrar endereço';
  elemento('#botao-cancelar-endereco').hidden = true;
}

export function iniciarEdicaoEndereco(endereco) {
  const entradas = camposEndereco();

  elemento('#endereco-id').value = String(endereco.id);
  CAMPOS.forEach((campo) => {
    entradas[campo].value = String(endereco[campo]);
  });
  entradas.cep.value = formatarCep(endereco.cep);
  limparErrosEndereco();

  elemento('#titulo-formulario-endereco').textContent = `Editar endereço #${endereco.id}`;
  elemento('#botao-salvar-endereco').textContent = 'Salvar alterações';
  elemento('#botao-cancelar-endereco').hidden = false;
  elemento('#form-endereco').scrollIntoView({ behavior: 'smooth', block: 'start' });
  entradas.logradouro.focus({ preventScroll: true });
}

export function mostrarErrosEndereco(erros) {
  const entradas = camposEndereco();
  limparErrosEndereco();
  let primeiroCampo = null;

  Object.entries(erros).forEach(([campo, mensagem]) => {
    const textoErro = document.querySelector(`[data-erro-endereco-de="${campo}"]`);

    if (textoErro) {
      textoErro.textContent = mensagem;
      textoErro.hidden = false;
    }

    if (entradas[campo]) {
      entradas[campo].classList.add('campo-invalido');
      entradas[campo].setAttribute('aria-invalid', 'true');
      primeiroCampo ??= entradas[campo];
    }
  });

  primeiroCampo?.focus();
}

export function limparErrosEndereco() {
  Object.values(camposEndereco()).forEach((entrada) => {
    entrada.classList.remove('campo-invalido');
    entrada.removeAttribute('aria-invalid');
  });

  document.querySelectorAll('[data-erro-endereco-de]').forEach((textoErro) => {
    textoErro.textContent = '';
    textoErro.hidden = true;
  });
}

export function aoSubmeterEndereco(handler) {
  elemento('#form-endereco').addEventListener('submit', handler);
}

export function aoCancelarEdicaoEndereco(handler) {
  elemento('#botao-cancelar-endereco').addEventListener('click', handler);
}

export function definirEnvioEnderecoEmAndamento(emAndamento) {
  const botao = elemento('#botao-salvar-endereco');

  botao.disabled = emAndamento;
  botao.setAttribute('aria-busy', String(emAndamento));
}

export function configurarEventosDeEndereco() {
  const entradas = camposEndereco();

  SIGLAS_UF.forEach((sigla) => {
    const opcao = document.createElement('option');
    opcao.value = sigla;
    opcao.textContent = sigla;
    entradas.uf.append(opcao);
  });

  entradas.cep.addEventListener('input', () => aplicarMascara(entradas.cep, formatarCep));

  Object.entries(entradas).forEach(([campo, entrada]) => {
    entrada.addEventListener(entrada.tagName === 'SELECT' ? 'change' : 'input', () => {
      const textoErro = document.querySelector(`[data-erro-endereco-de="${campo}"]`);

      entrada.classList.remove('campo-invalido');
      entrada.removeAttribute('aria-invalid');

      if (textoErro) {
        textoErro.textContent = '';
        textoErro.hidden = true;
      }
    });
  });
}

/** Monta o <select> de pessoas (com o CPF ao lado do nome, para distinguir homônimos). */
export function preencherPessoas(pessoas) {
  const select = elemento('#endereco-pessoa_id');
  const escolhida = select.value;

  select.replaceChildren();

  const vazia = document.createElement('option');
  vazia.value = '';
  vazia.textContent = pessoas.length === 0 ? 'Cadastre uma pessoa primeiro' : 'Selecione a pessoa...';
  select.append(vazia);

  pessoas.forEach((pessoa) => {
    const opcao = document.createElement('option');
    opcao.value = String(pessoa.id);
    opcao.textContent = `${pessoa.nome} — CPF ${formatarCpf(pessoa.cpf)}`;
    select.append(opcao);
  });

  select.value = pessoas.some((pessoa) => String(pessoa.id) === escolhida) ? escolhida : '';
}

export function exibirCarregandoEnderecos() {
  const corpo = elemento('#corpo-tabela-enderecos');
  const linha = document.createElement('tr');
  const celula = document.createElement('td');

  celula.colSpan = COLUNAS;
  celula.className = 'tabela-carregando';
  celula.textContent = 'Carregando endereços...';
  linha.append(celula);
  corpo.replaceChildren(linha);

  elemento('#estado-vazio-enderecos').hidden = true;
  elemento('#contador-enderecos').textContent = '';
}

/** @param {Map<number, string>} nomesPorId nome de cada pessoa, para a primeira coluna */
export function renderizarEnderecos(enderecos, nomesPorId, acoes) {
  const corpo = elemento('#corpo-tabela-enderecos');

  corpo.replaceChildren(...enderecos.map((endereco) => criarLinha(endereco, nomesPorId, acoes)));

  elemento('#estado-vazio-enderecos').hidden = enderecos.length > 0;
  elemento('#contador-enderecos').textContent = enderecos.length === 1
    ? '1 endereço cadastrado.'
    : `${enderecos.length} endereços cadastrados.`;
}

function descrever(endereco) {
  const base = `${endereco.logradouro}, ${endereco.numero}`;

  return endereco.complemento === '' ? base : `${base} — ${endereco.complemento}`;
}

function celula(texto) {
  const td = document.createElement('td');
  td.textContent = texto;

  return td;
}

function criarLinha(endereco, nomesPorId, { aoEditar, aoRemover }) {
  const linha = document.createElement('tr');
  const grupo = document.createElement('div');
  grupo.className = 'grupo-acoes';

  const botao = (texto, classe, rotulo, acao) => {
    const b = document.createElement('button');
    b.type = 'button';
    b.className = classe;
    b.textContent = texto;
    b.setAttribute('aria-label', `${rotulo} endereço ${descrever(endereco)}`);
    b.addEventListener('click', acao);

    return b;
  };

  grupo.append(
    botao('Editar', 'botao-acao', 'Editar', () => aoEditar(endereco.id)),
    botao('Excluir', 'botao-acao botao-acao--perigo', 'Excluir', () => aoRemover(endereco)),
  );

  const acoesTd = document.createElement('td');
  acoesTd.append(grupo);

  linha.append(
    celula(nomesPorId.get(endereco.pessoa_id) ?? '(pessoa removida)'),
    celula(formatarCep(endereco.cep)),
    celula(descrever(endereco)),
    celula(endereco.bairro),
    celula(`${endereco.cidade}/${endereco.uf}`),
    acoesTd,
  );

  return linha;
}
