import { validarEndereco } from '../../public/js/validadorEndereco.js';
import { afirmarIgual } from '../assertivas.js';

function enderecoValido(troca = {}) {
  return {
    pessoa_id: '1', cep: '74000-000', logradouro: 'Rua 7', numero: '120',
    complemento: 'Apto 3', bairro: 'Centro', cidade: 'Goiânia', uf: 'GO', ...troca,
  };
}

/** Validação do formulário de endereço: mesmas mensagens do backend. */
export function testeEndereco() {
  let casos = 0;

  afirmarIgual({}, validarEndereco(enderecoValido()), 'aceita um endereço válido');
  casos += 1;
  afirmarIgual({}, validarEndereco(enderecoValido({ complemento: '', uf: 'go' })), 'complemento é opcional e UF aceita minúscula');
  casos += 1;
  afirmarIgual({}, validarEndereco(enderecoValido({ numero: 'S/N' })), 'número aceita S/N');
  casos += 1;

  [
    ['pessoa ausente', { pessoa_id: '' }, 'pessoa_id', 'Selecione a pessoa deste endereço.'],
    ['cep vazio', { cep: '' }, 'cep', 'O CEP é obrigatório.'],
    ['cep curto', { cep: '740-00' }, 'cep', 'O CEP deve conter 8 dígitos.'],
    ['logradouro vazio', { logradouro: '' }, 'logradouro', 'O logradouro é obrigatório.'],
    ['logradouro curto', { logradouro: 'Ru' }, 'logradouro', 'O logradouro deve ter no mínimo 3 caracteres.'],
    ['logradouro com símbolo', { logradouro: 'Rua <b>' }, 'logradouro', 'O logradouro contém caracteres inválidos.'],
    ['número vazio', { numero: '' }, 'numero', 'O número é obrigatório.'],
    ['número longo', { numero: '12345678901' }, 'numero', 'O número deve ter no máximo 10 caracteres.'],
    ['complemento longo', { complemento: 'a'.repeat(61) }, 'complemento', 'O complemento deve ter no máximo 60 caracteres.'],
    ['bairro vazio', { bairro: '' }, 'bairro', 'O bairro é obrigatório.'],
    ['cidade vazia', { cidade: '' }, 'cidade', 'A cidade é obrigatória.'],
    ['cidade com número', { cidade: 'Goiânia 2' }, 'cidade', 'A cidade contém caracteres inválidos.'],
    ['uf vazia', { uf: '' }, 'uf', 'A UF é obrigatória.'],
    ['uf inexistente', { uf: 'XX' }, 'uf', 'A UF informada é inválida.'],
  ].forEach(([descricao, troca, campo, mensagem]) => {
    afirmarIgual({ [campo]: mensagem }, validarEndereco(enderecoValido(troca)), `recusa ${descricao}`);
    casos += 1;
  });

  afirmarIgual(
    ['pessoa_id', 'cep', 'logradouro', 'numero', 'bairro', 'cidade', 'uf'],
    Object.keys(validarEndereco({})),
    'sem nada, um erro por campo obrigatório',
  );
  casos += 1;

  return casos;
}
