/**
 * Fachada da apresentação: ponto de import único usado por app.js e enderecos.js.
 *
 * - ui/formulario.js → campos de pessoa, erros de validação e eventos
 * - ui/tabela.js     → listagem de pessoas, carregamento e ações
 * - ui/enderecos.js  → formulário e listagem de endereços (segundo formulário)
 * - ui/mensagens.js  → mensagens de feedback
 */
export * from './ui/formulario.js';
export * from './ui/tabela.js';
export * from './ui/enderecos.js';
export * from './ui/mensagens.js';
