import { formatarCep } from '../../public/js/cep.js';
import { formatarData, hojeIso } from '../../public/js/data.js';
import { formatarTelefone } from '../../public/js/telefone.js';
import { afirmarIgual } from '../assertivas.js';

/** Máscaras e formatação de telefone, CEP e data. */
export function testeFormatos() {
  let casos = 0;

  [
    ['', ''], ['6', '(6'], ['62', '(62'], ['629', '(62) 9'], ['629999', '(62) 9999'],
    ['62999912', '(62) 9999-12'], ['6233334444', '(62) 3333-4444'],
    ['62999991234', '(62) 99999-1234'], ['(62) 99999-1234 99', '(62) 99999-1234'],
  ].forEach(([entrada, esperado]) => {
    afirmarIgual(esperado, formatarTelefone(entrada), `telefone "${entrada}"`);
    casos += 1;
  });

  [['', ''], ['740', '740'], ['74000', '74000'], ['740000', '74000-0'], ['74000000', '74000-000'], ['740000001', '74000-000']]
    .forEach(([entrada, esperado]) => {
      afirmarIgual(esperado, formatarCep(entrada), `CEP "${entrada}"`);
      casos += 1;
    });

  afirmarIgual('17/05/1990', formatarData('1990-05-17'), 'data ISO vira DD/MM/AAAA');
  casos += 1;
  afirmarIgual('', formatarData(''), 'data vazia continua vazia');
  casos += 1;
  afirmarIgual('2026-01-05', hojeIso(new Date(2026, 0, 5)), 'hoje em AAAA-MM-DD com zeros à esquerda');
  casos += 1;

  return casos;
}
