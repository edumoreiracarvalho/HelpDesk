# HelpDesk — Sistema de Gerenciamento de Chamados

Sistema web de gerenciamento de chamados de TI, desenvolvido em PHP e MySQL, com o objetivo de organizar e facilitar o atendimento de solicitações internas de suporte técnico.

## Sobre o projeto

O HelpDesk foi desenvolvido como projeto prático para aplicar conhecimentos em desenvolvimento web, banco de dados, segurança e organização de sistemas.

A aplicação permite gerenciar solicitações de suporte, acompanhar o andamento dos chamados e organizar o atendimento da equipe de TI.

## Funcionalidades

- Abertura e gerenciamento de chamados.
- Controle de usuários e permissões de acesso.
- Separação de perfis de funcionários e equipe de TI.
- Classificação de chamados por categoria e prioridade.
- Acompanhamento do status dos chamados.
- Atribuição de responsáveis pelos atendimentos.
- Comunicação por mensagens nos chamados.
- Envio de anexos.
- Dashboard gerencial com gráficos e indicadores.
- Filtros para consulta e análise dos chamados.
- Relatórios de chamados por período e setor.

## Dashboard e indicadores

O sistema conta com um painel gerencial que permite acompanhar informações sobre os chamados por meio de gráficos e indicadores visuais.

Os filtros disponíveis auxiliam na consulta e análise dos dados, facilitando o acompanhamento dos atendimentos e a visualização das informações.

## Tecnologias utilizadas

- PHP
- MySQL
- HTML5
- CSS3
- JavaScript
- Bootstrap 5
- Git e GitHub

## Como executar o projeto

### Requisitos

- XAMPP (Apache + MariaDB/MySQL + PHP)
- Testado com PHP 8.2.12, MariaDB 10.4.32 e Apache 2.4.58

### Passo a passo

1. Clone o repositório dentro da pasta `htdocs` do XAMPP:

   ```bash
   cd C:\xampp\htdocs
   git clone https://github.com/edumoreiracarvalho/HelpDesk.git
   ```

2. Inicie o **Apache** e o **MySQL** no painel do XAMPP.

3. Abra o phpMyAdmin (`http://localhost/phpmyadmin`) e crie um banco chamado `empresa_alfa_chamados`.

4. Com esse banco selecionado, importe, nesta ordem:
   1. `database/estrutura.sql` (cria as tabelas)
   2. `database/dados_iniciais.sql` (perfis, setores e usuários de teste)

5. Copie `config/conexao.example.php` para `config/conexao.php` e ajuste os dados de acesso ao banco. No XAMPP padrão, o usuário é `root` e a senha fica vazia.

6. Acesse `http://localhost/HelpDesk/login.php`.

### Usuários de teste

| Perfil | E-mail | Senha |
|---|---|---|
| Equipe de TI | ti.teste@example.com | Teste@123 |
| Funcionário | funcionario.teste@example.com | Teste@123 |

> Usuários fictícios, apenas para demonstração. Em qualquer uso real, altere ou remova estas contas.

## Estrutura do projeto

```text
HelpDesk/
├── assets/
│   ├── img/
│   └── screenshots/
├── chamados/
├── config/
├── css/
├── dashboard/
├── database/
├── js/
├── relatorios/
├── usuarios/
├── login.php
└── sair.php
```

## Objetivos de desenvolvimento

Este projeto tem como objetivo aprimorar conhecimentos em:

- Desenvolvimento de aplicações web com PHP.
- Modelagem e manipulação de bancos de dados MySQL.
- Operações CRUD.
- Controle de acesso e permissões.
- Segurança de aplicações web.
- Organização e manutenção de código.
- Desenvolvimento de dashboards e visualização de dados.
- Versionamento de projetos com Git.

## Autor

**Eduardo Moreira de Carvalho**

Desenvolvedor com interesse em Análise de Sistemas, Desenvolvimento Web e Dados.

[GitHub](https://github.com/edumoreiracarvalho)

## Demonstração do sistema

### Tela de login
![Login](assets/screenshots/01-login.png)

### Painel do funcionário
![Painel do funcionário](assets/screenshots/02-painel-funcionario.png)

### Painel da equipe de TI
![Painel da TI](assets/screenshots/03-painel-ti.png)

### Conversa e histórico do chamado
![Conversa do chamado](assets/screenshots/04-chamado-conversa.png)

### Confirmação de resolução
![Confirmação de resolução](assets/screenshots/05-confirmar-resolucao.png)

### Relatórios 
![Relatórios por setor](assets/screenshots/06-relatorios.png)

### Relatório por setor — Parte 1
![Relatórios por categoria - Parte 1](assets/screenshots/07-relatorios-categoria.png)

### Relatório por setor — Parte 2
![Relatórios por categoria - Parte 2](assets/screenshots/08-relatorios-categoria.png)


---

Projeto desenvolvido para fins de estudo e portfólio profissional.
