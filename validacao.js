import { validarPessoa } from '../../public/js/validador.js';
import { afirmarIgual } from '../assertivas.js';

const HOJE = '2026-12-14';

function dadosValidos(troca = {}) {
  return {
    nome: 'Maria da Silva',
    cpf: '111.444.777-35',
    rg: 'MG-1234',
    nome_genitora: 'Ana Lima',
    data_nascimento: '1990-05-17',
    email: 'maria@exemplo.com',
    telefone: '(62) 99999-1234',
    ...troca,
  };
}

/**
 * Validação do formulário: mesmas regras e mesmas mensagens do backend.
 * Se as duas camadas divergirem, o usuário vê o erro só depois do POST.
 */
export function testeValidacao() {
  let casos = 0;

  afirmarIgual({}, validarPessoa(dadosValidos(), HOJE), 'aceita todos os campos válidos');
  casos += 1;
  afirmarIgual({}, validarPessoa(dadosValidos({
    nome: '  Maria   da   Silva  ',
    nome_genitora: ' Ana\tLima ',
  }), HOJE), 'colapsa espaços repetidos nos nomes');
  casos += 1;

  const recusas = [
    ['nome vazio', { nome: '' }, 'nome', 'O nome é obrigatório.'],
    ['nome curto', { nome: 'Jo' }, 'nome', 'O nome deve ter no mínimo 3 caracteres.'],
    ['nome com número', { nome: 'Maria 2' }, 'nome', 'O nome contém caracteres inválidos.'],
    ['nome longo demais', { nome: 'a'.repeat(121) }, 'nome', 'O nome deve ter no máximo 120 caracteres.'],
    ['cpf vazio', { cpf: '' }, 'cpf', 'O CPF é obrigatório.'],
    ['cpf curto', { cpf: '123' }, 'cpf', 'O CPF deve conter 11 dígitos.'],
    ['cpf com verificador errado', { cpf: '111.444.777-36' }, 'cpf', 'O CPF informado é inválido.'],
    ['rg vazio', { rg: '' }, 'rg', 'O RG é obrigatório.'],
    ['rg curto', { rg: '123' }, 'rg', 'O RG deve ter entre 4 e 20 caracteres.'],
    ['rg com símbolo', { rg: 'MG@1234' }, 'rg', 'O RG contém caracteres inválidos.'],
    ['genitora vazia', { nome_genitora: '' }, 'nome_genitora', 'O nome da genitora é obrigatório.'],
    ['genitora curta', { nome_genitora: 'Al' }, 'nome_genitora', 'O nome da genitora deve ter no mínimo 3 caracteres.'],
    ['nascimento vazio', { data_nascimento: '' }, 'data_nascimento', 'A data de nascimento é obrigatória.'],
    ['nascimento em outro formato', { data_nascimento: '17/05/1990' }, 'data_nascimento', 'A data de nascimento deve estar no formato AAAA-MM-DD.'],
    ['nascimento 31 de fevereiro', { data_nascimento: '1990-02-31' }, 'data_nascimento', 'A data de nascimento não é uma data válida.'],
    ['nascimento no futuro', { data_nascimento: '2026-12-15' }, 'data_nascimento', 'A data de nascimento não pode ser no futuro.'],
    ['nascimento antes de 1900', { data_nascimento: '1899-12-31' }, 'data_nascimento', 'A data de nascimento deve ser a partir de 1900.'],
    ['e-mail vazio', { email: '' }, 'email', 'O e-mail é obrigatório.'],
    ['e-mail sem arroba', { email: 'maria.exemplo.com' }, 'email', 'O e-mail informado é inválido.'],
    ['e-mail sem domínio', { email: 'maria@' }, 'email', 'O e-mail informado é inválido.'],
    ['telefone curto', { telefone: '6299991' }, 'telefone', 'O telefone deve ter 10 ou 11 dígitos, com DDD.'],
    ['telefone com DDD inexistente', { telefone: '0299991234' }, 'telefone', 'O telefone informado é inválido.'],
    ['celular sem o nove', { telefone: '62899991234' }, 'telefone', 'O telefone informado é inválido.'],
  ];

  recusas.forEach(([descricao, troca, campo, mensagem]) => {
    afirmarIgual({ [campo]: mensagem }, validarPessoa(dadosValidos(troca), HOJE), `recusa ${descricao}`);
    casos += 1;
  });

  const tudoErrado = validarPessoa({ nome: '', cpf: '', rg: '', nome_genitora: '' }, HOJE);

  afirmarIgual(
    ['nome', 'cpf', 'rg', 'nome_genitora', 'data_nascimento', 'email'],
    Object.keys(tudoErrado),
    'devolve um erro por campo obrigatório (telefone é opcional)',
  );
  casos += 1;

  afirmarIgual({}, validarPessoa(dadosValidos({ telefone: '' }), HOJE), 'telefone vazio é aceito');
  casos += 1;
  afirmarIgual({}, validarPessoa(dadosValidos({ data_nascimento: HOJE }), HOJE), 'nascer hoje é permitido');
  casos += 1;

  ['Jose\u0301 Santos', 'Joana D’Ávila', "Ana D'Ávila"].forEach((nome) => {
    afirmarIgual({}, validarPessoa(dadosValidos({ nome }), HOJE), `aceita o nome ${nome}`);
    casos += 1;
  });

  return casos;
}
