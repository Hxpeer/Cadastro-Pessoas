import { ApiError, enderecosApi } from './api.js';
import { validarEndereco } from './validadorEndereco.js';
import * as ui from './ui.js';

/**
 * Orquestração do segundo formulário (endereços): carrega a lista, valida, envia e
 * atualiza a tabela. O app.js chama `definirPessoas` sempre que a lista de pessoas
 * muda (inclusive após excluir uma pessoa: os endereços dela somem junto no banco).
 */

const MENSAGENS = '#mensagem-enderecos';

let enviando = false;
let nomesPorId = new Map();

const mensagem = (texto, tipo) => ui.exibirMensagem(texto, tipo, MENSAGENS);
const acoes = () => ({ aoEditar: iniciarEdicao, aoRemover: excluirEndereco });

function tratarErro(erro, padrao) {
  if (erro instanceof ApiError) {
    ui.mostrarErrosEndereco(erro.fields);
    mensagem(erro.message, 'erro');
    return;
  }

  console.error(erro);
  mensagem(padrao, 'erro');
}

async function recarregar() {
  ui.exibirCarregandoEnderecos();

  try {
    const enderecos = await enderecosApi.listar();
    const emEdicao = ui.obterIdEnderecoEmEdicao();

    // O endereço que estava em edição pode ter sumido (a pessoa dele foi excluída).
    if (emEdicao !== null && !enderecos.some((endereco) => endereco.id === emEdicao)) {
      ui.limparFormularioEndereco();
    }

    ui.renderizarEnderecos(enderecos, nomesPorId, acoes());
  } catch (erro) {
    ui.renderizarEnderecos([], nomesPorId, acoes());
    tratarErro(erro, 'Não foi possível carregar os endereços.');
  }
}

/** Atualiza o <select> de pessoas e os nomes da tabela, e recarrega os endereços. */
export async function definirPessoas(pessoas) {
  nomesPorId = new Map(pessoas.map((pessoa) => [pessoa.id, pessoa.nome]));
  ui.preencherPessoas(pessoas);
  await recarregar();
}

async function iniciarEdicao(id) {
  try {
    ui.iniciarEdicaoEndereco(await enderecosApi.buscar(id));
    mensagem('Editando o endereço selecionado.', 'info');
  } catch (erro) {
    tratarErro(erro, 'Não foi possível carregar o endereço.');
  }
}

async function salvar(evento) {
  evento.preventDefault();

  if (enviando) {
    return;
  }

  const dados = ui.obterDadosEndereco();
  const erros = validarEndereco(dados);

  if (Object.keys(erros).length > 0) {
    ui.mostrarErrosEndereco(erros);
    mensagem('Revise os campos destacados antes de enviar.', 'erro');
    return;
  }

  ui.limparErrosEndereco();
  const id = ui.obterIdEnderecoEmEdicao();

  enviando = true;
  ui.definirEnvioEnderecoEmAndamento(true);

  try {
    if (id === null) {
      await enderecosApi.criar(dados);
      mensagem('Endereço cadastrado com sucesso.', 'sucesso');
    } else {
      await enderecosApi.atualizar(id, dados);
      mensagem('Endereço atualizado com sucesso.', 'sucesso');
    }

    ui.limparFormularioEndereco();
    await recarregar();
  } catch (erro) {
    tratarErro(erro, 'Não foi possível salvar o endereço.');
  } finally {
    enviando = false;
    ui.definirEnvioEnderecoEmAndamento(false);
  }
}

async function excluirEndereco(endereco) {
  if (!window.confirm(`Excluir o endereço "${endereco.logradouro}, ${endereco.numero}"?`)) {
    return;
  }

  try {
    await enderecosApi.remover(endereco.id);

    if (ui.obterIdEnderecoEmEdicao() === endereco.id) {
      ui.limparFormularioEndereco();
    }

    mensagem('Endereço excluído com sucesso.', 'sucesso');
    await recarregar();
  } catch (erro) {
    tratarErro(erro, 'Não foi possível excluir o endereço.');
  }
}

export function iniciarEnderecos() {
  ui.aoSubmeterEndereco(salvar);
  ui.aoCancelarEdicaoEndereco(() => {
    ui.limparFormularioEndereco();
    mensagem('Edição cancelada.', 'info');
  });
  ui.configurarEventosDeEndereco();
}
