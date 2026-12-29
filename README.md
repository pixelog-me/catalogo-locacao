# Catálogo de Locação — Visitas

Plugin para WordPress: catálogo de peças para locação, lista de interesse, agendamento de visitas e painel de gestão com estatísticas.

Requer WordPress 6.4+, PHP 7.4+ e MySQL/MariaDB com InnoDB.

## Instalar

1. Baixe `catalogo-locacao.zip` na [última versão](../../releases/latest).
2. No WordPress, vá em **Plugins → Adicionar plugin → Enviar plugin**, envie o arquivo e ative.
3. Abra o painel do plugin, ajuste os horários em **Configurações** e cadastre categorias e peças.
4. Coloque `[catalogo_locacao]` na página do catálogo.

`[agendamento_visita]` mostra só o formulário de agendamento.

## Equipe da loja

Em **Usuários**, dê às pessoas da loja a função **Equipe da loja**. Elas usam todo o painel do plugin e não entram no restante do WordPress. Administradores continuam com acesso completo.

## Atualizar

O aviso aparece em **Plugins**, como em qualquer outro. Os dados são mantidos. Para procurar na hora: **Painel → Atualizações → Verificar novamente**.

## Lançar uma versão

1. Aumente o número em `Version` e em `CLV_VERSION`, no arquivo `catalogo-locacao.php`.
2. Descreva as mudanças no `CHANGELOG.md`, em um título `## x.y.z`.
3. Envie para a branch `main`. O GitHub confere o código, gera o zip e publica a versão.

Se o número não mudar, nada é publicado.

Desenvolvido por [Lucas Waters](https://lucaswaters.com.br).
